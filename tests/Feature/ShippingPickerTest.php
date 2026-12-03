<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ShippingPickerTest extends TestCase
{
    public function test_renders_fields_endpoints_and_prefill(): void
    {
        view()->share('errors', new ViewErrorBag);

        $html = Blade::render('<x-shipping-picker :weight="1200" destination-id="17473" destination-label="RAJEG, TANGERANG" selected="jnt|EZ" />');

        $this->assertStringContainsString('shippingPicker(', $html);
        $this->assertStringContainsString('name="destination_id"', $html);
        $this->assertStringContainsString('name="shipping"', $html);
        // @js menulis JSON.parse('...'): isi string JS itu sekaligus string JSON yang valid.
        preg_match("/JSON\\.parse\\('(.*?)'\\)/", $html, $m);
        $init = json_decode(json_decode('"'.$m[1].'"'), true);

        $this->assertSame([1200, '17473', 'RAJEG, TANGERANG', 'jnt|EZ'], [$init['weight'], $init['id'], $init['label'], $init['selected']]);
        $this->assertSame([route('shipping.destinations'), route('shipping.rates')], array_values($init['urls']));
    }
}
