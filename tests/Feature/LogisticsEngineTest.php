<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\LogisticsRadar\Models\LogisticsScore;
use App\Modules\LogisticsRadar\Risk\LogisticsEngine;
use App\Modules\LogisticsRadar\Services\LogisticsAssessment;
use App\Modules\LogisticsRadar\Services\LogisticsScoreRunner;
use App\Modules\LogisticsRadar\Services\LogisticsTrend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsEngineTest extends TestCase
{
    use RefreshDatabase;

    private function e(): LogisticsEngine
    {
        return new LogisticsEngine(config('logisticsradar_methodik'));
    }

    private function dim(array $r, string $k): array
    {
        return collect($r['dimensions'])->firstWhere('key', $k);
    }

    public function test_road_levels_follow_the_thresholds(): void
    {
        $calm = $this->e()->assess('strasse', ['closures' => 1, 'warnings' => 10, 'diesel_week_pct' => 0.5, 'alarm_severity' => 0]);
        $this->assertSame('stable', $calm['level']);
        $this->assertSame(0, $calm['score']);

        $bad = $this->e()->assess('strasse', ['closures' => 9, 'warnings' => 90, 'diesel_week_pct' => 9.0, 'alarm_severity' => 3]);
        $this->assertSame(9, $bad['score']);   // 3 + 2 + 2 + 2
        $this->assertSame('critical', $bad['level']);
        $this->assertSame('now', $bad['urgency']);
    }

    public function test_missing_data_is_a_gap_and_two_dimensions_are_needed(): void
    {
        $r = $this->e()->assess('strasse', ['closures' => 10, 'warnings' => null, 'diesel_week_pct' => null, 'alarm_severity' => null]);
        $this->assertNull($this->dim($r, 'stau')['score']);
        $this->assertStringContainsString('Datenlücke', $this->dim($r, 'stau')['text']);
        $this->assertSame('unclear', $r['level'], 'nur 1 Dimension mit Daten: Unklar, nie Entwarnung');
        $this->assertSame(3, $r['missing']);
    }

    public function test_rail_is_unclear_with_a_named_reason(): void
    {
        $r = $this->e()->assess('schiene', []);
        $this->assertSame('unclear', $r['level']);
        $this->assertStringStartsWith('Datenlücke:', $r['headline']);
        $this->assertSame([], $r['dimensions']);
    }

    public function test_air_is_rated_by_airport_weather_alone_and_needs_enough_airports(): void
    {
        $calm = $this->e()->assess('luft', ['airports_total' => 10, 'airports_restricted' => 0, 'airports_names' => []]);
        $this->assertSame('stable', $calm['level']);
        $bad = $this->e()->assess('luft', ['airports_total' => 10, 'airports_restricted' => 3, 'airports_names' => ['Amsterdam', 'Frankfurt', 'Lüttich']]);
        $this->assertSame(3, $this->dim($bad, 'hubs')['score']);
        $this->assertSame('critical', $bad['level']);   // 3 von 4 Punkten
        $this->assertStringContainsString('Amsterdam, Frankfurt, Lüttich', $this->dim($bad, 'hubs')['text']);
        $few = $this->e()->assess('luft', ['airports_total' => 4, 'airports_restricted' => 4]);
        $this->assertSame('unclear', $few['level'], 'zu wenige Meldungen: keine Lage, nie Entwarnung');
        $this->assertStringContainsString('Datenlücke', $this->dim($few, 'hubs')['text']);
    }

    public function test_sea_ports_and_chokepoints(): void
    {
        $r = $this->e()->assess('see', ['ports_total' => 10, 'ports_flagged' => 2, 'ports_names' => ['Genua', 'Triest'], 'chokepoints_flagged' => ['Suezkanal']]);
        $this->assertSame(3 + 2, $r['score']);   // 2 Häfen = 3, 1 Engstelle = 2; Treibstoff ohne Daten = Lücke
        $this->assertNull($this->dim($r, 'bunker')['score']);
        $this->assertSame('critical', $r['level']);
        $this->assertStringContainsString('Genua, Triest', $this->dim($r, 'haefen')['text']);
        $none = $this->e()->assess('see', ['ports_total' => 0, 'ports_flagged' => null, 'chokepoints_flagged' => null]);
        $this->assertSame('unclear', $none['level']);
    }

    public function test_inland_waterways_use_glw_for_the_rhine_and_state_for_the_danube(): void
    {
        $r = $this->e()->assess('binnen', ['rhein' => ['ratio' => 0.99, 'station' => 'Kaub', 'high' => false, 'count' => 5], 'donau' => ['total' => 4, 'low' => 3, 'high' => false]]);
        $this->assertSame(2, $this->dim($r, 'rhein')['score']);   // unter dem gleichwertigen Wasserstand
        $this->assertSame(3, $this->dim($r, 'donau')['score']);   // 75 % der Pegel niedrig
        $this->assertSame('critical', $r['level']);               // 5 von 8 Punkten = 62,5 % ≥ 60 %
    }

    public function test_fuel_costs_count_for_road_inland_waterways_and_sea(): void
    {
        $road = $this->e()->assess('strasse', ['closures' => 0, 'warnings' => 0, 'diesel_week_pct' => 9.0, 'alarm_severity' => 0]);
        $this->assertSame(2, $this->dim($road, 'kosten')['score']);
        $inland = $this->e()->assess('binnen', ['rhein' => ['ratio' => 3.0, 'station' => 'Köln', 'high' => false, 'count' => 5], 'donau' => ['total' => 4, 'low' => 0, 'high' => false], 'diesel_week_pct' => 5.0]);
        $this->assertSame(1, $this->dim($inland, 'kosten')['score']);
        $this->assertSame(1, $inland['score']);
        $sea = $this->e()->assess('see', ['ports_total' => 3, 'ports_flagged' => 0, 'chokepoints_flagged' => [], 'brent_30d_pct' => 22.0]);
        $this->assertSame(2, $this->dim($sea, 'bunker')['score']);
        $this->assertStringContainsString('Schiffstreibstoff', $this->dim($sea, 'bunker')['text']);
    }

    public function test_high_water_counts_full_points_and_normal_levels_score_zero(): void
    {
        $hw = $this->e()->assess('binnen', ['rhein' => ['ratio' => 2.0, 'station' => 'Kaub', 'high' => true, 'count' => 5], 'donau' => ['total' => 4, 'low' => 0, 'high' => false]]);
        $this->assertSame(4, $this->dim($hw, 'rhein')['score']);
        $ok = $this->e()->assess('binnen', ['rhein' => ['ratio' => 3.0, 'station' => 'Köln', 'high' => false, 'count' => 5], 'donau' => ['total' => 4, 'low' => 0, 'high' => false]]);
        $this->assertSame(0, $ok['score']);
        $this->assertSame('stable', $ok['level']);
    }

    public function test_assessment_builds_inputs_from_observations_and_ignores_old_or_gap_rows(): void
    {
        $now = now();
        $mk = fn ($src, $type, $key, $metric, $v, $payload, $fetched = null, $status = 'ok') => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => $type, 'subject_key' => $key, 'metric' => $metric,
            'period' => 'p', 'value' => $v, 'status' => $status, 'payload' => $payload, 'fetched_at' => $fetched ?? $now]);
        foreach (['A1' => [2, 20], 'A2' => [1, 10], 'A3' => [1, 5], 'A5' => [0, 5], 'A6' => [0, 5], 'A7' => [0, 5]] as $road => [$cl, $w]) {
            $mk('autobahn_api', 'road', $road, 'traffic_counts', $cl, ['roadworks' => 10, 'closures' => $cl, 'warnings' => $w]);
        }
        $mk('pegelonline', 'gauge', 'RHEIN|KAUB', 'water_level_cm', 70.0, ['water' => 'RHEIN', 'name' => 'Kaub', 'scored' => true, 'state' => 'normal', 'state_hw' => 'normal', 'glw' => 77]);
        $mk('pegelonline', 'gauge', 'DONAU|PASSAU', 'water_level_cm', 395.0, ['water' => 'DONAU', 'name' => 'Passau', 'scored' => true, 'state' => 'low', 'state_hw' => 'normal']);
        $mk('pegelonline', 'gauge', 'DONAU|GREIN', 'water_level_cm', 708.0, ['water' => 'DONAU', 'name' => 'Grein', 'scored' => false, 'state' => 'unknown', 'state_hw' => 'normal']);
        $mk('pegelonline', 'gauge', 'DONAU|VILSHOFEN', 'water_level_cm', 291.0, ['water' => 'DONAU', 'name' => 'Vilshofen', 'scored' => true, 'state' => 'low', 'state_hw' => 'normal'], $now->copy()->subDay());   // zu alt
        $mk('portwatch_ports', 'port', 'port446', 'portcalls_7d_avg', 16.0, ['name' => 'Hamburg', 'flag' => true]);
        $mk('portwatch_ports', 'port', 'port1114', 'portcalls_7d_avg', null, [], null, 'gap');

        $a = app(LogisticsAssessment::class)->forMarket('AT');
        $in = $a['modes']['strasse']['input'];
        $this->assertSame(4, $in['closures']);
        $this->assertSame(50, $in['warnings']);
        $this->assertNull($in['diesel_week_pct'], 'ohne Dieseldaten: Lücke');
        $this->assertSame(['Hamburg'], $a['modes']['see']['input']['ports_names']);
        $this->assertSame(1, $a['modes']['see']['input']['ports_total'], 'Lückenzeile zählt nicht');
        $bin = $a['modes']['binnen']['input'];
        $this->assertEqualsWithDelta(0.909, $bin['rhein']['ratio'], 0.001);
        $this->assertSame(['total' => 1, 'low' => 1, 'high' => false], $bin['donau'], 'nur bewertete, aktuelle Pegel');
        $this->assertSame('unclear', $a['modes']['schiene']['level']);
        $this->assertSame(['airports_total' => 0, 'airports_restricted' => 0, 'airports_names' => []], $a['modes']['luft']['input']);
        $this->assertSame('unclear', $a['modes']['luft']['level'], 'ohne Flughafenwetter: Datenlücke');
    }

    public function test_too_few_roads_give_no_sum(): void
    {
        Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => 'A1', 'metric' => 'traffic_counts', 'period' => 'current', 'value' => 1, 'status' => 'ok',
            'payload' => ['roadworks' => 1, 'closures' => 1, 'warnings' => 1], 'fetched_at' => now()]);
        $this->assertNull(app(LogisticsAssessment::class)->input('strasse', 'AT')['closures']);
    }

    public function test_score_runner_stores_changes_only_and_trend_compares_with_yesterday(): void
    {
        $r = app(LogisticsScoreRunner::class);
        $this->assertSame(15, $r->run());   // 5 Verkehrsträger × 3 Märkte
        $this->assertSame(0, $r->run(), 'unverändert und jünger als 20 Stunden: nichts neu');
        LogisticsScore::query()->update(['calculated_at' => now()->subHours(26)]);
        LogisticsScore::where('market', 'AT')->where('mode', 'see')->update(['level' => 'watch', 'urgency' => 'watch']);
        $t = app(LogisticsTrend::class)->changes('AT', ['see' => 'See']);
        $this->assertSame([], $t['changes'], 'noch keine neuere Berechnung');
        $this->assertGreaterThan(0, $r->run(), 'älter als 20 Stunden bzw. geändert: neu gespeichert');
        $t = app(LogisticsTrend::class)->changes('AT', ['see' => 'See']);
        $this->assertSame('data', $t['changes'][0]['kind'], 'früher Beobachten, jetzt ohne Daten: Datenlage geändert');
        $this->assertSame('See', $t['changes'][0]['name']);
    }
}
