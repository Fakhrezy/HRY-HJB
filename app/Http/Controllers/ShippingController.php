<?php

namespace App\Http\Controllers;

use App\Exceptions\ShippingUnavailable;
use App\Support\ShippingRates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON untuk autocomplete tujuan & pilihan kurir (checkout, order cepat). Tarif final dihitung ulang saat order dibuat. */
class ShippingController extends Controller
{
    public function destinations(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'max:100']])['q'];

        return $this->respond(fn () => ShippingRates::searchDestination($q));
    }

    public function rates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tujuan' => ['required', 'digits_between:1,10'], // ID RajaOngkir selalu angka
            'berat' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        // (int) menyamakan "007" dan "7" agar memakai kunci cache yang sama.
        return $this->respond(fn () => ShippingRates::rates((string) (int) $data['tujuan'], (int) $data['berat']));
    }

    private function respond(callable $fetch): JsonResponse
    {
        try {
            return response()->json(['data' => $fetch()]);
        } catch (ShippingUnavailable $e) {
            report($e);

            return response()->json(['message' => 'Ongkir sedang tidak bisa dihitung, coba lagi.'], 503);
        }
    }
}
