<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keranjang milik user yang login, atau milik tamu lewat token di session (FR-15).
 * Token (bukan session id) dipakai karena session id berganti saat login.
 */
class ShoppingCart
{
    public static function get(bool $create = false): ?Cart
    {
        if ($user = auth()->user()) {
            return $create
                ? Cart::firstOrCreate(['user_id' => $user->id])
                : Cart::where('user_id', $user->id)->first();
        }

        $token = session('cart_token');
        if ($token && $cart = self::guestCart($token)) {
            return $cart;
        }
        if (! $create) {
            return null;
        }

        session(['cart_token' => $token = Str::random(40)]);

        return Cart::create(['session_id' => $token]);
    }

    /** Baris keranjang dengan harga dihitung ulang di server (FR-22). */
    public static function lines(?Cart $cart): Collection
    {
        if (! $cart) {
            return collect();
        }

        return $cart->items()->with('variant.product.images')->oldest('id')->get()->map(function (CartItem $i) {
            $unit = Pricing::unitPrice($i->variant->product, auth()->user());
            $stock = self::available($i->variant);

            return (object) [
                'item' => $i,
                'product' => $i->variant->product,
                'unit' => $unit,
                'line' => $unit * $i->qty,
                'stock' => $stock,
                'problem' => $stock < 1 ? 'Habis' : ($i->qty > $stock ? "Stok tersisa {$stock}" : null),
            ];
        });
    }

    /**
     * Ringkasan untuk keranjang & checkout: baris, voucher (dicek ulang setiap kali), total, berat.
     * Voucher yang tidak lagi berlaku tidak memberi diskon; alasannya ada di voucherProblem.
     */
    public static function summary(?Cart $cart, int $shipping = 0): object
    {
        $rows = self::lines($cart);
        $subtotal = $rows->sum('line');

        $voucher = Voucher::findCode($cart?->voucher_code);
        $problem = null;
        if ($cart?->voucher_code) {
            $problem = $voucher ? $voucher->problem($subtotal, auth()->user()) : 'Kode voucher tidak valid.';
        }

        return (object) [
            'rows' => $rows,
            'voucherCode' => $cart?->voucher_code,
            'voucher' => $problem ? null : $voucher,
            'voucherProblem' => $problem,
            'totals' => CartTotals::calculate($subtotal, $problem ? null : $voucher, $shipping),
            'weight' => $rows->sum(fn ($r) => $r->product->weight_grams * $r->item->qty),
            'canCheckout' => $rows->isNotEmpty() && $rows->every(fn ($r) => ! $r->problem),
        ];
    }

    /** Jumlah baris (sama dengan "N item" di halaman keranjang), untuk badge navbar. */
    public static function count(): int
    {
        return self::get()?->items()->count() ?? 0;
    }

    public static function subtotal(?Cart $cart): int
    {
        return self::lines($cart)->sum('line');
    }

    /** Stok yang boleh dibeli: 0 jika produk nonaktif (FR-14). */
    public static function available(ProductVariant $variant): int
    {
        return $variant->product->is_active ? $variant->stock : 0;
    }

    /** Tambah qty ke baris yang sudah ada; total tidak boleh melebihi stok. */
    public static function add(ProductVariant $variant, int $qty): void
    {
        $item = self::get(create: true)->items()->firstOrNew(['product_variant_id' => $variant->id]);
        self::setQty($item, (int) $item->qty + $qty);
    }

    public static function setQty(CartItem $item, int $qty): void
    {
        $stock = self::available($item->variant);
        if ($stock < 1) {
            throw ValidationException::withMessages(['qty' => 'Maaf, varian ini sedang habis.']);
        }
        if ($qty > $stock) {
            throw ValidationException::withMessages(['qty' => "Stok tidak cukup. Tersisa {$stock}."]);
        }

        $item->fill(['qty' => max(1, $qty)])->save();
    }

    public static function clear(): void
    {
        if ($cart = self::get()) {
            $cart->items()->delete();
            $cart->update(['voucher_code' => null]);
        }
    }

    /** Dipanggil saat login/daftar: item tamu digabung ke keranjang akun, qty dibatasi stok. */
    public static function mergeGuestInto(User $user): void
    {
        $token = session()->pull('cart_token');
        $guest = $token ? self::guestCart($token) : null;
        if (! $guest) {
            return;
        }

        $own = Cart::where('user_id', $user->id)->first();
        if (! $own) {
            $guest->update(['user_id' => $user->id, 'session_id' => null]);

            return;
        }

        DB::transaction(function () use ($guest, $own) {
            foreach ($guest->items()->with('variant')->get() as $g) {
                $item = $own->items()->firstOrNew(['product_variant_id' => $g->product_variant_id]);
                $qty = min((int) $item->qty + $g->qty, $g->variant->stock);
                $qty > 0 ? $item->fill(['qty' => $qty])->save() : null;
            }
            $own->update(['voucher_code' => $own->voucher_code ?? $guest->voucher_code]);
            $guest->delete();
        });
    }

    private static function guestCart(string $token): ?Cart
    {
        // ponytail: keranjang tamu lama tidak dibersihkan; tambah job prune jika tabel membesar.
        return Cart::whereNull('user_id')->where('session_id', $token)->first();
    }
}
