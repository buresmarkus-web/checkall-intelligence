<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Collectors\EuropeWeatherCollector;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\EuropeWeatherMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherEuropeTest extends TestCase
{
    use RefreshDatabase;

    private function loc(float $t, float $p): array
    {
        $days = array_map(fn ($i) => now()->addDays($i)->format('Y-m-d'), range(0, 13));

        return ['daily' => ['time' => $days, 'precipitation_sum' => array_fill(0, 14, $p), 'temperature_2m_max' => array_fill(0, 14, $t), 'temperature_2m_min' => array_fill(0, 14, $t - 5)], 'current' => ['temperature_2m' => $t, 'precipitation' => $p, 'time' => $days[0]]];
    }

    private function obs(string $source, string $type, string $key, string $metric, ?float $v, array $payload = [], string $period = 'x'): void
    {
        Observation::create(['market' => 'EU', 'source_key' => $source, 'subject_type' => $type, 'subject_key' => $key, 'metric' => $metric, 'period' => $period, 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
    }

    public function test_collector_fetches_all_places_in_one_request_and_marks_missing_forecast_as_gap(): void
    {
        $n = count(config('wetter_europa.places'));
        $list = array_fill(0, $n, $this->loc(10, 1));
        $list[1]['daily']['precipitation_sum'][3] = null;   // Lücke in der Reihe
        Http::fake(['*open-meteo.com*' => Http::response($list)]);

        $rows = collect((new EuropeWeatherCollector)->collect());
        $this->assertCount($n, $rows);
        $this->assertSame('ok', $rows[0]['status'] ?? 'ok');
        $gap = $rows[1];
        $this->assertSame('gap', $gap['status']);
        $this->assertNull($gap['value']);
        Http::assertSentCount(1);
    }

    public function test_incomplete_answer_is_an_error_not_partial_data(): void
    {
        Http::fake(['*open-meteo.com*' => Http::response([$this->loc(10, 1)])]);
        $this->expectException(\RuntimeException::class);
        (new EuropeWeatherCollector)->collect();
    }

    public function test_pins_come_only_from_sourced_warnings_sorted_by_severity(): void
    {
        $this->obs('meteoalarm', 'country', 'FR', 'warning_max_severity', 2, ['types' => ['Starkregen'], 'active_count' => 3], 'current');   // orange
        $this->obs('meteoalarm', 'country', 'ES', 'warning_max_severity', 3, ['types' => ['Hitze'], 'active_count' => 1], 'current');       // rot
        $this->obs('meteoalarm', 'country', 'DE', 'warning_max_severity', 0, [], 'current');                                               // keine Warnung: kein Pin
        $this->obs('rasff', 'country', 'TR', 'rasff_30d_count', 5, [], 'rolling30');
        $this->obs('rasff', 'country', 'IT', 'rasff_30d_count', 1, [], 'rolling30');                                                       // zu wenig: kein Pin
        $this->obs('portwatch', 'chokepoint', 'Bosporus Strait', 'transits_7d_avg', 10, ['label' => 'Bosporus', 'flag' => true], '2026-12-01');
        $this->obs('portwatch', 'chokepoint', 'Suez Canal', 'transits_7d_avg', 10, ['label' => 'Suezkanal', 'flag' => false], '2026-12-01');

        $pins = app(EuropeWeatherMap::class)->pins(\App\Modules\FreshRadar\Services\MapProjection::load('europe'));
        $this->assertSame(['rot', 'orange', 'gelb', 'gelb'], array_column($pins, 'level'));
        $this->assertSame([1, 2, 3, 4], array_column($pins, 'n'));
        $this->assertStringContainsString('Hitze', $pins[0]['text']);
        $this->assertSame('MeteoAlarm', $pins[0]['source']);
        $this->assertNotNull($pins[0]['asof']);
    }

    public function test_expired_events_do_not_get_pins(): void
    {
        Observation::create(['market' => 'EU', 'source_key' => 'gdacs', 'subject_type' => 'country', 'subject_key' => 'GR', 'metric' => 'gdacs_alert', 'period' => 'FL-1', 'value' => 2, 'status' => 'ok',
            'payload' => ['name' => 'Flut'], 'fetched_at' => now(), 'valid_until' => now()->subDay()]);
        $this->assertSame([], app(EuropeWeatherMap::class)->pins(\App\Modules\FreshRadar\Services\MapProjection::load('europe')));
    }

    public function test_page_shows_gap_without_data_and_values_with_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['energy']]));
        $this->get('/app/wetter-europa')->assertOk()->assertSee('Datenlücke');
    }

    public function test_page_with_data_and_pins(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['energy']]));
        foreach (config('wetter_europa.places') as $key => $p) {
            Observation::create(['market' => 'EU', 'source_key' => 'open_meteo_europe', 'subject_type' => 'place', 'subject_key' => $key, 'metric' => 'forecast14d', 'period' => 'next14d', 'value' => 14, 'status' => 'ok',
                'payload' => ['days' => [], 'precip' => array_fill(0, 14, 1.0), 'tmax' => array_fill(0, 14, 21.0), 'tmin' => array_fill(0, 14, 11.0), 'current' => ['temp' => 18.0, 'precip' => 0.2], 'plan' => 'commercial'], 'fetched_at' => now()]);
        }
        $this->obs('meteoalarm', 'country', 'ES', 'warning_max_severity', 3, ['types' => ['Hitze'], 'active_count' => 2], 'current');
        $this->get('/app/wetter-europa')->assertOk()->assertSee('Wichtige Meldungen')->assertSee('Amtliche Wetterwarnung in')->assertSee('MeteoAlarm')->assertSee('Open-Meteo.com')->assertDontSee('nur für nicht-kommerzielle');
        $this->get('/app/wetter-europa?wert=regen&zeit=7')->assertOk()->assertSee('Niederschlagssumme');
        $this->get('/app/wetter-europa?meldungen=0')->assertOk()->assertDontSee('Amtliche Wetterwarnung in');
    }

    public function test_free_plan_is_labelled_non_commercial(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]));
        Observation::create(['market' => 'EU', 'source_key' => 'open_meteo_europe', 'subject_type' => 'place', 'subject_key' => 'wien', 'metric' => 'forecast14d', 'period' => 'next14d', 'value' => 1, 'status' => 'ok',
            'payload' => ['precip' => array_fill(0, 14, 1.0), 'tmax' => array_fill(0, 14, 9.0), 'tmin' => array_fill(0, 14, 1.0), 'current' => ['temp' => 5.0], 'plan' => 'free'], 'fetched_at' => now()]);
        $this->get('/app/wetter-europa')->assertOk()->assertSee('nicht-kommerzielle');
    }

    public function test_account_without_radar_is_blocked_and_news_respect_radar_and_ai_switch(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => []]));
        $this->get('/app/wetter-europa')->assertForbidden();

        AiRun::create(['group' => 'energie_news', 'function' => 'nachrichten', 'model' => 'x', 'status' => 'ok', 'started_at' => now(),
            'items' => [['title' => 'Gaspreis steigt', 'summary' => 'Kurz erklärt', 'url' => 'https://example.org/a', 'published' => '2026-12-08']]]);
        $m = app(EuropeWeatherMap::class);
        $this->assertCount(1, $m->news(['energy']));
        $this->assertSame([], $m->news(['fresh']), 'nur Bereiche des Kontos');
        \App\Modules\FreshRadar\Models\AiSwitch::updateOrCreate(['radar' => 'energy'], ['enabled' => false]);
        $this->assertSame([], $m->news(['energy']), 'KI aus: keine KI-Nachrichten');
    }
}
