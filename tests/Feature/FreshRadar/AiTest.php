<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Ai\AiGateway;
use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Ai\FactsBuilder;
use App\Modules\FreshRadar\Ai\Verifier;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\Credentials;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'sk-ant-test-geheim-5555';

    /** @var list<array> gesendete Anfragen */
    private array $sent = [];

    /** Bindet die echte Anthropic-Bibliothek an einen Mock-Transport mit Antworten im echten Wire-Format. */
    private function mockApi(array $responses): MockHandler
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->sent));
        $this->app->bind(AiGateway::class, fn () => new AiGateway(new Guzzle(['handler' => $stack])));

        return $mock;
    }

    private function message(array $content, string $stop, int $in = 1000, int $out = 200, int $searches = 0): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_'.uniqid(), 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-sonnet-5-5', 'content' => $content,
            'stop_reason' => $stop, 'stop_sequence' => null,
            'usage' => ['input_tokens' => $in, 'output_tokens' => $out, 'server_tool_use' => ['web_search_requests' => $searches]],
        ]));
    }

    private function toolUse(string $name, array $input): array
    {
        return ['type' => 'tool_use', 'id' => 'toolu_'.uniqid(), 'name' => $name, 'input' => $input];
    }

    private function prepare(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        Credentials::set('anthropic', self::KEY);
    }

    /** @return array{0:string,1:string} Fakt-Nummer und ein echtes wörtliches Zitat daraus */
    private function realQuote(): array
    {
        $facts = app(FactsBuilder::class)->forGroup('obst_heimisch')['facts'];
        $id = array_key_first($facts);

        return [$id, mb_substr($facts[$id]['text'], 0, 14)];
    }

    public function test_group_facts_contain_only_that_groups_products_plus_global_facts(): void
    {
        $this->prepare();

        $d = app(FactsBuilder::class)->forGroup('obst_heimisch');

        $this->assertEqualsCanonicalizing(['apfel', 'birne', 'marille', 'pfirsich', 'kirsche', 'zwetschke', 'weintraube'], array_keys($d['products']));
        $this->assertNotEmpty(collect($d['facts'])->first(fn ($f) => $f['product'] === null && str_contains($f['text'], 'Heutiges Datum')));
        $this->assertEmpty(collect($d['facts'])->first(fn ($f) => $f['product'] === 'banane'));
    }

    public function test_only_claims_with_a_verbatim_quote_from_a_real_fact_survive(): void
    {
        $this->prepare();
        [$id, $quote] = $this->realQuote();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => [
            ['product' => 'apfel', 'title' => 'Belegt', 'text' => 'Prüfen.', 'priority' => 'hoch', 'evidence' => [['fact_id' => $id, 'quote' => $quote]]],
            ['product' => 'apfel', 'title' => 'Erfundenes Zitat', 'text' => 'x', 'priority' => 'hoch', 'evidence' => [['fact_id' => $id, 'quote' => 'Hitzewelle mit 45 Grad']]],
            ['product' => 'apfel', 'title' => 'Ohne Beleg', 'text' => 'x', 'priority' => 'mittel', 'evidence' => []],
            ['product' => 'banane', 'title' => 'Fremde Sorte', 'text' => 'x', 'priority' => 'mittel', 'evidence' => [['fact_id' => $id, 'quote' => $quote]]],
            ['product' => 'apfel', 'title' => 'Fakt gibt es nicht', 'text' => 'x', 'priority' => 'niedrig', 'evidence' => [['fact_id' => 'F9999', 'quote' => $quote]]],
        ]])], 'tool_use')]);

        $r = app(AiRunner::class)->run('obst_heimisch', 'achtung');

        $this->assertSame('ok', $r['status']);
        $this->assertSame(['Belegt'], array_column($r['run']->items, 'title'));
        $this->assertCount(4, $r['run']->dropped);
        $this->assertSame(['Erfundenes Zitat', 'Ohne Beleg', 'Fremde Sorte', 'Fakt gibt es nicht'], array_column(array_column($r['run']->dropped, 'item'), 'title'));
        $this->assertSame(1000, $r['run']->input_tokens);
        $this->assertSame(0.004, $r['run']->cost_eur);                         // 1.000 × 2 $ + 200 × 10 $ je Million, ohne Kurs 1 $ = 1 €
    }

    public function test_request_uses_effort_no_forced_tool_choice_and_the_key_only_in_the_auth_header(): void
    {
        $this->prepare();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => []])], 'tool_use')]);

        app(AiRunner::class)->run('obst_heimisch', 'achtung');

        $req = $this->sent[0]['request'];
        $body = json_decode((string) $req->getBody(), true);
        $this->assertSame('claude-sonnet-5-5', $body['model']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertArrayNotHasKey('tool_choice', $body);                     // erzwungener tool_choice wird von diesem Modell abgelehnt
        $this->assertSame('Bearer '.self::KEY, $req->getHeaderLine('Authorization'));
        $this->assertStringNotContainsString(self::KEY, (string) $req->getBody());
        $this->assertStringNotContainsString(self::KEY, (string) $req->getUri());
    }

    public function test_news_need_a_url_from_the_real_search_results_and_the_date_comes_from_the_hit(): void
    {
        $this->prepare();
        $this->mockApi([$this->message([
            ['type' => 'server_tool_use', 'id' => 'srvtoolu_1', 'name' => 'web_search', 'input' => ['query' => 'Spanien Streik Obst']],
            ['type' => 'web_search_tool_result', 'tool_use_id' => 'srvtoolu_1', 'content' => [
                ['type' => 'web_search_result', 'url' => 'https://example.org/streik', 'title' => 'Streik in Spanien', 'page_age' => '3. Dezember 2026', 'encrypted_content' => 'xyz'],
            ]],
            $this->toolUse('liefere_nachrichten', ['items' => [
                ['title' => 'Streik', 'summary' => 'Lkw-Fahrer streiken.', 'url' => 'https://example.org/streik', 'relevance' => 'Betrifft Südfrüchte jetzt.', 'published' => '1. Jänner 2099'],
                ['title' => 'Erfunden', 'summary' => 'Gibt es nicht.', 'url' => 'https://erfunden.example/news', 'relevance' => 'x'],
            ]]),
        ], 'tool_use', 5000, 400, 2)]);

        $r = app(AiRunner::class)->run('obst_heimisch', 'nachrichten');

        $this->assertSame('ok', $r['status']);
        $this->assertCount(1, $r['run']->items);
        $this->assertSame('3. Dezember 2026', $r['run']->items[0]['published']);   // nicht das erfundene Datum des Modells
        $this->assertSame('Adresse nicht unter den Suchtreffern dieses Laufs', $r['run']->dropped[0]['reason']);
        $this->assertSame(2, $r['run']->web_searches);
        $this->assertSame(0.034, $r['run']->cost_eur);                          // 5.000 × 2 $ + 400 × 10 $ je Mio. + 2 Suchen × 0,01 $
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertContains('web_search_20260318', array_column($body['tools'], 'type'));
    }

    public function test_paused_search_run_is_continued_without_extra_user_text(): void
    {
        $this->prepare();
        $mock = $this->mockApi([
            $this->message([['type' => 'server_tool_use', 'id' => 'srvtoolu_1', 'name' => 'web_search', 'input' => ['query' => 'x']]], 'pause_turn', 800, 50, 1),
            $this->message([$this->toolUse('liefere_nachrichten', ['items' => []])], 'tool_use', 900, 60, 0),
        ]);

        $r = app(AiRunner::class)->run('obst_heimisch', 'nachrichten');

        $this->assertSame('ok', $r['status']);
        $this->assertCount(2, $this->sent);
        $second = json_decode((string) $this->sent[1]['request']->getBody(), true);
        $last = end($second['messages']);
        $this->assertSame('assistant', $last['role']);                          // unverändert fortgesetzt, kein „Weiter“-Text
        $this->assertSame(1700, $r['run']->input_tokens);                       // Verbrauch beider Anfragen gezählt
        $this->assertSame(0, $mock->count());
    }

    public function test_daily_budget_is_a_hard_stop_and_no_request_is_sent(): void
    {
        $this->prepare();
        AiRun::create(['group' => 'beeren', 'function' => 'nachrichten', 'model' => 'x', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 2.01]);
        $this->mockApi([]);

        $r = app(AiRunner::class)->run('obst_heimisch', 'achtung', force: true);   // auch --force umgeht das Budget nicht

        $this->assertSame('budget', $r['status']);
        $this->assertStringContainsString('Tagesbudget', $r['message']);
        $this->assertCount(0, $this->sent);
    }

    public function test_yesterdays_spend_does_not_count_today(): void
    {
        $this->prepare();
        AiRun::create(['group' => 'beeren', 'function' => 'nachrichten', 'model' => 'x', 'status' => 'ok', 'started_at' => now('Europe/Vienna')->subDay()->startOfDay()->utc(), 'cost_eur' => 5]);

        $this->assertSame(0.0, app(AiRunner::class)->spentToday());
    }

    public function test_without_key_there_is_an_error_and_no_request(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $this->mockApi([]);

        $r = app(AiRunner::class)->run('obst_heimisch', 'achtung');

        $this->assertSame('error', $r['status']);
        $this->assertStringContainsString('Zugang', $r['message']);
        $this->assertCount(0, $this->sent);
    }

    public function test_minimum_interval_skips_unless_forced(): void
    {
        $this->prepare();
        AiRun::create(['group' => 'obst_heimisch', 'function' => 'ausblick', 'model' => 'x', 'status' => 'ok', 'started_at' => now()->subHours(5), 'items' => []]);
        $this->mockApi([$this->message([$this->toolUse('liefere_ausblick', ['summary' => 's', 'uncertainty' => 'u', 'items' => []])], 'tool_use')]);

        $this->assertSame('skipped', app(AiRunner::class)->run('obst_heimisch', 'ausblick')['status']);
        $this->assertCount(0, $this->sent);
        $this->assertSame('ok', app(AiRunner::class)->run('obst_heimisch', 'ausblick', force: true)['status']);
    }

    public function test_refusal_and_truncation_and_missing_tool_result_are_clear_errors(): void
    {
        $this->prepare();
        $this->mockApi([
            $this->message([], 'refusal'),
            $this->message([['type' => 'text', 'text' => 'abgeschnitten']], 'max_tokens'),
            $this->message([['type' => 'text', 'text' => 'ohne Werkzeug']], 'end_turn'),
            $this->message([['type' => 'text', 'text' => 'wieder ohne']], 'end_turn'),
        ]);

        $this->assertStringContainsString('abgelehnt', app(AiRunner::class)->run('beeren', 'achtung', force: true)['message']);
        $this->assertStringContainsString('abgeschnitten', app(AiRunner::class)->run('beeren', 'achtung', force: true)['message']);
        $this->assertStringContainsString('kein Ergebnis über das Werkzeug', app(AiRunner::class)->run('beeren', 'achtung', force: true)['message']);
    }

    public function test_api_error_message_never_contains_the_key(): void
    {
        $this->prepare();
        $this->mockApi([new Response(401, ['Content-Type' => 'application/json'], json_encode(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key '.self::KEY]]))]);

        $r = app(AiRunner::class)->run('beeren', 'achtung', force: true);

        $this->assertSame('error', $r['status']);
        $this->assertStringNotContainsString(self::KEY, (string) $r['run']->message);
    }

    public function test_verifier_urls_ignore_case_fragment_and_trailing_slash(): void
    {
        $v = new Verifier;
        $found = [$v->url('https://Example.org/News/') => ['raw' => 'https://Example.org/News/', 'age' => 'heute', 'title' => 't']];

        [$ok] = $v->byUrls([['title' => 'a', 'summary' => 'b', 'url' => 'https://example.org/news#abschnitt']], $found, 5);

        $this->assertCount(1, $ok);
    }

    public function test_command_runs_all_groups_and_stops_when_budget_is_reached(): void
    {
        $this->prepare();
        $this->mockApi([
            $this->message([$this->toolUse('liefere_achtung', ['items' => []])], 'tool_use', 2_000_000, 100_000),   // kostet über 2 €
        ]);

        // Obst & Gemüse hat sein Bereichs-Budget (2 €) verbraucht: nur dieser Bereich pausiert, die anderen Bereiche laufen weiter (hier ohne Daten → Fehlerzeilen).
        $this->artisan('freshradar:ki', ['--function' => 'achtung'])
            ->expectsOutputToContain('obst_heimisch/achtung: ok')
            ->expectsOutputToContain('Tagesbudget dieses Bereichs erreicht')
            ->expectsOutputToContain('beeren/achtung: budget')
            ->assertExitCode(1);   // Energie und Rohstoffe haben in diesem Test keine Messwerte → Fehlerzeilen
    }

    public function test_command_stops_everything_when_the_total_budget_is_reached(): void
    {
        $this->prepare();
        $this->mockApi([
            $this->message([$this->toolUse('liefere_achtung', ['items' => []])], 'tool_use', 5_000_000, 100_000),   // kostet über 10 €
        ]);

        $this->artisan('freshradar:ki', ['--function' => 'achtung'])
            ->expectsOutputToContain('obst_heimisch/achtung: ok')
            ->expectsOutputToContain('Gesamt-Tagesbudget erreicht')
            ->assertSuccessful();
    }

    public function test_a_failed_attempt_pauses_the_job_for_two_hours_and_three_failures_stop_it_for_the_day_but_manual_runs_still_work(): void
    {
        $this->prepare();
        $this->mockApi([new Response(500, [], 'x'), new Response(500, [], 'x'), new Response(500, [], 'x'), new Response(500, [], 'x'), new Response(500, [], 'x'), new Response(500, [], 'x')]);
        $runner = app(AiRunner::class);

        $this->assertSame('error', $runner->run('beeren', 'achtung')['status']);                      // echter Fehlschlag
        $r = $runner->run('beeren', 'achtung');
        $this->assertSame('skipped', $r['status']);                                                   // 2 Stunden Pause
        $this->assertStringContainsString('frühestens um', $r['message']);
        $this->assertSame('error', $runner->run('beeren', 'achtung', force: true)['status']);         // von Hand erlaubt

        AiRun::where('group', 'beeren')->update(['started_at' => now()->subHours(3)]);              // Pause vorbei, aber heute schon 2 Fehlversuche
        $this->assertSame('error', $runner->run('beeren', 'achtung')['status']);                      // 3. Versuch
        AiRun::where('group', 'beeren')->update(['started_at' => now()->subHours(3)]);
        $this->assertStringContainsString('3 Fehlversuche', $runner->run('beeren', 'achtung')['message']);
    }

    public function test_missing_key_never_blocks_later_runs_and_other_jobs_are_not_paused(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $this->mockApi([$this->message([$this->toolUse('liefere_achtung', ['items' => []])], 'tool_use')]);

        $this->assertSame('error', app(AiRunner::class)->run('beeren', 'achtung')['status']);        // kein Key
        Credentials::set('anthropic', self::KEY);
        $this->assertSame('ok', app(AiRunner::class)->run('beeren', 'achtung')['status']);            // sofort möglich, keine Pause
    }
}
