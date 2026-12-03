<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
