<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Collectors\MeteoAlarmCollector;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CollectorsTest extends TestCase
{
    use RefreshDatabase;

    private function alert(string $id, string $sev, string $onset, string $expires): array
    {
        $info = fn ($lang) => ['language' => $lang, 'severity' => $sev, 'event' => 'Wind', 'onset' => $onset, 'expires' => $expires,
            'area' => [['areaDesc' => 'Wien']]];

        return ['alert' => ['identifier' => $id, 'info' => [$info('de-DE'), $info('en-GB')]]];
    }

    public function test_meteoalarm_counts_valid_warnings_once_and_ignores_expired(): void
    {
        $now = Carbon::parse('2026-12-06 12:00:00', 'Europe/Vienna');
        $r = (new MeteoAlarmCollector)->summarize([
            $this->alert('a', 'Severe', '2026-12-06T08:00:00+01:00', '2026-12-06T23:00:00+01:00'),
            $this->alert('b', 'Moderate', '2026-12-02T00:00:00+01:00', '2026-12-02T23:59:59+01:00'), // abgelaufen
            $this->alert('c', 'Extreme', '2026-12-07T06:00:00+01:00', '2026-12-07T20:00:00+01:00'), // kommt in 48 h
            $this->alert('d', 'Minor', '2026-12-06T08:00:00+01:00', '2026-12-06T23:00:00+01:00'),   // zu schwach
        ], $now);

        $this->assertSame(2.0, $r['value']);
        $this->assertSame(1, $r['payload']['active_count']);
        $this->assertSame(1, $r['payload']['next_48h_count']);
    }

    public function test_meteoalarm_failed_country_is_gap_not_zero(): void
    {
        config(['freshradar.sources.meteoalarm.countries' => ['AT' => 'austria', 'IT' => 'italy']]);
        Http::fake([
            '*feeds-austria' => Http::response(['warnings' => []]),
            '*feeds-italy' => Http::response('', 503),
        ]);

        $run = app(CollectorRunner::class)->run('meteoalarm');

        $this->assertSame('ok', $run->status);
        $at = Observation::where('subject_key', 'AT')->first();
        $it = Observation::where('subject_key', 'IT')->first();
        $this->assertSame(0.0, $at->value);
        $this->assertSame('ok', $at->status);
        $this->assertNull($it->value);
        $this->assertSame('gap', $it->status);
        $this->assertStringContainsString('503', $it->gap_reason);
    }

    public function test_meteoalarm_is_error_when_no_feed_works(): void
    {
        config(['freshradar.sources.meteoalarm.countries' => ['AT' => 'austria']]);
        Http::fake(['*' => Http::response('', 500)]);

        $this->assertSame('error', app(CollectorRunner::class)->run('meteoalarm')->status);
    }

    public function test_fx_stores_current_and_30_day_rates(): void
    {
        Http::fake(['*frankfurter*' => Http::sequence()
            ->push(['date' => '2026-12-05', 'rates' => ['USD' => 1.08, 'TRY' => 55.0]])
            ->push(['date' => '2026-11-06', 'rates' => ['USD' => 1.05, 'TRY' => 50.0]]),
        ]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('fx')->status);
        $this->assertSame(4, Observation::count());
        $this->assertSame(50.0, Observation::where('metric', 'fx_rate_eur_30d')->where('subject_key', 'TRY')->value('value'));
    }

    public function test_power_price_averages_and_failure(): void
    {
        $nowMs = now()->getTimestamp() * 1000;
        $h = fn ($offset, $price) => ['start_timestamp' => $nowMs + $offset * 3600000 - 1000, 'end_timestamp' => $nowMs + ($offset + 1) * 3600000, 'marketprice' => $price];
        Http::fake(['*awattar*' => Http::sequence()
            ->push(['data' => [$h(0, 100), $h(1, 200)]])
            ->push(['data' => [$h(-3, 50), $h(-2, 150)]]),
        ]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('awattar')->status);
        $this->assertSame(150.0, Observation::where('metric', 'power_ahead_avg')->value('value'));
        $this->assertSame(100.0, Observation::where('metric', 'power_7d_avg')->value('value'));
    }

    public function test_failed_source_shows_error_in_status(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        app(CollectorRunner::class)->run('awattar');

        $s = SourceStatus::find('awattar');
        $this->assertSame('error', $s->health());
        $this->assertNotEmpty($s->last_error);
    }
}
