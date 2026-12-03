<?php

namespace Tests\Unit;

use App\Exceptions\ShippingUnavailable;
use App\Support\ShippingRates;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingRatesTest extends TestCase
{
    private const BASE = 'https://rajaongkir.komerce.id/api/v1/';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rajaongkir.key' => 'test-key', 'shop.shipping_origin_id' => '17473', 'cache.default' => 'array']);
    }

    /** Contoh respons dari dokumentasi Komerce. */
    private static function ok(string $message, array $data): array
    {
        return ['meta' => ['message' => $message, 'code' => 200, 'status' => 'success'], 'data' => $data];
    }

    public function test_search_destination_maps_and_caches(): void
    {
        Http::fake([self::BASE.'destination/*' => Http::response(self::ok('Success Get Domestic Destinations', [
            ['id' => 17473, 'label' => 'RAJEG, RAJEG, TANGERANG, BANTEN, 15540', 'province_name' => 'BANTEN', 'city_name' => 'TANGERANG', 'district_name' => 'RAJEG', 'subdistrict_name' => 'RAJEG', 'zip_code' => '15540'],
        ]))]);

        $this->assertSame([['id' => '17473', 'label' => 'RAJEG, RAJEG, TANGERANG, BANTEN, 15540']], ShippingRates::searchDestination(' Rajeg '));
        ShippingRates::searchDestination('rajeg');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->hasHeader('key', 'test-key') && $r['search'] === 'rajeg');
        $this->assertSame([], ShippingRates::searchDestination('ra'), 'kurang dari 3 huruf tidak memanggil API');
    }

    public function test_destination_not_found_is_empty_not_error(): void
    {
        Http::fake([self::BASE.'*' => Http::response(['meta' => ['message' => 'Domestic Destinations Data not found', 'code' => 404, 'status' => 'error'], 'data' => null], 404)]);

        $this->assertSame([], ShippingRates::searchDestination('zzzz'));
    }

    public function test_rates_filters_unknown_couriers_sorts_by_cost_and_rounds_weight(): void
    {
        Http::fake([self::BASE.'calculate/*' => Http::response(self::ok('Success Calculate Domestic Shipping cost', [
            ['name' => 'J&T Express', 'code' => 'jnt', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 18000, 'etd' => '2-3 day'],
            ['name' => 'Lion Parcel', 'code' => 'lion', 'service' => 'REGPACK', 'description' => 'Regular', 'cost' => 15000, 'etd' => '3-4 day'],
            ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 9000, 'etd' => '2 day'],
        ]))]);

        $rates = ShippingRates::rates('31555', 1200);

        $this->assertSame(['lion', 'jnt'], array_column($rates, 'courier'));
        $this->assertSame(15000, $rates[0]['cost']);
        Http::assertSent(fn (Request $r) => $r->isForm() && $r['origin'] === '17473' && $r['weight'] === 2000 && $r['courier'] === 'jnt:lion');

        ShippingRates::rates('31555', 1900); // masih 2 kg → dari cache
        Http::assertSentCount(1);
    }

    public function test_api_failure_throws(): void
    {
        Http::fake([self::BASE.'*' => Http::response(['meta' => ['message' => 'Invalid courier', 'code' => 422, 'status' => 'error'], 'data' => null], 422)]);

        $this->expectException(ShippingUnavailable::class);
        $this->expectExceptionMessage('Ongkir sedang tidak bisa dihitung, coba lagi.');
        ShippingRates::rates('31555', 500);
    }

    public function test_global_upstream_limit_stops_calls(): void
    {
        Http::fake(['*' => Http::response(self::ok('ok', []))]);
        \Illuminate\Support\Facades\RateLimiter::clear('rajaongkir');
        foreach (range(1, ShippingRates::UPSTREAM_PER_MINUTE) as $i) {
            ShippingRates::searchDestination("kota{$i}");
        }

        $this->expectException(ShippingUnavailable::class);
        try {
            ShippingRates::searchDestination('kota-lagi');
        } finally {
            Http::assertSentCount(ShippingRates::UPSTREAM_PER_MINUTE);
        }
    }

    public function test_missing_key_throws_without_calling_api(): void
    {
        Http::fake();
        config(['services.rajaongkir.key' => null]);

        try {
            ShippingRates::searchDestination('rajeg');
            $this->fail('harus melempar ShippingUnavailable');
        } catch (ShippingUnavailable) {
            Http::assertNothingSent();
        }
    }
}
