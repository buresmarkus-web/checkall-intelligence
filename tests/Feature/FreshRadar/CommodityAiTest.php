<?php

namespace Tests\Feature\FreshRadar;

use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use App\Modules\CommodityRadar\Services\CommodityFactsBuilder;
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
use Tests\TestCase;

class CommodityAiTest extends TestCase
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
        Credentials::set('anthropic', 'sk-ant-test-geheim-8888');
        $months = array_map(fn ($i) => now()->startOfMonth()->subMonths(59 - $i)->format('Y-m'), range(0, 59));
        $usd = [];
        foreach ($months as $i => $ym) {
            $usd[] = [$ym, 1000 * (1 + 0.01 * ($i % 2 ? 1 : -1))];
        }
        Observation::create(['source_key' => 'wb_pinksheet', 'market' => 'EU', 'subject_type' => 'commodity', 'subject_key' => 'kupfer', 'metric' => 'price_usd',
            'period' => end($months), 'value' => end($usd)[1], 'status' => 'ok', 'fetched_at' => now(), 'payload' => ['points' => $usd, 'per' => 't']]);
        Observation::create(['source_key' => 'wb_pinksheet', 'market' => 'EU', 'subject_type' => 'fx', 'subject_key' => 'USD', 'metric' => 'per_eur',
            'period' => end($months), 'value' => 1.1, 'status' => 'ok', 'fetched_at' => now(), 'payload' => ['points' => array_map(fn ($ym) => [$ym, 1.1], $months)]]);
    }

    public function test_facts_are_market_neutral_in_dollars_name_gaps_and_no_sources(): void
    {
        $this->data();
        $d = app(CommodityFactsBuilder::class)->forGroup('rohstoffe');
        $text = collect($d['facts'])->pluck('text')->implode("\n");

        $this->assertArrayHasKey('kupfer', $d['products']);
        $this->assertStringContainsString('Kupfer:', $text);
        $this->assertStringContainsString('US-Dollar je Tonne', $text);
        $this->assertStringContainsString('Gerste: Datenlücke', $text);
        $this->assertStringContainsString('Datenlücke (nicht angebunden)', $text);
        foreach (['Weltbank', 'Pink Sheet', 'FRED', 'IWF', 'EZB'] as $source) {
            $this->assertStringNotContainsString($source, $text);
        }
    }

    public function test_commodity_ki_keeps_only_verbatim_quoted_claims_and_costs_count_for_commodities_only(): void
    {
        $this->data();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => [
            ['product' => 'kupfer', 'title' => 'Belegt', 'text' => 'Prüfen.', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
            ['product' => 'kupfer', 'title' => 'Erfunden', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Minenstreik in Chile']]],
            ['product' => 'plutonium', 'title' => 'Unbekannt', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
        ]])], 6000, 900)]);

        $r = app(AiRunner::class)->run('rohstoffe', 'achtung', force: true);

        $this->assertSame('ok', $r['status']);
        $this->assertCount(1, $r['run']->items);
        $this->assertCount(2, $r['run']->dropped);
        $this->assertGreaterThan(0, app(AiRunner::class)->spentToday('commodity'));
        $this->assertSame(0.0, app(AiRunner::class)->spentToday('energy'));
        $this->assertSame(0.0, app(AiRunner::class)->spentToday('fresh'));
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertStringContainsString('Rohstoffeinkauf', $body['system']);
        $this->assertStringNotContainsString('Obst- und Gemüsehandel', $body['system']);
    }

    public function test_switch_off_means_no_request_and_customers_see_that_ki_is_inactive(): void
    {
        $this->data();
        AiSwitch::set('commodity', false);
        $mock = $this->mockApi([]);

        $r = app(AiRunner::class)->run('rohstoffe', 'achtung', force: true);
        $this->assertSame('skipped', $r['status']);
        $this->assertStringContainsString('ausgeschaltet', $r['message']);
        $this->assertSame(0, AiRun::count());
        $this->assertSame(0, $mock->count());

        $this->actingAs(User::factory()->member()->create(['radars' => ['commodity']]));
        $this->get('/app/rohstoffe/ki')->assertOk()->assertSee('derzeit nicht aktiv');
        AiSwitch::set('commodity', true);
        AiRun::create(['group' => 'rohstoffe', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(),
            'items' => [['product' => 'kupfer', 'title' => 'Kupfer ungewöhnlich günstig', 'text' => 'Einkauf prüfen.', 'priority' => 'mittel', 'evidence' => [['fact_id' => 'F2', 'quote' => 'Gruppe']]]]]);
        $this->get('/app/rohstoffe/ki')->assertOk()->assertSee('Kupfer ungewöhnlich günstig')->assertSee('Rohstoff: ')->assertSee('Beleg anzeigen');

        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        $this->get('/app/rohstoffe/ki')->assertRedirect(route('app.home'));
    }

    public function test_each_area_has_its_own_two_euro_budget_and_the_total_is_six(): void
    {
        $this->data();
        AiRun::create(['group' => 'rohstoffe', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 2.0]);

        $r = app(AiRunner::class)->run('rohstoffe', 'ausblick', force: true);
        $this->assertSame('budget', $r['status']);
        $this->assertStringContainsString('Rohstoffe', $r['message']);

        // Obst & Gemüse und Energie laufen unabhängig weiter (Energie ohne Daten → Fehler „keine Messwerte“, aber nicht „Budget“)
        $this->assertNotSame('budget', app(AiRunner::class)->run('energie_at', 'achtung', force: true)['status']);
        $this->assertSame(10.0, (float) config('freshradar_ki.daily_budget_eur'));
        $this->assertSame([2.0, 2.0, 2.0, 2.0, 2.0], array_values(array_map(fn ($r) => (float) $r['budget_eur'], config('freshradar_ki.radars'))));
    }

    public function test_export_csv_and_pdf_carry_logo_honesty_method_my_commodities_and_no_source_names(): void
    {
        $this->data();
        $u = User::factory()->member()->create(['radars' => ['commodity'], 'markets' => ['AT']]);
        CommodityWatch::create(['user_id' => $u->id, 'commodity' => 'kupfer', 'cost_share' => 12.5]);
        $this->actingAs($u);

        $csv = $this->get('/app/rohstoffe/export/csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->getContent();
        $this->assertStringContainsString('✓ CHECKALL Intelligence', $csv);
        $this->assertStringContainsString('Es werden keine Zahlen erfunden', $csv);
        $this->assertStringContainsString('Methodik: Lage:', $csv);
        $this->assertStringContainsString('"Meine Rohstoffe"', $csv);
        $this->assertStringContainsString('12,5', $csv);
        $this->assertStringContainsString('Datenlücke', $csv);
        $this->assertStringContainsString('"Kupfer";', $csv);
        foreach (['FRED', 'IMF', 'LME', 'aWATTar'] as $src) {
            $this->assertStringNotContainsString($src, $csv);
        }

        $pdf = $this->get('/app/rohstoffe/export/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->get('/app/rohstoffe/export/csv?w=usd')->assertOk();

        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        $this->get('/app/rohstoffe/export/csv')->assertRedirect(route('app.home'));
        $this->get('/app/rohstoffe/export/pdf')->assertRedirect(route('app.home'));
    }
}
