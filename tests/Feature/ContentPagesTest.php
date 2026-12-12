<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_footer_pages_render(): void
    {
        foreach (['cara-pemesanan' => 'Order Cepat', 'hubungi-kami' => 'Hubungi Kami', 'tentang-kami' => 'Tentang Kami', 'syarat-ketentuan' => 'Midtrans', 'panduan-ukuran' => 'Cara mengukur'] as $slug => $text) {
            $this->get("/halaman/{$slug}")->assertOk()->assertSee($text);
        }
        $this->get('/halaman/layout')->assertNotFound();
        $this->get('/halaman/tidak-ada')->assertNotFound();
    }

    public function test_contact_page_uses_admin_whatsapp_setting(): void
    {
        config(['services.whatsapp.admin_phone' => null]);
        $this->get('/halaman/hubungi-kami')->assertSee('Nomor WhatsApp admin belum diatur.');

        Setting::create(['key' => 'admin_whatsapp', 'value' => '6281299998888']);
        $this->get('/halaman/hubungi-kami')->assertSee('https://wa.me/6281299998888', false);
    }
}
