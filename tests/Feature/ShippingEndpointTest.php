<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rajaongkir.key' => 'test-key', 'shop.shipping_origin_id' => '17473', 'cache.default' => 'array']);
    }

    public function test_destinations_json(): void
    {
        Http::fake(['*' => Http::response(['meta' => ['status' => 'success', 'code' => 200, 'message' => 'ok'], 'data' => [['id' => 1, 'label' => 'RAJEG, TANGERANG']]])]);

        $this->getJson('/ongkir/tujuan?q=rajeg')->assertOk()->assertExactJson(['data' => [['id' => '1', 'label' => 'RAJEG, TANGERANG']]]);
        $this->getJson('/ongkir/tujuan')->assertUnprocessable();
    }

    public function test_rates_json_and_validation(): void
    {
        Http::fake(['*' => Http::response(['meta' => ['status' => 'success', 'code' => 200, 'message' => 'ok'], 'data' => [
            ['name' => 'J&T Express', 'code' => 'jnt', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 18000, 'etd' => '2-3 day'],
        ]])]);

        $this->getJson('/ongkir/tarif?tujuan=1&berat=800')->assertOk()->assertJsonPath('data.0.cost', 18000);
        $this->getJson('/ongkir/tarif?tujuan=1&berat=0')->assertUnprocessable();
        $this->getJson('/ongkir/tarif?tujuan=abc&berat=800')->assertUnprocessable();
        $this->getJson('/ongkir/tarif?tujuan=0001&berat=800')->assertOk(); // sama dengan tujuan=1 → dari cache
        Http::assertSentCount(1);
    }

    public function test_api_down_gives_message_without_details(): void
    {
        Http::fake(['*' => Http::response('Server Error', 500)]);

        $this->getJson('/ongkir/tarif?tujuan=1&berat=800')->assertStatus(503)
            ->assertExactJson(['message' => 'Ongkir sedang tidak bisa dihitung, coba lagi.']);
    }

    public function test_rate_limited(): void
    {
        Http::fake(['*' => Http::response(['meta' => ['status' => 'success'], 'data' => []])]);
        foreach (range(1, 30) as $i) {
            $this->getJson("/ongkir/tujuan?q=kota{$i}");
        }

        $this->getJson('/ongkir/tujuan?q=kota31')->assertTooManyRequests();
    }
}
