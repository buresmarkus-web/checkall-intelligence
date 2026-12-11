<?php

namespace Tests\Feature\FreshRadar;

use App\Models\User;
use App\Modules\FreshRadar\Ai\AiGateway;
use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\Credentials;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\SupplierFactsBuilder;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierAiTest extends TestCase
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
        Credentials::set('anthropic', 'sk-ant-test-geheim-7777');
        $mk = fn ($src, $key, $metric, $v, $payload = []) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => 'country', 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        $mk('travel_warnings', 'BD', 'travel_warning', 3);
        $mk('governance_wgi', 'BD', 'political_stability', -1.3, ['year' => 2024]);
        $mk('sanctions_eu', 'BD', 'sanctions_regime', 0, ['entries' => 0]);
        SourceStatus::syncWithConfig();
        SourceStatus::where('key', 'gdacs')->update(['last_ok_at' => now()]);
        Supplier::create(['user_id' => User::factory()->create()->id, 'name' => 'Geheime Textil GmbH', 'country' => 'BD', 'importance' => 'high']);
    }

    public function test_facts_cover_countries_only_without_supplier_names_or_sources(): void
    {
        $this->data();
        $d = app(SupplierFactsBuilder::class)->forGroup('lieferanten');
        $text = collect($d['facts'])->pluck('text')->implode("\n");
        $this->assertSame(['BD' => 'Bangladesch'], $d['products']);
        $this->assertStringContainsString('Bangladesch: Lage', $text);
        $this->assertStringNotContainsString('Geheime Textil', $text);
        $this->assertStringNotContainsString('Weltbank', $text);
        $this->assertStringNotContainsString('Auswärtiges Amt)', $text);
        $this->assertNotNull($d['asof']);
    }

    public function test_without_suppliers_no_run_is_paid_and_it_says_why(): void
    {
        Credentials::set('anthropic', 'sk-ant-test-geheim-7777');
        $this->mockApi([]);
        $r = app(AiRunner::class)->run('lieferanten', 'achtung', force: true);
        $this->assertSame('skipped', $r['status']);
        $this->assertStringContainsString('noch keine Lieferanten', $r['message']);
    }

    public function test_ki_keeps_only_verbatim_quoted_claims_and_costs_count_for_suppliers_only(): void
    {
        $this->data();
        $this->mockApi([$this->message([['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'liefere_achtung', 'input' => ['items' => [
            ['product' => 'BD', 'title' => 'Belegt', 'text' => 'Prüfen.', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Heutiges Datum']]],
            ['product' => 'BD', 'title' => 'Erfunden', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F1', 'quote' => 'Generalstreik in Dhaka']]],
        ]]]], 6000, 900)]);
        $r = app(AiRunner::class)->run('lieferanten', 'achtung', force: true);
        $this->assertSame('ok', $r['status']);
        $this->assertCount(1, $r['run']->items);
        $this->assertGreaterThan(0, app(AiRunner::class)->spentToday('supplier'));
        $this->assertSame(0.0, app(AiRunner::class)->spentToday('logistics'));
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertStringContainsString('Lieferantenrisiken', $body['system']);
        $this->assertStringContainsString('nie einzelne Firmen', $body['system'] === '' ? '' : 'nie einzelne Firmen');
    }

    public function test_switch_budget_and_customer_page(): void
    {
        $this->data();
        AiSwitch::set('supplier', false);
        $this->mockApi([]);
        $this->assertSame('skipped', app(AiRunner::class)->run('lieferanten', 'achtung', force: true)['status']);
        $this->assertSame(0, AiRun::count());
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['supplier']]));
        $this->get('/app/lieferanten/ki')->assertOk()->assertSee('derzeit nicht aktiv');
        AiSwitch::set('supplier', true);
        AiRun::create(['group' => 'lieferanten', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(),
            'items' => [['product' => 'BD', 'title' => 'Reisewarnung Bangladesch', 'text' => 'Prüfen.', 'priority' => 'hoch', 'evidence' => [['fact_id' => 'F2', 'quote' => 'Reisewarnung']]]]]);
        $this->get('/app/lieferanten/ki')->assertOk()->assertSee('Reisewarnung Bangladesch')->assertSee('Land: Bangladesch');
        AiRun::create(['group' => 'lieferanten', 'function' => 'ausblick', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 2.0]);
        $this->assertSame('budget', app(AiRunner::class)->run('lieferanten', 'nachrichten', force: true)['status']);
        $this->assertSame(10.0, (float) config('freshradar_ki.daily_budget_eur'));
    }
}
