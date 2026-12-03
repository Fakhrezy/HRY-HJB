<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private function addToCart(int $price, int $qty): void
    {
        $v = ProductVariant::factory()->for(Product::factory()->state(['price' => $price, 'is_active' => true]))->create();
        Stock::move($v, 10, 'restock');
        $this->post('/keranjang', ['variant_id' => $v->id, 'qty' => $qty]);
    }

    private function voucher(array $attrs = []): Voucher
    {
        return Voucher::create($attrs + ['code' => 'HUREEYA10', 'type' => 'percent', 'value' => 10]);
    }

    public function test_prototype_flow_detail_to_cart_to_voucher(): void
    {
        $this->voucher();
        $this->addToCart(389000, 1);
        $this->addToCart(129000, 3);

        $this->post('/keranjang/voucher', ['code' => 'hureeya10'])->assertRedirect('/keranjang')->assertSessionHasNoErrors();

        $this->get('/keranjang')
            ->assertSee('Voucher HUREEYA10 diterapkan.')
            ->assertSeeInOrder(['Rp 776.000', '−Rp 77.600', 'Rp 698.400']);

        $this->delete('/keranjang/voucher');
        $this->get('/keranjang')->assertDontSee('Rp 77.600')->assertSeeInOrder(['Subtotal', 'Rp 776.000', 'Total', 'Rp 776.000']);
    }

    public function test_apply_is_rate_limited(): void
    {
        $this->addToCart(100000, 1);
        foreach (range(1, 10) as $i) {
            $this->post('/keranjang/voucher', ['code' => 'TEBAK'.$i]);
        }

        $this->post('/keranjang/voucher', ['code' => 'TEBAK11'])->assertTooManyRequests();
    }

    public function test_unknown_code(): void
    {
        $this->addToCart(100000, 1);

        $this->post('/keranjang/voucher', ['code' => 'NGASAL'])->assertSessionHasErrors(['code' => 'Kode voucher tidak valid.']);
    }

    /** @return array<string, array{array, string}> */
    public static function rules(): array
    {
        return [
            'nonaktif' => [['is_active' => false], 'Kode voucher tidak valid.'],
            'belum mulai' => [['starts_at' => now()->addDay()], 'Kode voucher tidak valid.'],
            'berakhir' => [['ends_at' => now()->subMinute()], 'Voucher sudah berakhir.'],
            'kuota habis' => [['quota' => 0], 'Kuota voucher sudah habis.'],
            'khusus reseller' => [['audience' => 'reseller'], 'Kode voucher tidak valid.'],
            'minimum belanja' => [['min_subtotal' => 150000], 'Minimal belanja Rp 150.000 untuk voucher ini.'],
        ];
    }

    #[DataProvider('rules')]
    public function test_voucher_rules(array $attrs, string $message): void
    {
        $this->voucher($attrs);
        $this->addToCart(100000, 1);

        $this->post('/keranjang/voucher', ['code' => 'HUREEYA10'])->assertSessionHasErrors(['code' => $message]);
    }

    public function test_audience_retail_rejects_reseller_and_reseller_voucher_accepts_reseller(): void
    {
        $this->voucher(['audience' => 'retail']);
        $this->voucher(['code' => 'MITRA5', 'audience' => 'reseller', 'type' => 'fixed', 'value' => 5000]);
        $this->actingAs(User::factory()->reseller()->create());
        $this->addToCart(100000, 1);

        $this->post('/keranjang/voucher', ['code' => 'HUREEYA10'])->assertSessionHasErrors(['code' => 'Voucher ini tidak berlaku untuk reseller.']);
        $this->post('/keranjang/voucher', ['code' => 'mitra5'])->assertSessionHasNoErrors();
    }

    public function test_applied_voucher_is_rechecked_when_subtotal_drops(): void
    {
        $this->voucher(['min_subtotal' => 150000]);
        $this->addToCart(100000, 2);
        $this->post('/keranjang/voucher', ['code' => 'HUREEYA10'])->assertSessionHasNoErrors();

        $item = \App\Models\CartItem::sole();
        $this->patch("/keranjang/{$item->id}", ['qty' => 1]);

        $this->get('/keranjang')->assertSee('Minimal belanja Rp 150.000 untuk voucher ini.')->assertDontSee('Diskon voucher');
    }
}
