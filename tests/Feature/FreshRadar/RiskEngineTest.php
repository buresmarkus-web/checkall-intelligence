<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Risk\RiskEngine;
use Tests\TestCase;

class RiskEngineTest extends TestCase
{
    private function input(array $over = []): array
    {
        $base = [
            'key' => 'x', 'name' => 'Testsorte', 'category' => 'obst', 'durability' => 'mittel', 'storable' => false,
            'season_status' => 'import', 'group_position' => false, 'alternatives' => 1, 'market_weight' => 3,
            'active' => ['type' => 'import', 'label' => 'Murcia (ES)', 'country' => 'ES', 'country_name' => 'Spanien', 'lat' => 37.98, 'lon' => -1.13, 'eu' => true],
            'weather' => ['severity' => 0, 'active_count' => 0],
            'events' => ['red' => 0, 'orange' => 0, 'names' => []],
            'hhi' => ['value' => 0.3, 'period' => '2026-08', 'partners' => 10, 'top' => ['IT' => 0.4]],
            'hicp' => ['value' => 1.0, 'period' => '2026-10'],
            'fx' => ['na' => true],
            'power' => ['change_pct' => 0.0],
        ];
        $active = array_merge($base['active'], $over['active'] ?? []);
        unset($over['active']);

        return array_merge($base, $over, ['active' => $active]);   // flach: eine übergebene Lücke ersetzt den ganzen Eingang
    }

    private function eval(array $over = []): array
    {
        return (new RiskEngine(config('freshradar_methodik')))->evaluate($this->input($over));
    }

    public function test_calm_situation_is_stable_and_has_good_news(): void
    {
        $r = $this->eval();

        $this->assertSame('stable', $r['level']);
        $this->assertContains('Keine amtlichen Wetterwarnungen in Spanien', $r['positives']);
        $this->assertSame('3.3.0', $r['methodology']);
    }

    public function test_missing_input_is_a_gap_never_zero(): void
    {
        $r = $this->eval(['weather' => ['gap' => 'Land nicht abgedeckt'], 'hhi' => ['gap' => 'kein HS-Code']]);

        $this->assertNull($r['dimensions']['weather']['score']);
        $this->assertSame('gap', $r['dimensions']['weather']['status']);
        $this->assertNull($r['dimensions']['import']['score']);
        $this->assertStringContainsString('Datenlücke', $r['dimensions']['import']['text']);
    }

    public function test_without_weather_the_situation_is_unclear_not_stable_and_not_alarming(): void
    {
        // Kostendruck allein (Preise) darf ohne Wetterangabe weder entwarnen noch alarmieren.
        $r = $this->eval(['weather' => ['gap' => 'nicht abgedeckt'], 'hicp' => ['value' => 9.0], 'power' => ['change_pct' => 40.0]]);

        $this->assertSame('unclear', $r['level']);
    }

    public function test_strong_single_weather_signal_escalates_even_with_calm_rest(): void
    {
        $r = $this->eval(['weather' => ['severity' => 3, 'active_count' => 2]]);

        $this->assertSame('elevated', $r['level']);
        $this->assertStringContainsString('rot', $r['dimensions']['weather']['text']);
    }

    public function test_vulnerability_lifts_an_existing_signal_one_level(): void
    {
        $calm = $this->eval(['weather' => ['severity' => 2]]);                       // 2/4 = 50 % → Beobachten
        $fragile = $this->eval(['weather' => ['severity' => 2], 'hhi' => ['value' => 0.95], 'durability' => 'kurz',
            'active' => ['lat' => -33.0, 'lon' => -71.0, 'eu' => false, 'country' => 'CL']]);

        $this->assertSame('watch', $calm['level']);
        $this->assertSame('hoch', $fragile['vulnerability']['label']);
        $this->assertSame('elevated', $fragile['level']);
    }

    public function test_fragile_but_calm_stays_stable_and_says_so(): void
    {
        $r = $this->eval(['hhi' => ['value' => 0.95], 'durability' => 'kurz', 'active' => ['lat' => -33.0, 'lon' => -71.0, 'eu' => false, 'country' => 'CL']]);

        $this->assertSame('stable', $r['level']);
        $this->assertSame('hoch', $r['vulnerability']['label']);
        $this->assertStringContainsString('anfällig', $r['headline']);
    }

    public function test_price_decline_is_neutral_not_risk(): void
    {
        $falling = $this->eval(['hicp' => ['value' => -6.0]]);
        $rising = $this->eval(['hicp' => ['value' => 4.0]]);

        $this->assertSame(0.0, $falling['dimensions']['prices']['parts']['hicp']);
        $this->assertSame(1.0, $rising['dimensions']['prices']['parts']['hicp']);
        $this->assertNotEmpty(array_filter($falling['opportunities'], fn ($p) => str_contains($p, 'Verbraucherpreise sinken')));
        $this->assertSame($rising['score'], $this->eval(['hicp' => ['value' => 4.0]])['score']);
    }

    public function test_price_drop_is_a_buying_opportunity_but_never_changes_the_score(): void
    {
        $calm = $this->eval(['hicp' => ['value' => 0.0], 'power' => ['change_pct' => 0.0]]);
        $drop = $this->eval(['hicp' => ['value' => -3.0], 'fx' => ['currency' => 'TRY', 'change_pct' => 5.0], 'power' => ['change_pct' => -15.0]]);

        $this->assertSame($calm['score'], $drop['score']);
        $this->assertCount(3, $drop['opportunities']);
        $this->assertSame([], $calm['opportunities']);
        $this->assertStringNotContainsString('Ursache prüfen', implode(' ', $drop['opportunities']));
    }

