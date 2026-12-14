<?php

namespace Tests\Unit;

use App\Support\Midtrans;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.is_production' => false]);
    }

    public function test_create_snap_uses_sandbox_and_basic_auth(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'tok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/tok'], 201)]);

        $this->assertSame('tok', Midtrans::createSnap(['transaction_details' => ['order_id' => 'HRY-1', 'gross_amount' => 1000]])['token']);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $r->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:'))
            && $r['transaction_details']['order_id'] === 'HRY-1');
    }

    public function test_create_snap_failure_throws(): void
    {
        Http::fake(['*' => Http::response(['error_messages' => ['transaction_details.gross_amount is not equal to the sum of item_details']], 400)]);

        $this->expectException(RuntimeException::class);
        Midtrans::createSnap([]);
    }

    public function test_status_unknown_order_is_null(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/HRY-1/status' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."])]);

        $this->assertNull(Midtrans::status('HRY-1'));
    }

    public function test_signature(): void
    {
        $n = ['order_id' => 'HRY-1', 'status_code' => '200', 'gross_amount' => '716400.00'];
        $n['signature_key'] = hash('sha512', 'HRY-1200716400.00SB-Mid-server-test');

        $this->assertTrue(Midtrans::validSignature($n));
        $this->assertFalse(Midtrans::validSignature(['signature_key' => 'salah'] + $n));
        $this->assertFalse(Midtrans::validSignature(array_diff_key($n, ['signature_key' => 1])));
    }

    public function test_signature_uses_signature_secret_key_when_set(): void
    {
        config(['services.midtrans.signature_key' => 'sig-secret']);
        $n = ['order_id' => 'HRY-1', 'status_code' => '200', 'gross_amount' => '716400.00'];

        $this->assertTrue(Midtrans::validSignature($n + ['signature_key' => hash('sha512', 'HRY-1200716400.00sig-secret')]));
        $this->assertFalse(Midtrans::validSignature($n + ['signature_key' => hash('sha512', 'HRY-1200716400.00SB-Mid-server-test')]));
    }
}
