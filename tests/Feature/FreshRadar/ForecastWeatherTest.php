<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Collectors\MetNorwayCollector;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Risk\InputBuilder;
use App\Modules\FreshRadar\Risk\RiskEngine;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ForecastWeatherTest extends TestCase
{
    use RefreshDatabase;

    /** Stundenwerte über $days Tage; $temps = [Tmin, Tmax] je Tag. */
    private function forecast(array $temps, float $wind = 3.0): array
    {
        $series = [];
        $start = now('UTC')->startOfDay();
        foreach ($temps as $d => [$min, $max]) {
            foreach ([3 => $min, 12 => $max] as $hour => $t) {
                $series[] = ['time' => $start->copy()->addDays($d)->addHours($hour)->format('Y-m-d\TH:i:s\Z'),
                    'data' => ['instant' => ['details' => ['air_temperature' => $t, 'wind_speed' => $wind]]]];
            }
        }

        return ['properties' => ['meta' => ['updated_at' => '2026-12-06T19:00:00Z'], 'timeseries' => $series]];
    }

    public function test_summary_counts_frost_and_heat_days_and_max_wind(): void
    {
        $f = $this->forecast([[2, 20], [-1, 25], [-3, 36], [5, 37], [8, 30]], 15.0);

        $s = (new MetNorwayCollector)->summarize($f);

        $this->assertSame(2, $s['frost_days']);
        $this->assertSame(2, $s['heat_days']);
        $this->assertSame(15.0, $s['max_wind_ms']);
        $this->assertSame(-3.0, $s['tmin']);
        $this->assertNull((new MetNorwayCollector)->summarize(['properties' => ['timeseries' => []]]));
    }

    public function test_all_regions_are_requested_and_user_agent_is_sent(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake(['*api.met.no*' => Http::response($this->forecast([[10, 20], [11, 21], [12, 22], [10, 20]]))]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('met_norway')->status);

        Http::assertSent(fn ($r) => str_contains($r->header('User-Agent')[0] ?? '', 'CHECKALL-Intelligence'));
        $this->assertSame(1, Observation::where('subject_key', 'Guayas (EC)')->count());
        $this->assertSame(1, Observation::where('subject_key', 'Almería (ES)')->count());      // auch Länder mit amtlichen Warnungen: Rückfall, wenn diese nicht aktuell sind
    }

    public function test_failed_region_is_gap_not_calm_weather(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake(['*lat=-2.2*' => Http::response('', 503), '*' => Http::response($this->forecast([[10, 20], [11, 21], [12, 22]]))]);

        app(CollectorRunner::class)->run('met_norway');

        $gap = Observation::where('subject_key', 'Guayas (EC)')->first();
        $this->assertSame('gap', $gap->status);
        $this->assertNull($gap->value);
    }

    public function test_forecast_weather_is_capped_marked_unofficial_and_partial(): void
    {
        $in = $this->input(['weather' => ['forecast' => ['frost_days' => 3, 'heat_days' => 5, 'max_wind_ms' => 20.0, 'tmin' => -4, 'tmax' => 38, 'asof' => '06.12.2026 20:00']]]);

        $w = (new RiskEngine(config('freshradar_methodik')))->evaluate($in)['dimensions']['weather'];

        $this->assertSame(2.0, $w['score']);                      // 3 + 3 + 3 gedeckelt auf 2
        $this->assertSame('partial', $w['status']);
        $this->assertStringContainsString('nicht amtlich', $w['text']);
        $this->assertStringContainsString('MET Norway', $w['source']);
    }

    public function test_builder_uses_forecast_where_no_official_source_exists_and_official_where_it_does(): void
    {
        app(StammdatenImporter::class)->import();
        Observation::create(['source_key' => 'met_norway', 'subject_type' => 'region', 'subject_key' => 'Guayas (EC)', 'metric' => 'forecast_max_wind_ms', 'period' => 'next7d',
            'value' => 4.0, 'status' => 'ok', 'fetched_at' => now(), 'payload' => ['frost_days' => 0, 'heat_days' => 0, 'max_wind_ms' => 4.0, 'tmin' => 22, 'tmax' => 31]]);

        $in = (new InputBuilder(config('freshradar_methodik')))->build();

        $this->assertArrayHasKey('forecast', $in['banane']['weather']);                  // Ecuador: keine MeteoAlarm-Abdeckung
        $this->assertArrayHasKey('gap', $in['paradeiser']['weather']);                   // Spanien: amtlich, aber nichts abgerufen und keine Vorhersage = Lücke
        $this->assertStringContainsString('noch kein Abruf', $in['paradeiser']['weather']['gap']);
    }

    public function test_stale_or_missing_official_warnings_fall_back_to_a_labelled_forecast_never_to_calm(): void
    {
        app(StammdatenImporter::class)->import();
        $label = \App\Modules\FreshRadar\Models\Product::where('key', 'paradeiser')->first()->regionImport->label;
        Observation::create(['source_key' => 'met_norway', 'subject_type' => 'region', 'subject_key' => $label, 'metric' => 'forecast_max_wind_ms', 'period' => 'next7d',
            'value' => 4.0, 'status' => 'ok', 'fetched_at' => now(), 'payload' => ['frost_days' => 0, 'heat_days' => 0, 'max_wind_ms' => 4.0, 'tmin' => 8, 'tmax' => 20]]);
        Observation::create(['source_key' => 'meteoalarm', 'subject_type' => 'country', 'subject_key' => \App\Modules\FreshRadar\Models\Product::where('key', 'paradeiser')->first()->regionImport->country_iso2, 'metric' => 'warning_max_severity', 'period' => 'current',
            'value' => 0, 'status' => 'ok', 'fetched_at' => now()->subHours(8), 'payload' => ['active_count' => 0]]);          // veraltet (> 3 Takte)

        $in = (new InputBuilder(config('freshradar_methodik')))->build();
        $w = $in['paradeiser']['weather'];

        $this->assertArrayHasKey('forecast', $w);
        $this->assertStringContainsString('veraltet', $w['forecast']['fallback_reason']);

        $dim = (new RiskEngine(config('freshradar_methodik')))->evaluate($in['paradeiser'])['dimensions']['weather'];
        $this->assertSame('partial', $dim['status']);                                  // nie „voll belegt“
        $this->assertStringContainsString('nicht aktuell', $dim['missing'][0]);

        // frische amtliche Warnung hat Vorrang vor der Vorhersage
        Observation::where('source_key', 'meteoalarm')->update(['fetched_at' => now()]);
        $this->assertArrayHasKey('severity', (new InputBuilder(config('freshradar_methodik')))->build()['paradeiser']['weather']);
    }

    public function test_vulnerability_never_lifts_a_situation_to_critical(): void
    {
        $in = $this->input([
            'weather' => ['severity' => 3, 'active_count' => 1],                      // Signal 75 % → Erhöht
            'hhi' => ['value' => 0.95], 'durability' => 'kurz',
            'active' => ['label' => 'Valparaíso', 'country' => 'CL', 'country_name' => 'Chile', 'lat' => -33.0, 'lon' => -71.0, 'eu' => false],
        ]);

        $r = (new RiskEngine(config('freshradar_methodik')))->evaluate($in);

        $this->assertSame('hoch', $r['vulnerability']['label']);
        $this->assertSame('elevated', $r['level']);
    }

    private function input(array $over): array
    {
        $base = [
            'key' => 'x', 'name' => 'Test', 'category' => 'obst', 'durability' => 'mittel', 'storable' => false, 'season_status' => 'import', 'group_position' => false,
            'alternatives' => 1, 'market_weight' => 3,
            'active' => ['type' => 'import', 'label' => 'Guayas (EC)', 'country' => 'EC', 'country_name' => 'Ecuador', 'lat' => -2.2, 'lon' => -79.9, 'eu' => false],
            'weather' => ['severity' => 0], 'events' => ['red' => 0, 'orange' => 0, 'names' => []],
            'hhi' => ['value' => 0.3, 'period' => '2026-08'], 'hicp' => ['value' => 1.0, 'period' => '2026-10'], 'fx' => ['na' => true], 'power' => ['change_pct' => 0.0],
        ];
        $active = array_merge($base['active'], $over['active'] ?? []);
        unset($over['active']);

        return array_merge($base, $over, ['active' => $active]);
    }
}
