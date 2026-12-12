<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\SupplierRadar\Collectors\NewsEventsCollector;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\SupplierNews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupplierNewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['supplier.news.pause_seconds' => 0]);
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
    }

    private function art(string $title, string $url = 'https://news.example/a', string $date = '20261210T093000Z', string $lang = 'English'): array
    {
        return ['url' => $url, 'title' => $title, 'seendate' => $date, 'domain' => parse_url($url, PHP_URL_HOST) ?: 'x', 'language' => $lang];
    }

    public function test_collector_sends_only_country_names_and_keeps_only_headlines_naming_the_country(): void
    {
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'Geheime Firma GmbH', 'country' => 'IT', 'place' => 'Mailand', 'importance' => 'mid']);
        Http::fake(['*gdeltproject.org*' => Http::response(['articles' => [
            $this->art('Port strike in Italy halts cargo', 'https://a.example/1'),
            $this->art('Streik in Italien legt Häfen lahm', 'https://b.example/2', '20261210T100000Z', 'German'),
            $this->art('Unrelated fire in Spain', 'https://c.example/3'),
            $this->art('Port strike in Italy halts cargo', 'https://d.example/4'),   // gleiche Schlagzeile: einmal
            $this->art('Italy factory fire', 'javascript:alert(1)'),                   // keine http-Adresse: verworfen
            $this->art('Italy flood closes plant', 'https://e.example/5'),
        ]])]);
        $rows = (new NewsEventsCollector)->collect();
        $this->assertCount(1, $rows);
        $this->assertSame('IT', $rows[0]['subject_key']);
        $this->assertSame('news_events', $rows[0]['metric']);
        $this->assertSame(3, $rows[0]['value']);
        $this->assertSame(['https://a.example/1', 'https://b.example/2', 'https://e.example/5'], array_column($rows[0]['payload']['items'], 'url'));
        $this->assertSame('2026-12-10', substr($rows[0]['payload']['items'][0]['date'], 0, 10));
        Http::assertSent(function (Request $r) {
            $q = urldecode($r->url());

            return str_contains($q, 'Italy') && ! str_contains($q, 'Geheime') && ! str_contains($q, 'Mailand');
        });
    }

    public function test_empty_answer_means_zero_but_a_failed_country_is_a_gap_never_zero(): void
    {
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'A', 'country' => 'IT', 'importance' => 'mid']);
        Supplier::create(['user_id' => $u->id, 'name' => 'B', 'country' => 'BD', 'importance' => 'mid']);
        Http::fake(function (Request $r) {
            return str_contains(urldecode($r->url()), 'Bangladesh') ? Http::response('Please limit requests to one every 5 seconds', 429) : Http::response('', 200);
        });
        $rows = collect((new NewsEventsCollector)->collect())->keyBy('subject_key');
        $this->assertSame(0, $rows['IT']['value']);
        $this->assertSame('ok', $rows['IT']['status'] ?? 'ok');
        $this->assertNull($rows['BD']['value']);
        $this->assertSame('gap', $rows['BD']['status']);
        $this->assertStringContainsString('429', $rows['BD']['gap_reason']);
    }

    public function test_all_countries_failing_makes_the_run_fail_visibly_and_no_suppliers_means_no_requests(): void
    {
        Http::fake();
        $this->assertSame([], (new NewsEventsCollector)->collect());
        Http::assertNothingSent();
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'A', 'country' => 'IT', 'importance' => 'mid']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response('x', 500)]);
        $this->expectException(\RuntimeException::class);
        (new NewsEventsCollector)->collect();
    }

    public function test_scorecard_shows_headlines_as_unchecked_with_source_or_a_data_gap(): void
    {
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid']);
        SourceStatus::syncWithConfig();
        $this->actingAs($u)->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Datenlücke', false)->assertDontSee('Keine Meldungen');   // nichts abgerufen
        Observation::create(['market' => 'EU', 'source_key' => 'gdelt_news', 'subject_type' => 'country', 'subject_key' => 'IT', 'metric' => 'news_events', 'period' => 'week', 'value' => 1, 'status' => 'ok', 'fetched_at' => now(), 'valid_until' => now()->addDay(),
            'payload' => ['items' => [['title' => 'Port strike in <b>Italy</b>', 'url' => 'https://a.example/1', 'domain' => 'a.example', 'date' => '2026-12-10T09:30:00+00:00', 'lang' => 'English']]]]);
        $this->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Port strike in &lt;b&gt;Italy&lt;/b&gt;', false)->assertSee('a.example')->assertSee('ungeprüft')->assertSee('rel="noopener noreferrer nofollow"', false);
        $this->get('/app/lieferanten/laender')->assertOk()->assertSee('Port strike in', false);
        $this->assertSame(1, SupplierNews::forCountries(['IT'])['IT']['count']);
        $this->assertNull(SupplierNews::forCountries(['FR'])['FR']);
    }

    public function test_a_slow_connection_is_retried_once_and_a_dead_one_fails_visibly(): void
    {
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'A', 'country' => 'IT', 'importance' => 'mid']);
        $n = 0;
        Http::fake(function () use (&$n) {
            if (++$n === 1) {
                throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Connection timed out');
            }

            return Http::response(['articles' => [$this->art('Strike in Italy', 'https://a.example/1')]]);
        });
        $rows = (new NewsEventsCollector)->collect();
        $this->assertSame(1, $rows[0]['value']);
        $this->assertSame(2, $n, 'ein zweiter Versuch nach dem Zeitüberschreiten');

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Connection timed out'));
        $this->expectException(\RuntimeException::class);
        (new NewsEventsCollector)->collect();
    }
}
