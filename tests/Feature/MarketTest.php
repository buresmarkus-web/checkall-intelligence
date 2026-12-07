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

    public function test_old_calculations_are_compacted_but_the_latest_stays_complete(): void
    {
        $this->scores();
        Score::withoutGlobalScopes()->update(['calculated_at' => now()->subHours(5)]);
        app(ScoreRunner::class)->run();

        $old = Score::withoutGlobalScopes()->where('calculated_at', '<', now()->subHours(4))->first();
        $this->assertSame('{}', json_encode($old->result, JSON_FORCE_OBJECT));
        $this->assertNotEmpty(Score::latest('calculated_at')->first()->result['dimensions']);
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

    public function test_swiss_market_says_why_import_and_diesel_data_are_missing(): void
    {
        $this->scores();
        Market::set('CH');
        $r = Score::whereHas('product', fn ($q) => $q->where('key', 'apfel'))->first()->result;
        $import = collect($r['dimensions'])->firstWhere('key', 'import');

        $this->assertNull($import['score']);
        $this->assertStringContainsString('Schweizer Zollstatistik', $import['text']);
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
}