    public function test_diesel_rise_adds_weighted_points_fall_is_only_an_opportunity_and_gap_is_listed(): void
    {
        $base = $this->eval(['diesel' => ['change_pct' => 0.0, 'weeks' => 4, 'period' => '2026-11-30']]);
        $rise = $this->eval(['diesel' => ['change_pct' => 9.0, 'weeks' => 4, 'period' => '2026-11-30']]);
        $fall = $this->eval(['diesel' => ['change_pct' => -11.0, 'weeks' => 4, 'period' => '2026-11-30']]);
        $gap = $this->eval(['diesel' => ['gap' => 'kein Dieselpreis abgerufen']]);

        $this->assertSame(0.0, $base['dimensions']['prices']['parts']['diesel']);
        $this->assertSame(1.5, $rise['dimensions']['prices']['parts']['diesel']);     // 3 Punkte × Gewicht 0,5
        $this->assertSame(0.0, $fall['dimensions']['prices']['parts']['diesel']);
        $this->assertSame($base['score'], $fall['score']);
        $this->assertGreaterThan($base['score'], $rise['score']);
        $this->assertNotEmpty(array_filter($fall['opportunities'], fn ($t) => str_contains($t, 'Diesel AT')));
        $this->assertSame('partial', $gap['dimensions']['prices']['status']);
        $this->assertContains('Dieselpreis: kein Dieselpreis abgerufen', $gap['dimensions']['prices']['missing']);
    }

    public function test_extreme_drop_warns_to_check_the_cause_and_gaps_give_no_hint(): void
    {
        $extreme = $this->eval(['hicp' => ['value' => -12.0]]);
        $gap = $this->eval(['hicp' => ['gap' => 'keine Daten'], 'fx' => ['gap' => 'x'], 'power' => ['gap' => 'y']]);

        $this->assertStringContainsString('Ursache prüfen', $extreme['opportunities'][0]);
        $this->assertSame([], $gap['opportunities']);
    }

    public function test_currency_only_counts_when_buying_gets_more_expensive(): void
    {
        $dearer = $this->eval(['fx' => ['currency' => 'TRY', 'change_pct' => -7.0]]);   // 7 % weniger TRY je EUR = teurer
        $cheaper = $this->eval(['fx' => ['currency' => 'TRY', 'change_pct' => 7.0]]);

        $this->assertSame(3.0, $dearer['dimensions']['prices']['parts']['fx']);
        $this->assertSame(0.0, $cheaper['dimensions']['prices']['parts']['fx']);
    }

    public function test_price_parts_missing_are_listed_and_dimension_is_partial(): void
    {
        $r = $this->eval(['fx' => ['gap' => 'keine EZB-Kurse für RSD'], 'power' => ['gap' => 'veraltet']]);
        $p = $r['dimensions']['prices'];

        $this->assertSame('partial', $p['status']);
        $this->assertCount(2, $p['missing']);
        $this->assertSame(0.25, $p['score']);        // nur der Preisindex (1 % / 4), nicht auf die fehlenden Teile hochgerechnet
    }

    public function test_all_price_inputs_missing_is_gap(): void
    {
        $r = $this->eval(['hicp' => ['gap' => 'a'], 'fx' => ['gap' => 'b'], 'power' => ['gap' => 'c']]);

        $this->assertNull($r['dimensions']['prices']['score']);
    }

    public function test_urgency_combines_level_and_importance_and_critical_is_reachable(): void
    {
        $r = $this->eval(['weather' => ['severity' => 3], 'events' => ['red' => 2, 'orange' => 0, 'names' => ['Sturm']], 'market_weight' => 5, 'alternatives' => 0,
            'hhi' => ['value' => 0.9]]);

        $this->assertSame('critical', $r['level']);
        $this->assertSame('high', $r['impact']['level']);
        $this->assertSame('now', $r['urgency']);
    }

    public function test_domestic_goods_have_no_import_route_and_no_fx(): void
    {
        $r = $this->eval(['active' => ['type' => 'at', 'label' => 'Marchfeld', 'country' => 'AT', 'country_name' => 'Österreich', 'lat' => 48.3, 'lon' => 16.75, 'eu' => true]]);

        $this->assertSame(0.0, $r['dimensions']['logistics']['score']);
        $this->assertContains('Heimische Saisonware – kurzer Weg', $r['positives']);
    }

    public function test_logistics_distance_non_eu_and_brenner(): void
    {
        $it = $this->eval(['active' => ['label' => 'Latina (IT)', 'country' => 'IT', 'country_name' => 'Italien', 'lat' => 41.47, 'lon' => 12.9, 'eu' => true]]);
        $cl = $this->eval(['active' => ['label' => 'Valparaíso (CL)', 'country' => 'CL', 'country_name' => 'Chile', 'lat' => -33.05, 'lon' => -71.55, 'eu' => false]]);

        $this->assertSame(1.0, $it['dimensions']['logistics']['score']);   // ~ 800 km = 0 Punkte + Brenner-Route 1
        $this->assertSame(4.0, $cl['dimensions']['logistics']['score']);   // > 6.000 km = 3 + Nicht-EU 2, gedeckelt auf 4
    }

    public function test_quality_is_capped_and_marked_partial_while_enrichments_are_missing(): void
    {
        $r = $this->eval(['durability' => 'kurz']);

        $this->assertSame(2.0, $r['dimensions']['quality']['score']);
        $this->assertSame('partial', $r['dimensions']['quality']['status']);
    }
}
