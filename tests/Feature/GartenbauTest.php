<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\EconomyRadar\Collectors\GartenbauCollector;
use App\Modules\EconomyRadar\Risk\GartenbauEngine;
use App\Modules\EconomyRadar\Services\GartenbauBoard;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GartenbauTest extends TestCase
{
    use RefreshDatabase;

    private function engine(): GartenbauEngine
    {
        return new GartenbauEngine(config('gartenbau_methodik'));
    }

    /** 30 Monatswerte bis 2026-08: Vorjahreszeitraum $base, letzte 3 Monate $recent (jeweils je Monat). */
    private function points(float $base, float $recent, int $n = 30): array
    {
        $out = [];
        $t = mktime(0, 0, 0, 8, 1, 2026);
        for ($i = $n - 1; $i >= 0; $i--) {
            $m = date('Y-m', strtotime("-$i months", $t));
            $out[] = [$m, $i < 3 ? $recent : $base];
        }

        return $out;
    }

    public function test_config_is_versioned(): void
    {
        $this->assertSame('1.0.0', config('gartenbau_methodik.version'));
        $this->assertSame(['0603', '0602', '0601'], array_keys(config('gartenbau.products')));
    }

    public function test_calm_falling_and_rising_imports(): void
    {
        $calm = $this->engine()->trade($this->points(100, 100));
        $this->assertSame('stable', $calm['level']);
        $this->assertEqualsWithDelta(0.0, $calm['pct3'], 0.01);
        $drop = $this->engine()->trade($this->points(100, 60));   // -40 % in 3 Monaten
        $this->assertContains($drop['level'], ['elevated', 'critical']);
        $this->assertStringContainsString('3 Monate', $drop['headline']);
        $this->assertSame('2026-08', $drop['last_month']);
        $up = $this->engine()->trade($this->points(100, 150));
        $this->assertSame('stable', $up['level'], 'steigende Einfuhr ist kein Risiko');
    }

    public function test_too_short_or_broken_series_is_unclear_never_calm(): void
    {
        $this->assertSame('unclear', $this->engine()->trade($this->points(100, 100, 10))['level']);
        $this->assertSame('unclear', $this->engine()->trade([])['level']);
        $gap = $this->points(100, 60);
        unset($gap[28]);   // ein Monat fehlt in den letzten 3
        $this->assertSame('unclear', $this->engine()->trade(array_values($gap))['level']);
        $zero = $this->points(0, 50);
        $this->assertSame('unclear', $this->engine()->trade($zero)['level'], 'Vorjahr 0: kein Prozentwert, keine Behauptung');
    }

    private function comextBody(array $partners, array $values): array
    {
        $months = [];
        $t = mktime(0, 0, 0, 8, 1, 2026);
        for ($i = 29; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("-$i months", $t))] = 29 - $i;
        }
        $n = count($months);
        $vals = [];
        foreach ($partners as $pi => $p) {
            foreach (array_keys($months) as $mi => $m) {
                $vals[(string) ($pi * $n + $mi)] = $values[$p]($mi);
            }
        }

        return ['id' => ['freq', 'reporter', 'partner', 'product', 'flow', 'indicators', 'time'], 'size' => [1, 1, count($partners), 1, 1, 1, $n],
            'dimension' => ['freq' => ['category' => ['index' => ['M' => 0]]], 'reporter' => ['category' => ['index' => ['DE' => 0]]],
                'partner' => ['category' => ['index' => array_flip($partners)]], 'product' => ['category' => ['index' => ['0603' => 0]]],
                'flow' => ['category' => ['index' => ['1' => 0]]], 'indicators' => ['category' => ['index' => ['VALUE_IN_EUROS' => 0]]], 'time' => ['category' => ['index' => $months]]],
            'value' => $vals, 'updated' => '2026-11-13T11:00:00+0100'];
    }

    public function test_collector_reads_comext_and_the_fertiliser_index_and_marks_missing_series_as_gaps(): void
    {
        config(['gartenbau.partners' => ['NL', 'KE'], 'gartenbau.products' => ['0603' => 'Schnittblumen']]);
        Http::fake([
            '*comext*' => Http::response($this->comextBody(['WORLD', 'NL', 'KE'], ['WORLD' => fn ($i) => 1000 + $i, 'NL' => fn ($i) => 600, 'KE' => fn ($i) => $i >= 27 ? 20 : 100])),
            '*sts_inppd_m*' => Http::response(['id' => ['nace_r2', 'geo', 'time'], 'size' => [1, 1, 14], 'dimension' => ['nace_r2' => ['category' => ['index' => ['C2015' => 0]]], 'geo' => ['category' => ['index' => ['DE' => 0]]], 'time' => ['category' => ['index' => array_combine(array_map(fn ($i) => date('Y-m', strtotime("2025-07-01 +$i months")), range(0, 13)), range(0, 13))]]], 'value' => array_combine(array_map('strval', range(0, 13)), range(100, 113))]),
        ]);
        $rows = collect((new GartenbauCollector)->collect());
        $de = $rows->where('market', 'DE')->where('subject_type', 'trade')->keyBy('subject_key');
        $this->assertSame(['0603|WORLD', '0603|NL', '0603|KE'], $de->keys()->all());
        $this->assertSame('2026-08', $de['0603|WORLD']['period']);
        $this->assertCount(30, $de['0603|KE']['payload']['points']);
        $this->assertSame('gap', $rows->where('market', 'AT')->where('subject_type', 'trade')->first()['status'], 'AT liefert in der Antwort nichts: Lücke, nie 0');
        $this->assertSame('gap', $rows->where('market', 'CH')->where('subject_type', 'trade')->first()['status']);
        $fert = $rows->where('subject_type', 'fertiliser')->keyBy('market');
        $this->assertSame('ok', $fert['DE']['status'] ?? 'ok');
        $this->assertSame('gap', $fert['AT']['status']);
        $this->assertStringContainsString('Eurostat', $rows->where('market', 'CH')->first()['gap_reason']);
    }

    public function test_collector_fails_visibly_when_the_source_is_down(): void
    {
        Http::fake(['*' => Http::response('x', 503)]);
        $this->expectException(\RuntimeException::class);
        (new GartenbauCollector)->collect();
    }

    public function test_board_and_page_show_partners_with_country_levels_and_honest_gaps(): void
    {
        $this->seedBoard();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity']]);
        $res = $this->actingAs($u)->get('/app/rohstoffe/gartenbau?markt=DE')->assertOk();
        $res->assertSee('Gartenbau')->assertSee('Schnittblumen')->assertSee('Kenia')->assertSee('Niederlande')->assertSee('Einfuhr')->assertSee('Quelle und Stand', false);
        $res->assertSee('Keine Marktpreise')->assertSee('Methodik 1.0.0');
        $this->get('/app/rohstoffe/gartenbau?markt=CH')->assertOk()->assertSee('Datenlücke');
        $b = app(GartenbauBoard::class)->forMarket('DE');
        $this->assertSame('Kenia', $b['products']['0603']['partners'][0]['name'], 'größter Rückgang zuerst');
        $this->assertStringContainsString('Kenia', implode(' ', $b['products']['0603']['flags']));
    }

    private function seedBoard(): void
    {
        $mk = function (string $hs, string $partner, float $base, float $recent) {
            Observation::create(['market' => 'DE', 'source_key' => 'eurostat_gartenbau', 'subject_type' => 'trade', 'subject_key' => "$hs|$partner", 'metric' => 'import_eur', 'period' => '2026-08', 'value' => $recent, 'status' => 'ok', 'fetched_at' => now(),
                'payload' => ['points' => $this->points($base, $recent)]]);
        };
        $mk('0603', 'WORLD', 1000, 800);
        $mk('0603', 'NL', 600, 580);
        $mk('0603', 'KE', 200, 60);   // -70 %, Anteil 20 %
        SourceStatus::syncWithConfig();
        SourceStatus::where('key', 'eurostat_gartenbau')->update(['last_ok_at' => now()]);
    }

    public function test_explain_page_help_and_navigation_mention_the_new_area_and_access_is_by_radar(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity']]);
        $this->actingAs($u)->get('/app/rohstoffe/erklaerung')->assertOk()->assertSee('Sinkende Einfuhr ist ein Hinweis, kein Beweis')->assertSee('Bewusst Datenlücke');
        $this->get('/app/rohstoffe')->assertOk()->assertSee('Gartenbau');
        $this->get('/app/hilfe')->assertOk()->assertSee('Gartenbau (Rohstoffe)');
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]))->get('/app/rohstoffe/gartenbau')->assertRedirect();
    }
}
