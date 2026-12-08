<?php

namespace Tests\Feature;

use App\Modules\CommodityRadar\Collectors\ImfCrossCheckCollector;
use App\Modules\CommodityRadar\Services\CommodityCrossCheck;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommodityCrossCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_compare_uses_latest_common_month_and_flags_deviation(): void
    {
        $c = new CommodityCrossCheck;
        $ok = $c->compare('kupfer', 'Kupfer', [['2026-10', 100.0], ['2026-11', 200.0]], [['2026-11', 202.0], ['2026-12', 999.0]]);
        $this->assertSame('2026-11', $ok['period']);
        $this->assertSame('ok', $ok['status']);
        $this->assertSame(1.0, $ok['diff_pct']);
        $bad = $c->compare('kupfer', 'Kupfer', [['2026-11', 200.0]], [['2026-11', 230.0]]);
        $this->assertSame('abweichung', $bad['status']);
    }

    public function test_no_common_month_is_a_gap_not_zero(): void
    {
        $r = (new CommodityCrossCheck)->compare('zink', 'Zink', [['2026-01', 5.0]], [['2026-11', 5.0]]);
        $this->assertSame('luecke', $r['status']);
        $this->assertNull($r['wb']);
        $this->assertNull($r['diff_pct']);
    }

    public function test_collector_parses_fred_csv_and_marks_failed_series_as_gap(): void
    {
        Http::fake(function ($req) {
            return str_contains($req->url(), 'PCOPPUSDM')
                ? Http::response("observation_date,PCOPPUSDM\n2026-10-01,9000\n2026-11-01,9100\n2026-12-01,.\n")
                : Http::response('', 500);
        });
        $rows = (new ImfCrossCheckCollector)->collect();
        $cu = collect($rows)->firstWhere('subject_key', 'kupfer');
        $this->assertSame(9100.0, $cu['value']);
        $this->assertSame('2026-11', $cu['period']);
        $zn = collect($rows)->firstWhere('subject_key', 'zink');
        $this->assertSame('gap', $zn['status']);
        $this->assertNull($zn['value']);
    }

    public function test_admin_overview_shows_crosscheck(): void
    {
        $this->actingAs(\App\Models\User::factory()->create());
        $this->get('/admin/rohstoffe')->assertOk()->assertSee('Gegenprüfung Weltbank');
    }
}
