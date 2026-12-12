<?php

namespace App\Support;

use App\Exceptions\ShippingUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Ongkir lewat Komerce RajaOngkir (design §3.9). Kode khusus penyedia hanya ada di kelas ini.
 * Docs: https://rajaongkir.com/docs/shipping-cost/endpoint-rajaongkir-for-search-base/
 */
class ShippingRates
{
    public const UPSTREAM_PER_MINUTE = 120;

    /** @return list<array{id: string, label: string}> */
    public static function searchDestination(string $query): array
    {
        $query = mb_strtolower(trim($query));
        if (mb_strlen($query) < 3) {
            return [];
        }

        return Cache::remember('ongkir:tujuan:'.md5($query), now()->addDays(30), fn () => array_map(
            fn (array $d) => ['id' => (string) $d['id'], 'label' => $d['label']],
            self::call('get', 'destination/domestic-destination', ['search' => $query, 'limit' => 10, 'offset' => 0]),
        ));
    }

    /**
     * Tarif untuk layanan yang dipilih ("kurir|layanan"), diminta ulang ke API: ongkir dari browser tidak dipercaya.
     * null = layanan tidak tersedia lagi; ShippingUnavailable = API gagal.
     */
    public static function pick(string $destinationId, int $weightGrams, string $shipping): ?array
    {
        [$courier, $service] = explode('|', $shipping, 2) + [1 => ''];

        return collect(self::rates($destinationId, $weightGrams))
            ->first(fn ($r) => $r['courier'] === $courier && $r['service'] === $service);
    }

    /** @return list<array{courier: string, name: string, service: string, description: string, cost: int, etd: string}> */
    public static function rates(string $destinationId, int $weightGrams): array
    {
        $origin = config('shop.shipping_origin_id') ?: throw new ShippingUnavailable('SHIPPING_ORIGIN_ID kosong');
        $couriers = config('shop.couriers');
        $kg = max(1, (int) ceil($weightGrams / 1000)); // dibulatkan ke atas per 1 kg, sama dengan kunci cache

        return Cache::remember("ongkir:tarif:{$destinationId}:{$kg}", now()->addHour(), function () use ($origin, $destinationId, $kg, $couriers) {
            $data = self::call('post', 'calculate/domestic-cost', [
                'origin' => $origin,
                'destination' => $destinationId,
                'weight' => $kg * 1000,
                'courier' => implode(':', $couriers),
            ]);

            return collect($data)
                ->filter(fn (array $r) => in_array(strtolower($r['code'] ?? ''), $couriers, true))
                ->map(fn (array $r) => [
                    'courier' => strtolower($r['code']),
                    'name' => $r['name'],
                    'service' => $r['service'],
                    'description' => $r['description'] ?? '',
                    'cost' => (int) $r['cost'],
                    'etd' => (string) ($r['etd'] ?? ''),
                ])
                ->sortBy('cost')->values()->all();
        });
    }

    private static function call(string $method, string $path, array $params): array
    {
        $key = config('services.rajaongkir.key') ?: throw new ShippingUnavailable('RAJAONGKIR_KEY kosong');

        // Batas global panggilan ke penyedia (hanya saat cache miss), agar kuota berbayar tidak bisa dihabiskan
        // walau penyerang memakai banyak IP. ponytail: angka tetap; pindah ke config jika paket Komerce berubah.
        if (RateLimiter::tooManyAttempts('rajaongkir', self::UPSTREAM_PER_MINUTE)) {
            throw new ShippingUnavailable('batas panggilan per menit');
        }
        RateLimiter::hit('rajaongkir', 60);

        try {
            $request = Http::baseUrl(config('services.rajaongkir.url'))->withHeaders(['key' => $key])->acceptJson()->timeout(10);
            $response = $method === 'get' ? $request->get($path, $params) : $request->asForm()->post($path, $params);
        } catch (ConnectionException $e) {
            throw new ShippingUnavailable($e->getMessage());
        }

        // 404 = tujuan tidak ditemukan: hasil kosong, bukan galat.
        if ($response->status() === 404) {
            return [];
        }
        if (! $response->successful() || $response->json('meta.status') !== 'success') {
            throw new ShippingUnavailable($response->status().' '.$response->json('meta.message'));
        }

        return $response->json('data') ?? [];
    }
}
