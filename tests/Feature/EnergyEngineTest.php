<?php

namespace Tests\Feature;

use App\Modules\EnergyRadar\Risk\EnergyEngine;
use Tests\TestCase;

class EnergyEngineTest extends TestCase
{
    private function engine(): EnergyEngine
    {
        return new EnergyEngine(config('energyradar_methodik'));
    }

    public function test_calm_power_market_is_stable_but_missing_forecast_is_named_a_gap(): void
    {
        $r = $this->engine()->assess('strom', ['week_pct' => 3.0, 'peak_ratio' => 1.2, 'import_share_pct' => 5.0], 'AT');

        $this->assertSame('stable', $r['level']);
        $this->assertSame(1, $r['missing']);   // Erzeugungspotenzial nicht angebunden
        $potential = collect($r['dimensions'])->firstWhere('key', 'potential');
        $this->assertNull($potential['score']);
        $this->assertStringContainsString('Datenlücke', $potential['text']);
    }

    public function test_price_spike_and_high_import_raise_the_level_and_urgency(): void
    {
        $r = $this->engine()->assess('strom', ['week_pct' => 120.0, 'peak_ratio' => 2.5, 'import_share_pct' => 50.0], 'AT');

        $this->assertSame(4, collect($r['dimensions'])->firstWhere('key', 'price')['score']);   // 3 + 1 Spitze, Deckel 4
        $this->assertSame(3, collect($r['dimensions'])->firstWhere('key', 'supply')['score']);
        $this->assertSame('critical', $r['level']);        // 7 von 8
        $this->assertSame('now', $r['urgency']);           // kritisch × hohe Wichtigkeit
        $this->assertStringContainsString('+120 %', $r['headline']);
    }

    public function test_too_few_dimensions_with_data_is_unclear_never_stable(): void
    {
        $r = $this->engine()->assess('strom', ['week_pct' => 1.0, 'peak_ratio' => null, 'import_share_pct' => null], 'DE');

        $this->assertSame('unclear', $r['level']);
        $this->assertSame('data', $r['urgency']);
        $this->assertStringContainsString('Zu wenig Daten', $r['headline']);
    }

    public function test_gas_without_storage_uses_price_and_sea_routes_and_flags_the_gap(): void
    {
        $r = $this->engine()->assess('gas', ['month_pct' => 20.0, 'year_pct' => 160.0, 'chokepoints' => ['Straße von Hormus']], 'CH');

        $this->assertSame(['price' => 3, 'supply' => null, 'events' => 1], collect($r['dimensions'])->pluck('score', 'key')->all());   // 2 (Monat) + 1 (Vorjahr)
        $this->assertSame(4, $r['score']);
        $this->assertSame(6, $r['max']);   // Speicher zählt nicht mit
        $this->assertSame('critical', $r['level']);   // 4 von 6 = 67 %
        $this->assertSame('now', $r['urgency']);      // kritisch × mittlere Wichtigkeit (CH: Gas)
    }

    public function test_falling_prices_are_opportunities_and_do_not_raise_the_score(): void
    {
        $r = $this->engine()->assess('oel', ['brent_30d_pct' => -12.0, 'diesel_week_pct' => -3.0, 'chokepoints' => []], 'AT');

        $this->assertSame(0, $r['score']);
        $this->assertSame('stable', $r['level']);
        $this->assertCount(2, $r['opportunities']);
        $this->assertStringContainsString('Brent 12 % unter', $r['opportunities'][0]);
    }

    public function test_missing_sea_route_data_is_a_gap_not_all_clear(): void
    {
        $r = $this->engine()->assess('oel', ['brent_30d_pct' => 2.0, 'diesel_week_pct' => null, 'chokepoints' => null], 'AT');

        $this->assertNull(collect($r['dimensions'])->firstWhere('key', 'events')['score']);
        $this->assertSame('unclear', $r['level']);   // nur 1 Dimension mit Daten
    }

    public function test_engine_is_deterministic(): void
    {
        $in = ['week_pct' => 30.0, 'peak_ratio' => 1.0, 'import_share_pct' => 20.0];
        $this->assertSame($this->engine()->assess('strom', $in, 'AT'), $this->engine()->assess('strom', $in, 'AT'));
    }
}
