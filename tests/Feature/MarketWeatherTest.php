<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\MarketBoard;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use App\Modules\FreshRadar\Services\WeatherBoard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketWeatherTest extends TestCase
{
    use RefreshDatabase;

    private function obs(array $a): void
    {
        Observation::create($a + ['status' => 'ok', 'fetched_at' => now()]);
    }

    private function seedApple(bool $quantities = true): Product
    {
        app(StammdatenImporter::class)->import();
        $p = Product::where('key', 'apfel')->first();
        for ($i = 1; $i <= 12; $i++) {
            $period = now()->subMonths($i)->format('Y-m');
            $this->obs(['source_key' => 'comext_imports', 'subject_type' => 'hs', 'subject_key' => $p->hs_code, 'metric' => 'import_value_eur', 'period' => $period, 'value' => 1_000_000,
                'payload' => ['partners' => ['IT' => 600_000, 'PL' => 300_000, 'DE' => 100_000, 'ES' => 10, 'FR' => 10, 'NL' => 10, 'BE' => 10], 'partner_count' => 7]]);
            if ($quantities) {
                $this->obs(['source_key' => 'comext_imports', 'subject_type' => 'hs', 'subject_key' => $p->hs_code, 'metric' => 'import_quantity_100kg', 'period' => $period, 'value' => 1000]);   // 1.000 × 100 kg = 100 t je Monat
            }
        }
        $this->obs(['source_key' => 'apro_crops', 'subject_type' => 'crop', 'subject_key' => $p->culture_code, 'metric' => 'at_harvest_thousand_t', 'period' => '2025', 'value' => 1.2]);   // 1.200 t

        return $p;
    }

    public function test_market_row_computes_import_harvest_and_domestic_share_with_units(): void
    {
        $this->seedApple();
        app(ScoreRunner::class)->run();

        $r = app(MarketBoard::class)->rows()->firstWhere(fn ($x) => $x['product']->key === 'apfel');

        $this->assertSame(12, $r['imports']['months']);
        $this->assertEquals(12_000_000, $r['imports']['eur']);
        $this->assertEquals(1200.0, $r['imports']['tons']);          // 12 × 1.000 × 100 kg = 1.200 t
        $this->assertEquals(1200.0, $r['harvest']['t']);
        $this->assertEqualsWithDelta(0.5, $r['share']['value'], 0.0001);   // 1.200 / (1.200 + 1.200)
        $this->assertSame('mittel', $r['hhi']['label']);             // IT 60 %, PL 30 % → HHI ≈ 0,46
    }

    public function test_missing_quantity_is_a_gap_not_a_partial_sum_or_zero(): void
    {
        $this->seedApple(quantities: false);
        app(ScoreRunner::class)->run();

        $r = app(MarketBoard::class)->rows()->firstWhere(fn ($x) => $x['product']->key === 'apfel');

        $this->assertArrayNotHasKey('tons', $r['imports']);
        $this->assertArrayHasKey('gap', $r['share']);
        $this->assertNotNull($r['imports']['eur']);                   // Wert bleibt belegt
    }

    public function test_too_few_complete_months_is_a_gap(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::where('key', 'apfel')->first();
        $this->obs(['source_key' => 'comext_imports', 'subject_type' => 'hs', 'subject_key' => $p->hs_code, 'metric' => 'import_value_eur', 'period' => now()->subMonth()->format('Y-m'), 'value' => 5, 'payload' => ['partners' => ['IT' => 5], 'partner_count' => 6]]);

        $r = app(MarketBoard::class)->rows()->firstWhere(fn ($x) => $x['product']->key === 'apfel');
        $this->assertArrayHasKey('gap', $r['imports']);
        $this->assertArrayNotHasKey('eur', $r['imports']);
    }

    public function test_market_page_renders_and_sorting_param_is_whitelisted(): void
    {
        $this->seedApple();
        app(ScoreRunner::class)->run();
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/markt')->assertOk()->assertSee('Markt &amp; Relevanz', false)->assertSee('12,0 Mio. €')->assertSee('50 %')->assertSee('Datenlücke')->assertSee('nicht im Score');
        $this->get('/app/obst-gemuese/markt?sort=hacker')->assertOk();
        $this->get('/app/obst-gemuese/markt?sort=share')->assertOk();
    }

    public function test_comext_collector_also_stores_quantities_and_survives_a_failed_quantity_request(): void
    {
        app(StammdatenImporter::class)->import();
        $stat = fn (array $v) => ['id' => ['partner', 'time'], 'size' => [2, 1], 'dimension' => ['partner' => ['category' => ['index' => ['IT' => 0, 'ES' => 1]]], 'time' => ['category' => ['index' => ['2026-08' => 0]]]], 'value' => $v];
        $failQuantity = true;
        Http::fake(function ($req) use (&$failQuantity, $stat) {
            return $failQuantity && str_contains($req->url(), 'QUANTITY') ? Http::response('', 500) : Http::response($stat([0 => 100, 1 => 50]));
        });

        $run = app(CollectorRunner::class)->run('comext_imports');

        $this->assertSame('ok', $run->status);
        $this->assertTrue(Observation::where('metric', 'import_value_eur')->where('status', 'ok')->exists());
        $q = Observation::where('metric', 'import_quantity_100kg')->first();
        $this->assertSame('gap', $q->status);
        $this->assertStringContainsString('HTTP 500', $q->gap_reason);

        $failQuantity = false;
        app(CollectorRunner::class)->run('comext_imports');
        $this->assertEquals(150.0, Observation::where('metric', 'import_quantity_100kg')->where('status', 'ok')->first()->value);
    }

    public function test_weather_board_uses_official_warnings_and_marks_forecast_as_not_official(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $this->obs(['source_key' => 'meteoalarm', 'subject_type' => 'country', 'subject_key' => 'AT', 'metric' => 'warning_max_severity', 'period' => 'current', 'value' => 2, 'payload' => ['active_count' => 3, 'next_48h_count' => 1, 'types' => ['Wind'], 'areas' => ['Steiermark']]]);

        $list = collect(app(WeatherBoard::class)->countries());
        $at = $list->firstWhere('iso', 'AT');
        $this->assertSame('official', $at['kind']);
        $this->assertSame('Orange', $at['label']);
        $this->assertSame(3, $at['active']);

        $other = $list->first(fn ($c) => $c['kind'] !== 'official' && $c['iso'] !== 'AT');
        $this->assertContains($other['kind'], ['gap', 'forecast']);      // ohne Daten nie „Keine Warnung“

        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese/wetter')->assertOk()->assertSee('Orange')->assertSee('amtlich')->assertSee('Datenlücke');
    }

    public function test_weather_forecast_country_shows_values_and_not_official_hint(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $board = app(WeatherBoard::class);
        $noSlug = collect($board->countries())->first(fn ($c) => $c['kind'] === 'gap' && $c['iso'] !== 'AT');
        $this->assertNotNull($noSlug);
        $region = \App\Modules\FreshRadar\Models\Region::where('country_iso2', $noSlug['iso'])->first();
        \App\Modules\FreshRadar\Models\Country::where('iso2', $noSlug['iso'])->update(['meteoalarm_slug' => null]);
        $this->obs(['source_key' => 'met_norway', 'subject_type' => 'region', 'subject_key' => $region->label, 'metric' => 'forecast_max_wind_ms', 'period' => 'next7d', 'value' => 6, 'payload' => ['frost_days' => 2, 'heat_days' => 0, 'max_wind_ms' => 6.0, 'tmin' => -3, 'tmax' => 8, 'country' => $noSlug['iso']]]);

        $c = collect($board->countries())->firstWhere('iso', $noSlug['iso']);
        $this->assertSame('forecast', $c['kind']);
        $this->assertStringContainsString('nicht amtlich', $c['source']);
    }
}
