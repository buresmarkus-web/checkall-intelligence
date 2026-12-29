<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\EconomyRadar\Collectors\EconomyCollector;
use App\Modules\EconomyRadar\Collectors\MaterialPricesCollector;
use App\Modules\EconomyRadar\Risk\SeriesEngine;
use App\Modules\EconomyRadar\Services\EconomyBoard;
use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EconomyRadarTest extends TestCase
{
    use RefreshDatabase;

    private function e(): SeriesEngine
    {
        return new SeriesEngine(config('economyradar_methodik'));
    }

    /** @return list<array{0:string,1:float}> n Monatswerte, endend vor 2 Monaten, mit gleichmäßigem Wachstum $perMonth % */
    private function pts(int $n, float $perMonth, float $start = 100.0): array
    {
        $out = [];
        $v = $start;
        for ($i = $n - 1; $i >= 0; $i--) {
            $out[] = [now()->startOfMonth()->subMonths($i + 1)->format('Y-m'), round($v, 3)];
            $v *= 1 + $perMonth / 100;
        }

        return $out;
    }

    public function test_price_engine_flags_fast_rises_names_chances_and_needs_enough_history(): void
    {
        $calm = $this->e()->price($this->pts(30, 0.1));
        $this->assertSame('stable', $calm['level']);
        $rise = array_merge($this->pts(24, 0.1), array_map(fn ($p) => $p, []));
        // ruhige Vorgeschichte, dann starker Anstieg in den letzten 3 Monaten
        $p = $this->pts(24, 0.1);
        $last = end($p)[1];
        $p[21][1] = $last / 1.09;
        $p[22][1] = $last / 1.05;
        $p[20][1] = $last / 1.12;
        $r = $this->e()->price($p, 'high');
        $this->assertContains($r['level'], ['elevated', 'critical']);
        $this->assertContains($r['urgency'], ['high', 'now']);
        $this->assertCount(3, $r['dimensions']);
        $fall = $this->e()->price($this->pts(24, -1.5));
        $this->assertNotNull($fall['chance'], 'fallende Preise = Einkaufschance, getrennt von der Lage');
        $this->assertSame('stable', $fall['level'], 'fallende Preise erhöhen die Lage nicht');
        $short = $this->e()->price($this->pts(5, 1.0));
        $this->assertSame('unclear', $short['level']);
        $this->assertStringContainsString('zu wenig Verlauf', $short['headline']);
        $this->assertSame('data', $short['urgency']);
    }

    public function test_activity_engine_treats_falling_values_as_the_downturn_signal(): void
    {
        $down = $this->e()->activity($this->pts(20, -1.0), 'index');
        $this->assertContains($down['level'], ['elevated', 'critical']);
        $up = $this->e()->activity($this->pts(20, 1.2), 'index');
        $this->assertSame('stable', $up['level']);
        $this->assertNotNull($up['chance']);
        $bal = array_map(fn ($i) => [now()->startOfMonth()->subMonths(20 - $i)->format('Y-m'), -5.0 - $i * 1.0], range(0, 19));
        $this->assertContains($this->e()->activity($bal, 'balance')['level'], ['elevated', 'critical']);
        $this->assertSame('unclear', $this->e()->activity($this->pts(3, 1.0), 'index')['level']);
    }

    private function jsonStat(array $dims, array $series): array
    {
        // $dims: id-Reihenfolge; $series: ['AT' => [monat => wert]] (nur Dimensionen geo und time mehrwertig)
        $times = array_keys(array_values($series)[0]);
        $geos = array_keys($series);
        $flat = [];
        foreach ($geos as $gi => $g) {
            foreach ($times as $ti => $t) {
                $flat[(string) ($gi * count($times) + $ti)] = $series[$g][$t];
            }
        }

        return ['id' => ['freq', 'geo', 'time'], 'size' => [1, count($geos), count($times)], 'dimension' => [
            'freq' => ['category' => ['index' => ['M' => 0]]], 'geo' => ['category' => ['index' => array_flip($geos)]], 'time' => ['category' => ['index' => array_flip($times)]]], 'value' => $flat];
    }

    public function test_economy_collector_stores_series_per_market_and_names_missing_countries_as_gaps(): void
    {
        $months = array_map(fn ($i) => now()->startOfMonth()->subMonths(20 - $i)->format('Y-m'), range(0, 19));
        $vals = array_combine($months, array_map(fn ($i) => 100 + $i, range(0, 19)));
        Http::fake(['*eurostat*' => Http::response($this->jsonStat([], ['AT' => $vals, 'DE' => $vals]))]);   // keine Schweiz
        $rows = collect((new EconomyCollector)->collect())->groupBy('market');
        $this->assertSame('ok', $rows['AT']->first()['status'] ?? 'ok');
        $this->assertNotNull($rows['AT']->first()['value']);
        $ch = $rows['CH']->first();
        $this->assertSame('gap', $ch['status']);
        $this->assertNull($ch['value'], 'Schweiz fehlt in der Quelle: Lücke, nicht 0');
    }

    public function test_material_collector_covers_all_materials_and_markets(): void
    {
        Http::fake(['*eurostat*' => Http::response(['id' => ['geo', 'nace_r2', 'time'], 'size' => [1, 1, 3], 'dimension' => [
            'geo' => ['category' => ['index' => ['DE' => 0]]], 'nace_r2' => ['category' => ['index' => ['C24' => 0]]], 'time' => ['category' => ['index' => ['2026-08' => 0, '2026-09' => 1, '2026-10' => 2]]]], 'value' => ['0' => 100.0, '1' => 101.0, '2' => 102.0]])]);
        $rows = collect((new MaterialPricesCollector)->collect());
        $this->assertCount(30, $rows);   // 10 Materialgruppen × 3 Länder
        $de = $rows->first(fn ($r) => $r['market'] === 'DE' && $r['subject_key'] === 'metalle');
        $this->assertSame(102.0, $de['value']);
        $this->assertSame('gap', $rows->first(fn ($r) => $r['market'] === 'AT' && $r['subject_key'] === 'metalle')['status']);
    }

    public function test_board_page_and_home_block_show_values_and_gaps(): void
    {
        $mk = fn ($src, $type, $key, $market, $pts) => Observation::create(['market' => $market, 'source_key' => $src, 'subject_type' => $type, 'subject_key' => $key, 'metric' => 'x', 'period' => end($pts)[0], 'value' => end($pts)[1], 'status' => 'ok', 'payload' => ['points' => $pts], 'fetched_at' => now()]);
        $mk('eurostat_ppi', 'material', 'metalle', 'AT', $this->pts(30, 1.2));
        $mk('eurostat_economy', 'indicator', 'production', 'AT', $this->pts(20, -1.0));
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity', 'energy'], 'markets' => ['AT']]);
        $this->actingAs($u);
        $this->get('/app/rohstoffe/materialien')->assertOk()->assertSee('Industriematerialien')->assertSee('Metalle (Stahl, Nichteisen)')->assertSee('Datenlücke')->assertSee('keine Tagespreise');
        $this->get('/app')->assertOk()->assertSee('Wirtschaftslage')->assertSee('Industrieproduktion')->assertSee('Verbrauchervertrauen');
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]))->get('/app/rohstoffe/materialien')->assertRedirect();
        $b = app(EconomyBoard::class)->materials('AT');
        $this->assertSame('metalle', $b[0]['key'], 'schlechteste zuerst');
        $this->assertSame('unclear', end($b)['level']);
    }
}
