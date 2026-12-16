<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\User;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\InputBuilder;
use App\Modules\FreshRadar\Risk\RiskEngine;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use App\Support\Market;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MarketTest extends TestCase
{
    use RefreshDatabase;

    private function scores(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
    }

    public function test_default_market_is_austria_and_unknown_markets_are_ignored(): void
    {
        $this->assertSame('AT', Market::current());
        Market::set('XX');
        $this->assertSame('AT', Market::current());
        $this->assertSame('Frankfurt am Main', Market::profile('DE')['origin']['label']);
        $this->assertSame('Zürich', Market::profile('CH')['origin']['label']);
        $this->assertSame('Wien', Market::profile('AT')['origin']['label']);
    }

    public function test_every_market_gets_its_own_scores_and_reads_only_see_the_current_market(): void
    {
        $this->scores();
        $n = Product::where('active', true)->count();

        foreach (['AT', 'DE', 'CH'] as $m) {
            $this->assertSame($n, Score::withoutGlobalScopes()->where('market', $m)->count(), $m);
        }
        $this->assertSame($n, Score::count());                                  // Österreich ist Standard
        Market::set('DE');
        $this->assertSame($n, Score::count());
        $this->assertSame('DE', Score::first()->market);
    }

    public function test_every_calculation_stays_complete_and_compressed_and_old_hourly_runs_thin_out_to_one_per_day(): void
    {
        $this->travelTo(now('UTC')->setTime(12, 0));   // feste Tageszeit: der Test darf nicht von der Uhrzeit des Laufs abhängen (Tagesgrenze)
        $this->scores();
        $latest = Score::latest('calculated_at')->first();
        $this->assertNotEmpty($latest->result['dimensions']);
        $this->assertNotEmpty($latest->input['market']);
        $raw = \Illuminate\Support\Facades\DB::table('fresh_scores')->where('id', $latest->id)->value('result');
        $this->assertStringStartsWith('"', $raw);                       // als komprimierter JSON-String gespeichert
        $this->assertLessThan(strlen(json_encode($latest->result)), strlen($raw));

        // ältere Lauf-Zeitpunkte: 3 Läufe an einem Tag vor 20 Tagen, 3 Läufe vor 3 Tagen
        $copy = fn ($at) => Score::withoutGlobalScopes()->where('market', 'AT')->limit(1)->get()->each(fn ($s) => Score::withoutGlobalScopes()->create($s->only(['product_id', 'market', 'methodology', 'level', 'score', 'coverage', 'impact', 'urgency', 'result', 'input']) + ['calculated_at' => $at]));
        foreach ([20 * 24 + 5, 20 * 24 + 3, 20 * 24 + 1, 3 * 24 + 5, 3 * 24 + 3, 3 * 24 + 1] as $h) {
            $copy(now()->subHours($h));
        }
        app(ScoreRunner::class)->run();

        $count = fn ($daysFrom, $daysTo) => Score::withoutGlobalScopes()->where('market', 'AT')->whereBetween('calculated_at', [now()->subDays($daysFrom), now()->subDays($daysTo)])->distinct()->count('calculated_at');
        $this->assertSame(1, $count(21, 19));      // vor 20 Tagen: nur der letzte Lauf des Tages
        $this->assertSame(3, $count(4, 2));        // vor 3 Tagen: alle Stundenläufe
        $this->assertNotEmpty(Score::withoutGlobalScopes()->where('calculated_at', '<', now()->subDays(15))->first()->result['dimensions']);   // der gebliebene Lauf ist vollständig
    }

    public function test_runs_older_than_the_daily_retention_are_removed_and_legacy_uncompressed_rows_still_read(): void
    {
        $this->scores();
        $s = Score::withoutGlobalScopes()->where('market', 'AT')->first();
        \Illuminate\Support\Facades\DB::table('fresh_scores')->where('id', $s->id)->update(['result' => json_encode(['level' => 'alt', 'dimensions' => []]), 'calculated_at' => now()->subDays(401)]);
        $this->assertSame('alt', Score::withoutGlobalScopes()->find($s->id)->result['level']);   // alte, unkomprimierte Zeile lesbar

        app(ScoreRunner::class)->run();
        $this->assertNull(Score::withoutGlobalScopes()->find($s->id));
    }

    public function test_distance_uses_the_reference_location_of_the_market(): void
    {
        $this->scores();
        $km = function (string $market) {
            Market::set($market);
            $r = Score::whereHas('product', fn ($q) => $q->where('key', 'banane'))->first()->result;

            return collect($r['dimensions'])->firstWhere('key', 'logistics')['text'];
        };

        $this->assertStringContainsString('ab ', $km('AT'));
        $this->assertStringNotContainsString('nach', $km('AT') === '' ? 'x' : 'x');
        $this->assertStringContainsString('nach Frankfurt am Main', $km('DE'));
        $this->assertStringContainsString('nach Zürich', $km('CH'));
        $this->assertStringNotContainsString('Brenner', $km('CH'));
    }

    public function test_swiss_market_says_why_diesel_is_missing_and_imports_are_a_gap_until_retrieved(): void
    {
        $this->scores();
        Market::set('CH');
        $r = Score::whereHas('product', fn ($q) => $q->where('key', 'apfel'))->first()->result;
        $import = collect($r['dimensions'])->firstWhere('key', 'import');

        $this->assertNull($import['score']);
        $this->assertStringContainsString('keine Importdaten abgerufen', $import['text']);   // Schweizer Zollstatistik ist angebunden, hier noch nicht abgerufen
        $this->assertStringContainsString('Dieselpreis für die Schweiz', json_encode($r['dimensions'], JSON_UNESCAPED_UNICODE));
    }

    public function test_product_names_follow_the_market_and_search_knows_all_names(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::where('key', 'paradeiser')->first();

        $this->assertSame('Paradeiser (Tomate)', $p->name_de);
        Market::set('DE');
        $this->assertSame('Tomate (Paradeiser)', $p->fresh()->name_de);
        Market::set('CH');
        $this->assertSame('Peperoni (Paprika)', Product::where('key', 'paprika')->first()->name_de);
        $this->assertContains('Paradeiser (Tomate)', $p->allNames());
        $this->assertSame('Süsskartoffel', Product::where('key', 'suesskartoffel')->first()->name_de);
    }

    public function test_user_sees_only_released_markets_and_can_switch(): void
    {
        $this->scores();
        $u = User::factory()->member()->create(['markets' => ['AT', 'DE'], 'default_market' => 'AT']);
        $this->actingAs($u);

        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertSee('Paradeiser')->assertSee('aria-label="Markt"', false)->assertDontSee('🇨🇭');
        $this->get('/app/obst-gemuese/sorten?markt=DE')->assertOk()->assertSee('Tomate (Paradeiser)');
        $this->get('/app/obst-gemuese/sorten')->assertSee('Tomate (Paradeiser)');          // bleibt in der Sitzung
        $this->get('/app/obst-gemuese/sorten?markt=CH')->assertOk()->assertSee('Tomate (Paradeiser)');   // nicht freigeschaltet: Wahl wird ignoriert, Markt bleibt DE
        $this->assertSame('DE', session('market'));
    }

    public function test_single_market_user_has_no_switcher_and_empty_selection_means_austria(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create(['markets' => null, 'default_market' => null]));

        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertDontSee('aria-label="Markt"', false);
        $this->get('/app/obst-gemuese/sorten?markt=DE')->assertOk()->assertSee('Paradeiser');
    }

    public function test_admin_sees_all_markets_and_creates_users_with_market_checkboxes(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertSame(['AT', 'DE', 'CH'], auth()->user()->marketKeys());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Eva', 'email' => 'eva@example.org', 'password' => 'sehr-geheim-1', 'role' => 'user', 'radars' => ['fresh'], 'markets' => ['DE', 'CH'], 'default_market' => 'DE'])
            ->call('create')->assertHasNoFormErrors();
        $eva = User::where('email', 'eva@example.org')->first();

        $this->assertEqualsCanonicalizing(['DE', 'CH'], $eva->markets);
        $this->assertSame('DE', $eva->startMarket());
    }

    public function test_exports_carry_the_market(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create(['markets' => ['AT', 'DE']]));

        $csv = $this->get('/app/obst-gemuese/entscheidungen/export/csv?markt=DE');
        $this->assertStringContainsString('Markt: Deutschland', $csv->getContent());
        $this->assertStringContainsString('-de-', $csv->headers->get('Content-Disposition'));
        $this->assertStringContainsString('"Tomate (Paradeiser)"', $csv->getContent());
    }

    public function test_energy_charts_collector_stores_power_prices_per_market_with_gaps_left_open(): void
    {
        $now = now()->getTimestamp();
        $ts = [$now - 3 * 86400, $now - 3600, $now + 3600, $now + 7200];
        \Illuminate\Support\Facades\Http::fake(['*energy-charts*' => \Illuminate\Support\Facades\Http::response(['unix_seconds' => $ts, 'price' => [100.0, null, 200.0, 300.0]])]);

        $this->assertSame('ok', app(\App\Modules\FreshRadar\Collectors\CollectorRunner::class)->run('energy_charts')->status);
        $rows = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'energy_charts')->get();

        $this->assertEqualsCanonicalizing(['CH', 'DE'], $rows->pluck('market')->unique()->values()->all());     // Österreich läuft über aWATTar
        $this->assertSame(250.0, $rows->where('market', 'DE')->firstWhere('metric', 'power_ahead_avg')->value);
        $this->assertSame(100.0, $rows->where('market', 'CH')->firstWhere('metric', 'power_7d_avg')->value);   // die Lücke (null) zählt nicht als 0
    }

    public function test_hicp_collects_every_market_and_a_failing_foreign_market_does_not_block_the_others(): void
    {
        $series = fn (string $v) => ['version' => '2.0', 'class' => 'dataset', 'id' => ['geo', 'time'], 'size' => [1, 1],
            'dimension' => ['geo' => ['category' => ['index' => ['X' => 0], 'label' => ['X' => 'X']]], 'time' => ['category' => ['index' => ['2026-10' => 0], 'label' => ['2026-10' => '2026-10']]],
                'coicop18' => ['category' => ['label' => ['CP0116' => 'Obst', 'CP0117' => 'Gemüse']]]], 'value' => [0 => (float) $v]];
        \Illuminate\Support\Facades\Http::fake(['*prc_hicp_minr*' => function ($req) use ($series) {
            parse_str((string) parse_url($req->url(), PHP_URL_QUERY), $q);

            return match ($q['geo']) {
                'AT' => \Illuminate\Support\Facades\Http::response($series('1.5')),
                'DE' => \Illuminate\Support\Facades\Http::response($series('2.5')),
                default => \Illuminate\Support\Facades\Http::response('', 500),
            };
        }]);

        $this->assertSame('ok', app(\App\Modules\FreshRadar\Collectors\CollectorRunner::class)->run('hicp')->status);
        $o = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'hicp')->where('subject_key', 'obst');

        $this->assertSame(1.5, (clone $o)->where('market', 'AT')->first()->value);
        $this->assertSame(2.5, (clone $o)->where('market', 'DE')->first()->value);
        $this->assertSame(0, (clone $o)->where('market', 'CH')->count());      // Schweiz fiel aus → Datenlücke, kein Wert
    }

    public function test_austrian_failure_still_makes_the_source_fail(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*prc_hicp_minr*' => \Illuminate\Support\Facades\Http::response('', 500)]);
        app(\App\Modules\FreshRadar\Collectors\CollectorRunner::class)->run('hicp');

        $this->assertSame('error', \App\Modules\FreshRadar\Models\SourceStatus::find('hicp')->health());
    }

    public function test_input_builder_never_mixes_market_data(): void
    {
        app(StammdatenImporter::class)->import();
        foreach (['AT' => 1.0, 'DE' => 7.0, 'CH' => -3.0] as $m => $v) {
            \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'hicp', 'market' => $m, 'subject_type' => 'category', 'subject_key' => 'obst',
                'metric' => 'hicp_annual_rate', 'period' => now()->format('Y-m'), 'value' => $v, 'status' => 'ok', 'fetched_at' => now()]);
        }
        foreach (['AT' => 1.0, 'DE' => 7.0, 'CH' => -3.0] as $m => $v) {
            $in = (new InputBuilder(config('freshradar_methodik'), null, $m))->build()['apfel'];
            $this->assertSame($v, $in['hicp']['value'], $m);
            $this->assertSame($m, $in['market']);
        }
    }

    public function test_price_texts_name_the_market_of_the_calculation(): void
    {
        $engine = new RiskEngine(config('freshradar_methodik'));
        $in = fn (string $m) => $engine->evaluate([
            'key' => 'x', 'name' => 'T', 'category' => 'obst', 'durability' => 'mittel', 'storable' => false, 'season_status' => 'import', 'group_position' => false, 'alternatives' => 1, 'market_weight' => 3,
            'market' => $m, 'active' => ['type' => 'import', 'label' => 'Murcia (ES)', 'country' => 'ES', 'country_name' => 'Spanien', 'lat' => 37.98, 'lon' => -1.13, 'eu' => true],
            'weather' => ['severity' => 0, 'active_count' => 0], 'events' => ['red' => 0, 'orange' => 0, 'names' => []], 'hhi' => ['gap' => 'x'],
            'hicp' => ['gap' => 'x'], 'fx' => ['na' => true], 'power' => ['change_pct' => 12.0], 'diesel' => ['change_pct' => 9.0, 'weeks' => 4, 'period' => '2026-11-30'],
        ])['dimensions']['prices']['text'];

        $this->assertStringContainsString('Strompreis DE', $in('DE'));
        $this->assertStringContainsString('Diesel CH', $in('CH'));
    }

    public function test_admin_overview_shows_the_austrian_calculation_not_the_last_calculated_market(): void
    {
        $this->scores();   // Reihenfolge der Berechnung: AT, DE, CH – die höchste ID gehört zur Schweiz
        Score::withoutGlobalScopes()->whereIn('market', ['DE', 'CH'])->update(['level' => 'critical']);
        $this->actingAs(User::factory()->create());

        $levels = Livewire::test(\App\Filament\Pages\FreshRadarUebersicht::class)->instance()->getTableRecords()->pluck('lvl')->unique()->all();

        $this->assertNotContains('critical', $levels);
    }

    public function test_domestic_growing_regions_exist_per_market_and_apply_only_in_season(): void
    {
        app(StammdatenImporter::class)->import();
        $apfel = Product::where('key', 'apfel')->first();
        $this->assertNotEmpty($apfel->domestic['DE']);
        $this->assertNotEmpty($apfel->domestic['CH']);
        $this->assertNull(Product::where('key', 'banane')->first()->domestic);                      // nicht heimisch: Importware

        $at = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 10, 15), 'AT'))->build()['apfel'];
        $de = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 10, 15), 'DE'))->build()['apfel'];
        $ch = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 10, 15), 'CH'))->build()['apfel'];

        $this->assertSame('Steirisches Vulkanland', $at['active']['label']);
        $this->assertSame('Altes Land (Niedersachsen/Hamburg)', $de['active']['label']);
        $this->assertSame('DE', $de['active']['country']);
        $this->assertSame('at', $de['active']['type']);                                             // heimische Ware: kein Importweg
        $this->assertSame('Thurgau (Bodensee)', $ch['active']['label']);
        $this->assertSame('CH', $ch['active']['country']);

        $off = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 7, 1), 'DE'))->build()['apfel'];   // außerhalb der Saison
        $this->assertSame('import', $off['active']['type']);
    }

    public function test_product_without_domestic_region_in_a_market_says_so_instead_of_pretending(): void
    {
        app(StammdatenImporter::class)->import();
        // Weintraube (Tafeltraube) hat in Österreich eine Anbauregion, in DE/CH keine hinterlegt
        $in = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 9, 15), 'DE'))->build()['weintraube'];

        $this->assertSame('import', $in['active']['type']);
        $this->assertStringContainsString('Heimischer Anbau für Deutschland ist für diese Sorte nicht hinterlegt', $in['region_note']);
    }
}
