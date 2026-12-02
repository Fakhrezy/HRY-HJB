<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\RestockRequest;
use Illuminate\Http\Request;

class RestockRequestController extends Controller
{
    public function store(Request $request, ProductVariant $variant)
    {
        abort_unless($variant->product->is_active, 404);

        $request->merge(['phone' => preg_replace('/[\s.\-()]/', '', (string) $request->input('phone'))]);
        $request->validate(
            ['phone' => ['required', 'regex:/^(\+?62|0)8\d{7,12}$/']],
            ['phone.required' => 'Nomor WhatsApp wajib diisi.', 'phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.'],
        );

        $back = redirect()->route('product.show', $variant->product);

        if ($variant->stock > 0) {
            return $back->with('restock', 'Varian ini sudah tersedia lagi. Silakan langsung pesan.');
        }

        // Simpan dalam format 62xxx agar duplikat terdeteksi walau ditulis 08xxx / +628xxx.
        $phone = preg_replace('/^(\+?62|0)/', '62', $request->input('phone'));

        RestockRequest::firstOrCreate(
            ['product_variant_id' => $variant->id, 'phone' => $phone, 'notified_at' => null],
            ['user_id' => $request->user()?->id],
        );

        return $back->with('restock', 'Terima kasih! Kami akan mengabari lewat WhatsApp saat '.$variant->color.' / '.$variant->size.' tersedia lagi.');
    }
}
