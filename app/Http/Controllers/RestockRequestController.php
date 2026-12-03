<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\RestockRequest;
use App\Support\Phone;
use Illuminate\Http\Request;

class RestockRequestController extends Controller
{
    public function store(Request $request, ProductVariant $variant)
    {
        abort_unless($variant->product->is_active, 404);

        $request->merge(['phone' => Phone::clean($request->input('phone'))]);
        $request->validate(
            ['phone' => ['required', Phone::RULE]],
            ['phone.required' => 'Nomor WhatsApp wajib diisi.', 'phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.'],
        );

        $back = redirect()->route('product.show', $variant->product);

        if ($variant->stock > 0) {
            return $back->with('restock', 'Varian ini sudah tersedia lagi. Silakan langsung pesan.');
        }

        RestockRequest::firstOrCreate(
            ['product_variant_id' => $variant->id, 'phone' => Phone::normalize($request->input('phone')), 'notified_at' => null],
            ['user_id' => $request->user()?->id],
        );

        return $back->with('restock', 'Terima kasih! Kami akan mengabari lewat WhatsApp saat '.$variant->color.' / '.$variant->size.' tersedia lagi.');
    }
}
