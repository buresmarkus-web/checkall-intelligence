<?php

namespace Tests\Feature\FreshRadar;

use App\Filament\Pages\KiEinschaetzung;
use App\Models\User;
use App\Modules\EnergyRadar\Services\EnergyFactsBuilder;
use App\Modules\FreshRadar\Ai\AiGateway;
use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\Credentials;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EnergyAiTest extends TestCase
{
    use RefreshDatabase;

    private array $sent = [];

    private function mockApi(array $responses): MockHandler
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->sent));
        $this->app->bind(AiGateway::class, fn () => new AiGateway(new Guzzle(['handler' => $stack])));

        return $mock;
    }

    private function message(array $content, int $in = 1000, int $out = 200): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_'.uniqid(), 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-sonnet-5-5', 'content' => $content,
            'stop_reason' => 'end_turn', 'stop_sequence' => null,
            'usage' => ['input_tokens' => $in, 'output_tokens' => $out, 'server_tool_use' => ['web_search_requests' => 0]],
        ]));
    }

    private function toolUse(string $name, array $input): array
    {
        return ['type' => 'tool_use', 'id' => 'toolu_'.uniqid(), 'name' => $name, 'input' => $input];
    }

    private function data(): void
    {
        Credentials::set('anthropic', 'sk-ant-test-geheim-7777');
        Observation::create(['source_key' => 'energy_power', 'market' => 'AT', 'subject_type' => 'market', 'subject_key' => 'AT', 'metric' => 'power_price',
            'period' => now('Europe/Vienna')->toDateString(), 'value' => 120.0, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['points' => [], 'yesterday_avg' => 100.0, 'week_avg' => 110.0, 'year_ago_week_avg' => 90.0, 'min' => 80.0, 'max' => 200.0, 'daily' => []]]);
    }

    public function test_facts_name_the_carriers_the_numbers_and_the_gaps_without_source_names(): void
    {
        $this->data();
        $d = app(EnergyFactsBuilder::class)->forGroup('energie_at');
        $text = collect($d['facts'])->pluck('text')->implode("\n");

        $this->assertSame(['strom', 'gas', 'oel'], array_keys($d['products']));
        $this->assertStringContainsString('Tagesschnitt heute 120 €/MWh', $text);
        $this->assertStringContainsString('Gasspeicher-Füllstand: Datenlücke', $text);
        $this->assertStringContainsString('Erdgas – Versorgung & Netz: Datenlücke', $text);
        foreach (['Energy-Charts', 'FRED', 'EIA', 'IMF', 'PortWatch', 'Oil Bulletin'] as $source) {
            $this->assertStringNotContainsString($source, $text);
        }
    }

    public function test_energy_achtung_keeps_only_verbatim_quoted_claims_and_costs_count_for_energy_only(): void
    {
        $this->data();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => [
            ['product' => 'strom', 'title' => 'Belegt', 'text' => 'Prüfen.', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
            ['product' => 'strom', 'title' => 'Erfunden', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Blackout am Freitag']]],
            ['product' => 'wasserstoff', 'title' => 'Unbekannter Träger', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
        ]])], 5000, 800)]);

        $r = app(AiRunner::class)->run('energie_at', 'achtung', force: true);

        $this->assertSame('ok', $r['status']);
        $this->assertCount(1, $r['run']->items);
        $this->assertCount(2, $r['run']->dropped);
        $this->assertGreaterThan(0, app(AiRunner::class)->spentToday('energy'));
        $this->assertSame(0.0, app(AiRunner::class)->spentToday('fresh'));
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertStringContainsString('Energiebeschaffung', $body['system']);          // Energie-Prompt, nicht der Obst-&-Gemüse-Prompt
        $this->assertStringNotContainsString('Obst- und Gemüsehandel', $body['system']);
    }

    public function test_switched_off_means_no_request_no_cost_and_no_ai_for_customers(): void
    {
        $this->data();
        AiSwitch::set('energy', false);
        $mock = $this->mockApi([]);

        $r = app(AiRunner::class)->run('energie_at', 'achtung', force: true);

        $this->assertSame('skipped', $r['status']);
        $this->assertStringContainsString('ausgeschaltet', $r['message']);
        $this->assertSame(0, AiRun::count());
        $this->assertSame(0, $mock->count());

        $this->actingAs(User::factory()->member()->create(['radars' => ['energy', 'fresh']]));
        $this->get('/app/energie/ki')->assertOk()->assertSee('derzeit nicht aktiv');
        AiRun::create(['group' => 'beeren', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'items' => [['title' => 'Sichtbar?', 'text' => 'x', 'priority' => 'hoch']]]);
        $this->get('/app/obst-gemuese/ki')->assertOk()->assertSee('Sichtbar?');   // Obst & Gemüse bleibt an
        AiSwitch::set('fresh', false);
        $this->get('/app/obst-gemuese/ki')->assertOk()->assertDontSee('Sichtbar?')->assertSee('derzeit nicht aktiv');
    }

    public function test_each_area_has_its_own_budget_and_the_total_is_capped(): void
    {
        $this->data();
        // Energie hat schon 2 € verbraucht: Energie pausiert, Obst & Gemüse nicht.
        AiRun::create(['group' => 'energie_at', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 2.0]);
        $r = app(AiRunner::class)->run('energie_at', 'ausblick', force: true);
        $this->assertSame('budget', $r['status']);
        $this->assertStringContainsString('Energie', $r['message']);

        $this->artisan('freshradar:import-stammdaten');
        app(\App\Modules\FreshRadar\Risk\ScoreRunner::class)->run();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => []])])]);
        $this->assertSame('ok', app(AiRunner::class)->run('beeren', 'achtung', force: true)['status']);   // fresh läuft weiter

        // Gesamtgrenze 4 €: Obst & Gemüse hat jetzt ebenfalls 2 € verbraucht und ist damit pausiert, obwohl Energie ebenfalls pausiert.
        AiRun::create(['group' => 'beeren', 'function' => 'ausblick', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 2.0]);
        $this->assertSame('budget', app(AiRunner::class)->run('beeren', 'nachrichten', force: true)['status']);   // Fresh-Budget 2 € erreicht
    }

    public function test_markets_without_customers_are_skipped_but_austria_always_runs(): void
    {
        $this->data();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => []])])]);

        $de = app(AiRunner::class)->run('energie_de', 'achtung');
        $this->assertSame('skipped', $de['status']);
        $this->assertStringContainsString('Kein Kunde nutzt diesen Markt', $de['message']);
        $this->assertSame(0, AiRun::count());

        User::factory()->member()->create(['radars' => ['energy'], 'markets' => ['DE'], 'default_market' => 'DE']);
        Observation::create(['source_key' => 'energy_power', 'market' => 'DE', 'subject_type' => 'market', 'subject_key' => 'DE', 'metric' => 'power_price',
            'period' => now('Europe/Vienna')->toDateString(), 'value' => 100.0, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['points' => [], 'yesterday_avg' => 100.0, 'week_avg' => 100.0, 'year_ago_week_avg' => null, 'min' => 90.0, 'max' => 120.0, 'daily' => []]]);
        $this->assertSame('ok', app(AiRunner::class)->run('energie_de', 'achtung')['status']);
    }

    public function test_admin_can_switch_an_area_on_and_off(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertTrue(AiSwitch::enabled('energy'));   // aktuell aufgedreht
        Livewire::test(KiEinschaetzung::class)->call('toggle', 'energy');
        $this->assertFalse(AiSwitch::enabled('energy'));
        $this->assertTrue(AiSwitch::enabled('fresh'));
        Livewire::test(KiEinschaetzung::class)->call('toggle', 'energy');
        $this->assertTrue(AiSwitch::enabled('energy'));
        Livewire::test(KiEinschaetzung::class)->assertSee('KI je Bereich ein- und ausschalten')->assertSee('Energie – Österreich');
    }

    public function test_customer_energy_ki_page_shows_verified_items_for_the_market(): void
    {
        AiRun::create(['group' => 'energie_at', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(),
            'items' => [['product' => 'strom', 'title' => 'Strom heute günstig', 'text' => 'Einkauf prüfen.', 'priority' => 'mittel', 'evidence' => [['fact_id' => 'F2', 'quote' => 'Tagesschnitt']]]]]);
        $this->actingAs(User::factory()->member()->create(['radars' => ['energy']]));

        $this->get('/app/energie/ki')->assertOk()->assertSee('Strom heute günstig')->assertSee('Energieträger: Strom')->assertSee('Beleg anzeigen');

        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        $this->get('/app/energie/ki')->assertRedirect(route('app.home'));
    }
}
