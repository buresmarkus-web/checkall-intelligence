<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityScore;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use App\Modules\CommodityRadar\Risk\CommodityEngine;
use App\Modules\CommodityRadar\Services\CommodityAssessment;
use App\Modules\CommodityRadar\Services\CommodityBoard;
use App\Modules\CommodityRadar\Services\CommodityScoreRunner;
use App\Modules\CommodityRadar\Services\CommodityTrend;
use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommodityMethodikTest extends TestCase
{
    use RefreshDatabase;

    private function engine(): CommodityEngine
    {
        return new CommodityEngine(config('commodityradar_methodik'));
    }

    private function in(array $o = []): array
    {
        return $o + ['months' => 119, 'm1_pct' => 0.5, 'm3_pct' => 1.0, 'sigma_all' => 5.0, 'sigma_recent' => 5.0, 'fx_loss_pct' => 0.0];
    }

    public function test_calm_market_is_stable_and_names_the_two_missing_dimensions(): void
    {
        $r = $this->engine()->assess($this->in());

        $this->assertSame('stable', $r['level']);
        $this->assertSame(2, $r['missing']);   // Herkunft/Versorgung und Ereignisse sind noch nicht angebunden
        foreach (['supply', 'events'] as $k) {
            $d = collect($r['dimensions'])->firstWhere('key', $k);
            $this->assertNull($d['score']);
            $this->assertStringContainsString('Datenlücke', $d['text']);
        }
    }

    public function test_an_unusually_strong_rise_scores_by_the_commodities_own_volatility(): void
    {
        // +12 % bei üblich ±5 % = 2,4-fach (2 Pkt.), 3 Monate +25 % bei üblich 5·√3 = 8,7 → 2,9-fach (2 Pkt.)
        $r = $this->engine()->assess($this->in(['m1_pct' => 12.0, 'm3_pct' => 25.0, 'sigma_recent' => 8.0, 'fx_loss_pct' => 9.0]));
        $score = fn ($k) => collect($r['dimensions'])->firstWhere('key', $k)['score'];

        $this->assertSame(4, $score('price'));
        $this->assertSame(2, $score('volatility'));   // 8 ÷ 5 = 1,6-fach
        $this->assertSame(2, $score('currency'));
        $this->assertSame(8, $r['score']);
        $this->assertSame(8, $r['max']);   // Herkunft und Ereignisse zählen nicht mit
        $this->assertSame('critical', $r['level']);
        $this->assertSame('now', $r['urgency']);

        // dieselbe Veränderung bei einem unruhigen Rohstoff (üblich ±12 %) ist nichts Besonderes
        $calm = $this->engine()->assess($this->in(['m1_pct' => 12.0, 'm3_pct' => 25.0, 'sigma_all' => 12.0, 'sigma_recent' => 12.0]));
        $this->assertSame(2, collect($calm['dimensions'])->firstWhere('key', 'price')['score']);   // 12 ÷ 12 = 1,0-fach → 1; 25 ÷ 20,8 = 1,2-fach → 1
    }

    public function test_float_thresholds_are_not_rounded_away(): void
    {
        // 1,5-fache Schwankung → 2 Punkte, 1,2-fache → 1 Punkt (als Kommazahl-Schlüssel wären beide Stufen zu „1“ verschmolzen)
        $s = fn ($recent) => collect($this->engine()->assess($this->in(['sigma_recent' => $recent]))['dimensions'])->firstWhere('key', 'volatility')['score'];
        $this->assertSame(2, $s(7.5));
        $this->assertSame(1, $s(6.0));
        $this->assertSame(0, $s(5.5));
    }

    public function test_falling_prices_are_an_opportunity_and_never_raise_the_score(): void
    {
        $r = $this->engine()->assess($this->in(['m1_pct' => -12.0, 'm3_pct' => -20.0]));

        $this->assertSame(0, collect($r['dimensions'])->firstWhere('key', 'price')['score']);
        $this->assertSame('stable', $r['level']);
        $this->assertStringContainsString('ungewöhnlich stark gefallen', $r['opportunity']);
        $this->assertNull($this->engine()->assess($this->in(['m1_pct' => -3.0, 'm3_pct' => -2.0]))['opportunity']);
    }

    public function test_too_little_history_or_missing_rate_is_a_gap_and_two_gaps_mean_unclear(): void
    {
        $short = $this->engine()->assess($this->in(['months' => 20]));
        $this->assertNull(collect($short['dimensions'])->firstWhere('key', 'price')['score']);

        $r = $this->engine()->assess($this->in(['months' => 20, 'fx_loss_pct' => null]));   // nur Schwankung hat Daten
        $this->assertSame('unclear', $r['level']);
        $this->assertSame('data', $r['urgency']);
        $this->assertNull($r['opportunity']);   // ohne Vergleichsbasis keine Chance behaupten
    }

    public function test_importance_follows_the_customers_cost_share(): void
    {
        $e = $this->engine();
        $this->assertSame('mid', $e->impactFromShare(null));
        $this->assertSame('high', $e->impactFromShare(12.0));
        $this->assertSame('mid', $e->impactFromShare(4.0));
        $this->assertSame('low', $e->impactFromShare(1.0));
        $this->assertSame('high', $e->urgency('elevated', 'high'));
        $this->assertSame('watch', $e->urgency('elevated', 'low'));
    }

    // ---------------------------------------------------------------- Daten → Eingabe

    private function series(array $usd): void
    {
        Observation::create(['source_key' => 'wb_pinksheet', 'market' => 'EU', 'subject_type' => 'commodity', 'subject_key' => 'kupfer', 'metric' => 'price_usd',
            'period' => array_key_last($usd), 'value' => end($usd), 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['points' => collect($usd)->map(fn ($v, $ym) => [$ym, $v])->values()->all(), 'per' => 't']]);
    }

    private function fxSeries(string $cur, array $perEur): void
    {
        Observation::create(['source_key' => 'wb_pinksheet', 'market' => 'EU', 'subject_type' => 'fx', 'subject_key' => $cur, 'metric' => 'per_eur',
            'period' => array_key_last($perEur), 'value' => end($perEur), 'status' => 'ok', 'fetched_at' => now(), 'payload' => ['points' => collect($perEur)->map(fn ($v, $ym) => [$ym, $v])->values()->all()]]);
    }

    private function months(int $n): array
    {
        return array_map(fn ($i) => now()->startOfMonth()->subMonths($n - 1 - $i)->format('Y-m'), range(0, $n - 1));
    }

    public function test_inputs_are_computed_from_the_stored_months_and_the_currency_differs_per_market(): void
    {
        $ms = $this->months(60);
        $usd = [];
        foreach ($ms as $i => $ym) {
            $usd[$ym] = 1000 * (1 + 0.01 * (($i % 2) ? 1 : -1)) * (1 + $i * 0.001);   // kleine Schwankung
        }
        $usd[end($ms)] = $usd[$ms[58]] * 1.25;    // letzter Monat +25 %
        $this->series($usd);
        // Euro verliert in 3 Monaten 10 % gegenüber dem Dollar (USD je EUR: 1,20 → 1,08); CHF je EUR bleibt gleich → Franken verliert ebenfalls
        $this->fxSeries('USD', collect($ms)->mapWithKeys(fn ($ym, $i) => [$ym => $i >= 57 ? 1.08 : 1.20])->all());
        $this->fxSeries('CHF', collect($ms)->mapWithKeys(fn ($ym) => [$ym => 0.90])->all());
        $a = app(CommodityAssessment::class);

        $in = $a->input((new CommodityBoard)->rawUsd('kupfer'), 10.0);
        $this->assertEqualsWithDelta(25.0, $in['m1_pct'], 0.01);
        $this->assertSame(59, $in['months']);

        $at = $a->forMarket('AT')['items']['kupfer'];
        $ch = $a->forMarket('CH')['items']['kupfer'];
        $this->assertEqualsWithDelta(10.0, $at['input']['fx_loss_pct'], 0.01);   // 1 − 1,08/1,20
        $this->assertEqualsWithDelta(10.0, $ch['input']['fx_loss_pct'], 0.01);   // USD je CHF = (USD je EUR) ÷ (CHF je EUR): gleiche Relation
        $this->assertContains($at['level'], ['elevated', 'critical']);
        $gold = $a->forMarket('AT')['items']['gold'];                                  // Gold hat in diesem Test keine Preise
        $this->assertSame(1, 5 - $gold['missing']);                                    // nur die Währung hat Daten
        $this->assertSame('unclear', $gold['level']);                                  // eine Dimension reicht nicht – nie Entwarnung
    }

    public function test_scores_are_stored_only_when_something_changed_or_after_20_hours_and_trend_compares_with_yesterday(): void
    {
        $ms = $this->months(60);
        $usd = collect($ms)->mapWithKeys(fn ($ym, $i) => [$ym => 1000 * (1 + 0.01 * (($i % 2) ? 1 : -1))])->all();
        $this->series($usd);
        $this->fxSeries('USD', collect($ms)->mapWithKeys(fn ($ym) => [$ym => 1.1])->all());
        $this->fxSeries('CHF', collect($ms)->mapWithKeys(fn ($ym) => [$ym => 0.9])->all());
        $runner = app(CommodityScoreRunner::class);

        $first = $runner->run();
        $this->assertSame(count(config('commodities.items')) * 3, $first);          // 3 Märkte
        $this->assertSame(0, $runner->run());                                        // nichts geändert, jünger als 20 Stunden → nichts Neues
        $this->assertNotNull(CommodityScore::where(['market' => 'AT', 'commodity' => 'kupfer'])->first()->input['sigma_all']);

        // gestern war Kupfer in AT „Kritisch“ – jetzt Stabil
        CommodityScore::where(['market' => 'AT', 'commodity' => 'kupfer'])->update(['calculated_at' => now()->subHours(26), 'level' => 'critical', 'urgency' => 'now']);
        $this->assertSame(1, $runner->run());                                        // nur der geänderte Rohstoff wird neu gespeichert

        $t = app(CommodityTrend::class)->changes('AT', ['kupfer' => 'Kupfer']);
        $this->assertNotNull($t['ref']);
        $this->assertSame('better', collect($t['changes'])->firstWhere('key', 'kupfer')['kind']);

        CommodityScore::query()->update(['calculated_at' => now()->subHours(30)]);   // alles älter als 20 Stunden → wird aufgefrischt
        $this->assertSame(count(config('commodities.items')) * 3, $runner->run());

    }

    public function test_trend_without_a_reference_says_so(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['commodity']]));
        $this->get('/app/rohstoffe')->assertOk()->assertSee('Noch kein Vergleichsstand')->assertSee('Meine Rohstoffe');
    }

    // ---------------------------------------------------------------- Meine Rohstoffe

    public function test_my_commodities_with_cost_share_effect_and_per_user_importance(): void
    {
        $ms = $this->months(60);
        $usd = collect($ms)->mapWithKeys(fn ($ym) => [$ym => 1000.0])->all();
        $usd[$ms[58]] = 1000.0;
        $usd[$ms[59]] = 900.0;   // −10 % zum Vormonat
        $this->series($usd);
        $this->fxSeries('USD', collect($ms)->mapWithKeys(fn ($ym) => [$ym => 1.0])->all());
        $u = User::factory()->member()->create(['radars' => ['commodity'], 'markets' => ['AT']]);
        $other = User::factory()->member()->create(['radars' => ['commodity']]);
        $this->actingAs($u);

        $this->post('/app/rohstoffe/kupfer/merkliste')->assertRedirect();
        $this->assertSame(1, CommodityWatch::where('user_id', $u->id)->count());
        $this->post('/app/rohstoffe/kupfer/anteil', ['cost_share' => '12,5'])->assertRedirect();
        $this->assertSame(12.5, CommodityWatch::where('user_id', $u->id)->first()->cost_share);

        $a = app(CommodityAssessment::class);
        $lage = $a->forMarket('AT')['items'];
        $mine = $a->mine($u->id, $lage, (new CommodityBoard)->items('EUR'));
        $this->assertSame('high', $mine['rows'][0]['impact']);
        $this->assertEqualsWithDelta(-1.25, $mine['rows'][0]['effect'], 0.01);          // 12,5 % × −10 %
        $this->assertEqualsWithDelta(-1.25, $mine['effect_sum'], 0.01);
        $this->assertSame([], $a->mine($other->id, $lage, [])['rows']);                  // jeder sieht nur die eigene Liste

        $this->get('/app/rohstoffe')->assertOk()->assertSee('Meine Rohstoffe')->assertSee('Kupfer')->assertSee('12,5 %')->assertSee('-1,25');
        $this->get('/app/rohstoffe/kupfer')->assertOk()->assertSee('Anteil an Ihren Materialkosten: 12,50 %')->assertSee('Entfernen')->assertSee('Lage (Methodik 1.0.0)');

        $this->post('/app/rohstoffe/kupfer/anteil', ['cost_share' => ''])->assertRedirect();   // leer = Angabe löschen
        $this->assertNull(CommodityWatch::where('user_id', $u->id)->first()->cost_share);
        $this->post('/app/rohstoffe/kupfer/anteil', ['cost_share' => '500'])->assertSessionHasErrors();
        $this->post('/app/rohstoffe/gibtsnicht/merkliste')->assertNotFound();
        $this->post('/app/rohstoffe/kupfer/merkliste')->assertRedirect();
        $this->assertSame(0, CommodityWatch::where('user_id', $u->id)->count());
    }

    public function test_explanation_page_lists_the_thresholds_live_and_other_users_cannot_use_the_actions(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['commodity']]));
        $this->get('/app/rohstoffe/erklaerung')->assertOk()->assertSee('Methodik 1.0.0')->assertSee('Unklar statt Entwarnung')->assertSee('üblichen Schwankung')->assertSee('ab 1,5 = 2 Pkt.');

        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        $this->post('/app/rohstoffe/kupfer/merkliste')->assertRedirect(route('app.home'));
        $this->post('/app/rohstoffe/kupfer/anteil', ['cost_share' => '5'])->assertRedirect(route('app.home'));
    }
}
