<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EnergyRadarTest extends TestCase
{
    use RefreshDatabase;

    private function fakeApis(bool $fredBrentOnly = false): void
    {
        $start = now('Europe/Vienna')->startOfDay()->subDays(8)->getTimestamp();
        $ts = [];
        for ($i = 0; $i < 11 * 24; $i++) {
            $ts[] = $start + $i * 3600;
        }
        $price = array_map(fn ($i) => 100 + ($i % 24) * 2.0, array_keys($ts));
        $n = count($ts);
        $type = fn ($name, $v) => ['name' => $name, 'data' => array_fill(0, $n, $v)];
        $csv = fn ($id, $rows) => "observation_date,$id\n".implode("\n", array_map(fn ($r) => "$r[0],$r[1]", $rows))."\n";
        Http::fake(function ($request) use ($ts, $price, $type, $csv, $fredBrentOnly) {
            $url = $request->url();
            if (str_contains($url, '/price')) {
                return Http::response(['unix_seconds' => $ts, 'price' => $price]);
            }
            if (str_contains($url, '/public_power')) {
                return Http::response(['unix_seconds' => $ts, 'production_types' => [
                    $type('Hydro Run-of-River', 600.0), $type('Hydro water reservoir', 200.0), $type('Wind onshore', 400.0), $type('Solar', 1000.0),
                    $type('Fossil gas', 900.0), $type('Biomass', 300.0), $type('Load', 7000.0), $type('Residual load', 5000.0),
                    $type('Renewable share of load', 61.5), $type('Cross border electricity trading', 1100.0),
                ]]);
            }
            if (str_contains($url, 'fredgraph')) {
                if (str_contains($url, 'DCOILBRENTEU')) {
                    $d = now()->subDays(3);
                    $rows = [];
                    for ($i = 12; $i >= 0; $i--) {
                        $rows[] = [$d->copy()->subDays($i)->toDateString(), 90 + $i];
                    }

                    return Http::response($csv('DCOILBRENTEU', $rows));
                }
                if ($fredBrentOnly) {
                    return Http::response('<html>Rate limit</html>');
                }
                $id = str_contains($url, 'PNGAS') ? 'PNGASEUUSDM' : (str_contains($url, 'PCOAL') ? 'PCOALAUUSDM' : 'PURANUSDM');

                return Http::response($csv($id, [[now()->subMonths(3)->startOfMonth()->toDateString(), 20.0], [now()->subMonths(2)->startOfMonth()->toDateString(), 22.0], [now()->subMonth()->startOfMonth()->toDateString(), 24.0]]));
            }

            return Http::response('', 404);
        });
    }

    public function test_power_collector_stores_price_and_mix_for_every_market_never_zero(): void
    {
        $this->fakeApis();
        $this->assertSame('ok', app(CollectorRunner::class)->run('energy_power')->status);

        foreach (['AT', 'DE', 'CH'] as $m) {
            $p = Observation::where(['source_key' => 'energy_power', 'market' => $m, 'metric' => 'power_price'])->first();
            $this->assertNotNull($p, $m);
            $this->assertGreaterThan(0, $p->value);
            $this->assertNotEmpty($p->payload['points']);
            $mix = Observation::where(['source_key' => 'energy_power', 'market' => $m, 'metric' => 'power_mix'])->first();
            $this->assertSame(61.5, $mix->value);
            $this->assertEqualsWithDelta(800.0, $mix->payload['groups_mw']['hydro'], 0.01);   // Wasserkraft = Laufwasser 600 + Speicher 200
            $this->assertArrayNotHasKey('nuclear', $mix->payload['groups_mw']);   // nicht gemeldet ≠ 0
        }
    }

    public function test_power_collector_fails_visibly_when_the_source_breaks(): void
    {
        Http::fake(['*' => Http::response('<html>kaputt</html>', 200)]);
        app(CollectorRunner::class)->run('energy_power');

        $this->assertSame('error', SourceStatus::find('energy_power')->health());
        $this->assertSame(0, Observation::where('source_key', 'energy_power')->count());
    }

    public function test_fred_collector_marks_failed_series_as_gap_not_zero(): void
    {
        $this->fakeApis(fredBrentOnly: true);
        $this->assertSame('ok', app(CollectorRunner::class)->run('fred_energy')->status);

        $this->assertSame('ok', Observation::where(['source_key' => 'fred_energy', 'subject_key' => 'brent'])->first()->status);
        $gap = Observation::where(['source_key' => 'fred_energy', 'subject_key' => 'coal'])->first();
        $this->assertSame('gap', $gap->status);
        $this->assertNull($gap->value);
        $this->assertSame(0, Observation::where('value', 0)->count());
    }

    public function test_pages_show_numbers_with_stand_for_a_user_with_the_radar(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        app(CollectorRunner::class)->run('fred_energy');
        $this->actingAs(User::factory()->member()->create(['radars' => ['energy'], 'markets' => ['AT', 'DE']]));

        $this->get('/app')->assertRedirect(route('energy.today'));
        $this->get('/app/energie')->assertOk()->assertSee('Heute')->assertSee('Lage je Energieträger')->assertSee('Methodik 1.0.0')->assertSee('Rohöl Brent')->assertSee('DACH im Vergleich')
            ->assertSee('Gasspeicher EU')->assertSee('Datenlücke')->assertDontSee('Energy-Charts, Fraunhofer ISE; Bundesnetzagentur | SMARD.de (CC BY 4.0).</footer>');
        $this->get('/app/energie/energietraeger')->assertOk()->assertSee('Wasserkraft')->assertSee('CO₂');
        $this->get('/app/energie/erklaerung')->assertOk()->assertSee('Unklar statt Entwarnung');
    }

    public function test_customers_do_not_see_source_names_in_the_table_but_admins_do(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        app(CollectorRunner::class)->run('fred_energy');

        $this->actingAs(User::factory()->member()->create(['radars' => ['energy']]));
        $this->get('/app/energie')->assertOk()->assertDontSee('FRED / EIA')->assertDontSee('EU Oil Bulletin');

        $this->actingAs(User::factory()->create());
        $this->get('/app/energie')->assertOk()->assertSee('FRED / EIA');
    }

    public function test_monthly_series_are_labelled_monthly_and_compared_with_the_previous_month(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('fred_energy');
        $gas = app(\App\Modules\EnergyRadar\Services\EnergyBoard::class)->commodity('gas_eu');

        $this->assertSame('monatlich', $gas['cadence']);
        $this->assertSame('Vormonat', $gas['prev_label']);
        $this->assertEqualsWithDelta(9.1, $gas['prev'], 0.1);   // 22 → 24
        $this->assertNull($gas['year']);                         // kein Vorjahreswert vorhanden = keine Behauptung
    }

    public function test_without_data_everything_is_a_gap_and_no_number_is_invented(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['energy']]));
        $r = $this->get('/app/energie')->assertOk();
        $r->assertSee('Datenlücke');
        $r->assertDontSee('0 €/MWh');
    }

    public function test_switzerland_has_no_diesel_series_and_says_so(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        $this->actingAs(User::factory()->member()->create(['radars' => ['energy'], 'markets' => ['CH'], 'default_market' => 'CH']));
        $this->get('/app/energie')->assertOk()->assertSee('keine offene Preisreihe');
    }

    public function test_user_without_the_energy_radar_is_turned_away_and_fresh_does_not_count_energy_sources(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        foreach (['/app/energie', '/app/energie/energietraeger', '/app/energie/erklaerung'] as $u) {
            $this->get($u)->assertRedirect(route('app.home'));
        }
        $keys = array_column(app(\App\Modules\FreshRadar\Services\DataBasis::class)->summary()['sources'], 'key');
        $this->assertNotContains('energy_power', $keys);
        $this->assertNotContains('fred_energy', $keys);
    }

    public function test_user_with_both_radars_gets_the_chooser_with_a_working_energy_tile(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh', 'energy']]));
        $this->get('/app')->assertOk()->assertSee('Energie')->assertSee(route('energy.today'), false);
    }

    public function test_scores_are_stored_per_market_with_their_inputs_and_compared_with_yesterday(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        app(CollectorRunner::class)->run('fred_energy');
        $runner = app(\App\Modules\EnergyRadar\Services\EnergyScoreRunner::class);

        $this->assertSame(9, $runner->run());   // 3 Märkte × 3 Energieträger
        $row = \App\Modules\EnergyRadar\Models\EnergyScore::where(['market' => 'AT', 'carrier' => 'strom'])->first();
        $this->assertSame('1.0.0', $row->methodology);
        $this->assertArrayHasKey('week_pct', $row->input);
        $this->assertArrayNotHasKey('input', $row->result);
        $this->assertNotEmpty($row->result['dimensions']);

        // Vergleichsstand: gestern war Strom AT „Kritisch“, jetzt nicht → „Besser“.
        \App\Modules\EnergyRadar\Models\EnergyScore::query()->update(['calculated_at' => now()->subHours(26)]);
        \App\Modules\EnergyRadar\Models\EnergyScore::where(['market' => 'AT', 'carrier' => 'strom'])->update(['level' => 'critical', 'urgency' => 'now']);
        $runner->run();
        $t = app(\App\Modules\EnergyRadar\Services\EnergyTrend::class)->changes('AT', ['strom' => 'Strom', 'gas' => 'Erdgas', 'oel' => 'Öl & Treibstoffe']);
        $this->assertNotNull($t['ref']);
        $this->assertSame('better', collect($t['changes'])->firstWhere('carrier', 'strom')['kind']);

        $this->actingAs(User::factory()->member()->create(['radars' => ['energy']]));
        $this->get('/app/energie')->assertOk()->assertSee('Was ist neu seit gestern')->assertSee('Besser');
    }

    public function test_trend_without_reference_says_so_and_invents_no_change(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        app(\App\Modules\EnergyRadar\Services\EnergyScoreRunner::class)->run();
        $this->actingAs(User::factory()->member()->create(['radars' => ['energy']]));
        $this->get('/app/energie')->assertOk()->assertSee('Noch kein Vergleichsstand');
    }

    public function test_old_runs_are_thinned_to_one_per_day(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        $runner = app(\App\Modules\EnergyRadar\Services\EnergyScoreRunner::class);
        $runner->run();
        $first = \App\Modules\EnergyRadar\Models\EnergyScore::first();
        foreach ([20, 20] as $i => $days) {   // zwei Läufe am selben alten Tag
            \App\Modules\EnergyRadar\Models\EnergyScore::create(['market' => 'AT', 'carrier' => 'strom', 'calculated_at' => now()->subDays($days)->setTime(8 + $i, 0), 'methodology' => '1.0.0', 'level' => 'stable', 'urgency' => 'normal', 'result' => [], 'input' => []]);
        }
        $runner->run();

        $this->assertSame(1, \App\Modules\EnergyRadar\Models\EnergyScore::where('calculated_at', '<', now()->subDays(15))->count());
    }

    public function test_export_csv_and_pdf_carry_logo_honesty_method_and_no_source_names(): void
    {
        $this->fakeApis();
        app(CollectorRunner::class)->run('energy_power');
        app(CollectorRunner::class)->run('fred_energy');
        app(\App\Modules\EnergyRadar\Services\EnergyScoreRunner::class)->run();
        $this->actingAs(User::factory()->member()->create(['radars' => ['energy']]));

        $csv = $this->get('/app/energie/export/csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->getContent();
        $this->assertStringContainsString('✓ CHECKALL Intelligence', $csv);
        $this->assertStringContainsString('Es werden keine Zahlen erfunden', $csv);
        $this->assertStringContainsString('Methodik: Lage:', $csv);
        $this->assertStringContainsString('Datenlücke', $csv);      // CO₂ und Dimensionen ohne Daten
        $this->assertStringContainsString('Strom Day-Ahead AT', $csv);
        // Eine Dimension mit 0 Punkten ist keine Datenlücke (Strom: Preis hat Daten, Erzeugungspotenzial nicht).
        $strom = collect(explode("\r\n", $csv))->first(fn ($l) => str_starts_with($l, '"Strom";'));
        $this->assertStringNotContainsString('Preis & Volatilität – ', $strom);
        $this->assertStringContainsString('Erzeugungspotenzial (Wetter) – ', $strom);
        $this->assertStringContainsString('CC BY 4.0', $csv);   // Namensnennung der Strommarktdaten (Lizenz)
        foreach (['FRED', 'EIA', 'IMF', 'Oil Bulletin', 'aWATTar'] as $src) {
            $this->assertStringNotContainsString($src, $csv);
        }

        $pdf = $this->get('/app/energie/export/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_export_needs_the_radar(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        $this->get('/app/energie/export/csv')->assertRedirect(route('app.home'));
        $this->get('/app/energie/export/pdf')->assertRedirect(route('app.home'));
    }
}
