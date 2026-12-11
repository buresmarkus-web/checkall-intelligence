<?php

namespace Tests\Feature\FreshRadar;

use App\Models\User;
use App\Modules\FreshRadar\Ai\AiGateway;
use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\Credentials;
use App\Modules\LogisticsRadar\Services\LogisticsFactsBuilder;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsAiTest extends TestCase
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

    private function data(): void
    {
        Credentials::set('anthropic', 'sk-ant-test-geheim-9999');
        foreach (['A1', 'A2', 'A3', 'A5', 'A6', 'A7'] as $r) {
            Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => $r, 'metric' => 'traffic_counts', 'period' => 'p', 'value' => 1, 'status' => 'ok',
                'payload' => ['roadworks' => 12, 'closures' => 1, 'warnings' => 6], 'fetched_at' => now()]);
        }
        Observation::create(['market' => 'EU', 'source_key' => 'aviationweather', 'subject_type' => 'airport', 'subject_key' => 'EHAM', 'metric' => 'flight_category', 'period' => 'p', 'value' => 3, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['icao' => 'EHAM', 'name' => 'Amsterdam', 'lat' => 52.31, 'lon' => 4.76, 'category' => 'LIFR', 'visibility_mi' => 1.86, 'wind_kt' => 11, 'gust_kt' => null, 'wx' => 'BR', 'observed' => now()->toIso8601String(), 'restricted' => true]]);
    }

    public function test_facts_name_gaps_and_contain_no_source_names(): void
    {
        $this->data();
        $d = app(LogisticsFactsBuilder::class)->forGroup('logistik');
        $text = collect($d['facts'])->pluck('text')->implode("\n");

        $this->assertArrayHasKey('strasse', $d['products']);
        $this->assertStringContainsString('Straße (Lkw): Lage', $text);
        $this->assertStringContainsString('Schiene: Datenlücke', $text);
        $this->assertStringContainsString('Diesel Österreich: Datenlücke', $text);
        $this->assertNotNull($d['asof']);
        foreach (['PortWatch', 'PEGELONLINE', 'Autobahn GmbH', 'NOAA', 'via donau'] as $source) {
            $this->assertStringNotContainsString($source, $text);
        }
    }

    public function test_without_any_measurement_no_run_is_paid_and_it_says_why(): void
    {
        Credentials::set('anthropic', 'sk-ant-test-geheim-9999');
        $mock = $this->mockApi([]);
        $r = app(AiRunner::class)->run('logistik', 'achtung', force: true);
        $this->assertSame('skipped', $r['status']);
        $this->assertStringContainsString('Logistik: keine Messwerte', $r['message']);
        $this->assertSame(0, $mock->count() === 0 ? 0 : 1);
    }

    public function test_ki_keeps_only_verbatim_quoted_claims_and_costs_count_for_logistics_only(): void
    {
        $this->data();
        $this->mockApi([$this->message([['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'liefere_achtung', 'input' => ['items' => [
            ['product' => 'strasse', 'title' => 'Belegt', 'text' => 'Prüfen.', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
            ['product' => 'see', 'title' => 'Erfunden', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Hafenstreik in Hamburg']]],
            ['product' => 'raumschiff', 'title' => 'Unbekannt', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
        ]]]], 6000, 900)]);

        $r = app(AiRunner::class)->run('logistik', 'achtung', force: true);

        $this->assertSame('ok', $r['status']);
        $this->assertCount(1, $r['run']->items);
        $this->assertCount(2, $r['run']->dropped);
        $this->assertGreaterThan(0, app(AiRunner::class)->spentToday('logistics'));
        $this->assertSame(0.0, app(AiRunner::class)->spentToday('commodity'));
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertStringContainsString('Lieferketten und Transportrisiken', $body['system']);
        $this->assertStringContainsString('Verkehrsträger', $body['messages'][0]['content']);
    }

    public function test_switch_budget_and_customer_page(): void
    {
        $this->data();
        AiSwitch::set('logistics', false);
        $mock = $this->mockApi([]);
        $this->assertSame('skipped', app(AiRunner::class)->run('logistik', 'achtung', force: true)['status']);
        $this->assertSame(0, AiRun::count());

        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['logistics']]));
        $this->get('/app/logistik/ki')->assertOk()->assertSee('derzeit nicht aktiv');
        AiSwitch::set('logistics', true);
        AiRun::create(['group' => 'logistik', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(),
            'items' => [['product' => 'binnen', 'title' => 'Rhein niedrig', 'text' => 'Beladung prüfen.', 'priority' => 'mittel', 'evidence' => [['fact_id' => 'F2', 'quote' => 'Binnenschiff']]]]]);
        $this->get('/app/logistik/ki')->assertOk()->assertSee('Rhein niedrig')->assertSee('Verkehrsträger: Binnenschiff');

        AiRun::create(['group' => 'logistik', 'function' => 'ausblick', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 2.0]);
        $this->assertSame('budget', app(AiRunner::class)->run('logistik', 'nachrichten', force: true)['status']);
        $this->assertSame(10.0, (float) config('freshradar_ki.daily_budget_eur'));

        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]));
        $this->get('/app/logistik/ki')->assertRedirect();
    }
}
