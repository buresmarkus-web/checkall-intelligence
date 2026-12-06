<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Collectors\PortWatchCollector;
use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClimateLogisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_enso_parses_fixed_columns_and_keeps_last_twelve(): void
    {
        $seasons = ['DJF', 'JFM', 'FMA', 'MAM', 'AMJ', 'MJJ', 'JJA', 'JAS', 'ASO', 'SON', 'OND', 'NDJ', 'DJF', 'JFM'];
        $lines = [];
        foreach ($seasons as $k => $season) {
            $i = $k + 1;
            $lines[] = sprintf(' %s %d  29.%02d  %s', $season, 2025 + intdiv($k, 12), $i, number_format($i / 10, 2));
        }
        Http::fake(['*oni.ascii.txt' => Http::response("SEAS  YR   TOTAL   ANOM\n".implode("\n", $lines)."\n")]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('enso')->status);

        $this->assertSame(12, Observation::where('source_key', 'enso')->count());
        $this->assertSame(1.4, Observation::where('source_key', 'enso')->orderByDesc('id')->first()->value);
    }

    public function test_enso_wrong_format_is_error(): void
    {
        Http::fake(['*oni.ascii.txt' => Http::response('<html>Wartung</html>')]);

        $this->assertSame('error', app(CollectorRunner::class)->run('enso')->status);
        $this->assertSame(0, Observation::where('source_key', 'enso')->count());
    }

    public function test_portwatch_summary_compares_week_to_previous_four_weeks_and_last_year(): void
    {
        $days = [];
        for ($i = 400; $i >= 0; $i--) {
            $day = now()->subDays($i)->format('Y-m-d');
            $days[$day] = $i <= 6 ? 10 : ($i <= 34 ? 100 : 100);          // letzte Woche 10, davor 100
        }

        $s = (new PortWatchCollector)->summarize($days);

        $this->assertSame(10.0, $s['avg7']);
        $this->assertSame(100.0, $s['avg28']);
        $this->assertSame(-90.0, $s['dev28_pct']);
        $this->assertSame(-90.0, $s['dev_year_pct']);
    }

    public function test_portwatch_too_little_history_is_gap_not_zero(): void
    {
        $this->assertNull((new PortWatchCollector)->summarize(['2026-12-01' => 5, '2026-12-02' => 6]));

        $features = [];
        foreach (range(30, 0) as $i) {
            $features[] = ['attributes' => ['portname' => 'Suez Canal', 'date' => now()->subDays($i)->format('Y-m-d'), 'n_total' => 50]];
        }
        Http::fake(['*arcgis*' => Http::response(['features' => $features])]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('portwatch')->status);

        $this->assertSame(50.0, Observation::where('subject_key', 'Suez Canal')->value('value'));
        $hormuz = Observation::where('subject_key', 'Strait of Hormuz')->first();
        $this->assertSame('gap', $hormuz->status);
        $this->assertNull($hormuz->value);
    }
}
