<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Midtrans minimal (Snap + Status API + signature) lewat Http, tanpa SDK.
 * Docs: https://docs.midtrans.com/reference/backend-integration
 */
class Midtrans
{
    /** @return array{token: string, redirect_url: string} */
    public static function createSnap(array $payload): array
    {
        $url = self::production() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
        $res = self::send(fn () => self::http()->post("{$url}/snap/v1/transactions", $payload));

        if (! $res->successful() || ! $res->json('token')) {
            throw new RuntimeException('Snap gagal: '.$res->status().' '.json_encode($res->json('error_messages')));
        }

        return ['token' => $res->json('token'), 'redirect_url' => $res->json('redirect_url')];
    }

    /** Status transaksi, atau null jika Midtrans belum mengenal order ini (pembeli belum memilih metode bayar). */
    public static function status(string $orderId): ?array
    {
        $url = self::production() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        $res = self::send(fn () => self::http()->get("{$url}/v2/".rawurlencode($orderId).'/status'));

        // Status API membalas HTTP 200 dengan status_code "404" untuk order yang belum ada.
        if ($res->status() === 404 || $res->json('status_code') === '404') {
            return null;
        }
        if (! $res->successful()) {
            throw new RuntimeException('Status API gagal: '.$res->status());
        }

        return $res->json();
    }

    /** Hentikan transaksi pending (dipakai saat admin membatalkan order). 404 = belum ada transaksi, tidak apa-apa. */
    public static function expire(string $orderId): void
    {
        $url = self::production() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        $res = self::send(fn () => self::http()->post("{$url}/v2/".rawurlencode($orderId).'/expire'));
        $code = (string) ($res->json('status_code') ?? $res->status());

        if (! in_array($code, ['200', '407', '404'], true)) {
            throw new RuntimeException('Expire gagal: '.$code.' '.$res->json('status_message'));
        }
    }

    /**
     * signature_key = sha512(order_id + status_code + gross_amount + Signature Secret Key).
     * Sejak 28 Okt 2026 kunci ini terpisah dari Server Key; akun lama memakai nilai yang sama dengan Server Key default.
     */
    public static function validSignature(array $n): bool
    {
        // Gagal tertutup: tanpa kunci, hash bisa dihitung siapa saja.
        $key = config('services.midtrans.signature_key') ?: config('services.midtrans.server_key');
        if (! is_string($key) || $key === '') {
            return false;
        }
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! is_string($n[$field] ?? null)) {
                return false;
            }
        }
        $expected = hash('sha512', $n['order_id'].$n['status_code'].$n['gross_amount'].$key);

        return hash_equals($expected, $n['signature_key']);
    }

    public static function snapJsUrl(): string
    {
        return self::production() ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private static function production(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    private static function http(): PendingRequest
    {
        $key = config('services.midtrans.server_key') ?: throw new RuntimeException('MIDTRANS_SERVER_KEY kosong');

        return Http::withBasicAuth($key, '')->acceptJson()->asJson()->timeout(15);
    }

    private static function send(callable $request)
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            throw new RuntimeException('Midtrans tidak bisa dihubungi: '.$e->getMessage(), previous: $e);
        }
    }
}
