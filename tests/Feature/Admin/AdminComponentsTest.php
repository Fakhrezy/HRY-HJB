<?php

namespace Tests\Feature\Admin;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminComponentsTest extends TestCase
{
    public function test_table_renders_rows_empty_state_and_keeps_filter_query_in_pagination(): void
    {
        $p = new LengthAwarePaginator(range(1, 20), 45, 20, 1, ['path' => url('/admin/pesanan')]);
        $p->appends(['status' => 'paid']);

        $html = Blade::render('<x-admin.table :paginator="$p"><x-slot:head><tr><th>No</th></tr></x-slot:head><tr><td>HRY-1</td></tr></x-admin.table>', ['p' => $p]);
        $this->assertStringContainsString('HRY-1', $html);
        $this->assertStringContainsString('status=paid', $html);
        $this->assertStringContainsString('page=2', $html);

        $empty = Blade::render('<x-admin.table empty="Kosong"><x-slot:head><tr><th>No</th></tr></x-slot:head></x-admin.table>');
        $this->assertStringContainsString('Kosong', $empty);
    }

    public function test_status_badge_labels_and_tones(): void
    {
        $this->assertStringContainsString('Menunggu konfirmasi', Blade::render('<x-admin.status-badge status="awaiting_confirmation" />'));
        $this->assertStringContainsString('text-error', Blade::render('<x-admin.status-badge status="rejected" />'));
        $this->assertStringContainsString('Disetujui', Blade::render('<x-admin.status-badge status="approved" />'));
    }

    public function test_variant_rows_and_uploader_render(): void
    {
        $rows = Blade::render('<x-admin.variant-rows :rows="[[\'color\' => \'Hitam\']]" :blank="[\'color\' => \'\']"><input :name="`variants[${i}][color]`" x-model="row.color"></x-admin.variant-rows>');
        $this->assertStringContainsString('Hitam', $rows);
        $this->assertStringContainsString('variants[${i}][color]', $rows);

        $up = Blade::render('<x-admin.image-uploader name="images" />');
        $this->assertStringContainsString('name="images[]"', $up);
        $this->assertStringContainsString('multiple', $up);
    }
}
