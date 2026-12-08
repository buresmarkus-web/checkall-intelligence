<?php

namespace Tests\Feature;

use App\Modules\LogisticsRadar\Collectors\AutobahnCollector;
use App\Modules\LogisticsRadar\Collectors\GaugesCollector;
use App\Modules\LogisticsRadar\Collectors\PortsCollector;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LogisticsCollectorsTest extends TestCase
{
    private function days(int $n, int $calls, ?int $lastCalls = null): array
    {
        $out = [];
        for ($i = $n; $i >= 1; $i--) {
            $out[] = ['attributes' => ['portid' => 'port1114', 'date' => now()->subDays($i + 4)->format('Y-m-d'), 'portcalls' => $lastCalls !== null && $i <= 7 ? $lastCalls : $calls, 'portcalls_container' => 10]];
        }

        return $out;
    }

    public function test_ports_flag_a_drop_and_name_missing_history_as_gap(): void
    {
        Http::fake(['*Daily_Ports_Data*' => Http::response(['features' => array_merge($this->days(60, 100, 60), [['attributes' => ['portid' => 'port446', 'date' => now()->subDays(5)->format('Y-m-d'), 'portcalls' => 50, 'portcalls_container' => 5]]])])]);
        $rows = collect((new PortsCollector)->collect())->keyBy('subject_key');

        $rt = $rows['port1114'];
        $this->assertSame(60.0, $rt['value']);
        $this->assertTrue($rt['payload']['flag'], '−40 % zum 28-Tage-Schnitt bei 100 Anläufen: auffällig');
        $this->assertSame('Rotterdam', $rt['payload']['name']);
        $hh = $rows['port446'];
        $this->assertSame('gap', $hh['status']);
        $this->assertNull($hh['value']);
        $this->assertStringContainsString('zu wenig Verlauf', $hh['gap_reason']);
        $this->assertSame('gap', $rows['port57']['status'], 'Hafen ohne Daten: Lücke, nie 0');
    }

    public function test_small_ports_with_few_calls_are_never_flagged(): void
    {
        $feat = array_map(fn ($f) => ['attributes' => ['portid' => 'port592', 'date' => $f['attributes']['date'], 'portcalls' => $f['attributes']['portcalls'] === 100 ? 6 : 2, 'portcalls_container' => 0]], $this->days(60, 100, 60));
        Http::fake(['*Daily_Ports_Data*' => Http::response(['features' => $feat])]);
        $this->assertFalse(collect((new PortsCollector)->collect())->firstWhere('subject_key', 'port592')['payload']['flag']);
    }

    public function test_gauges_read_value_state_and_glw_and_mark_stale_or_missing_as_gap(): void
    {
        $ts = now()->toIso8601String();
        $station = fn ($short, $value, $state, $cv = []) => ['shortname' => $short, 'km' => 1.0, 'latitude' => 50.0, 'longitude' => 7.0, 'timeseries' => [['shortname' => 'W',
            'currentMeasurement' => ['timestamp' => $ts, 'value' => $value, 'stateMnwMhw' => $state, 'stateNswHsw' => 'normal'], 'characteristicValues' => $cv]]];
        Http::fake(function ($req) use ($station, $ts) {
            if (str_contains($req->url(), 'waters=RHEIN')) {
                return Http::response([$station('KAUB', 76.0, 'normal', [['shortname' => 'GlW', 'value' => 77.0]]), array_replace_recursive($station('KÖLN', 140, 'normal'), ['timeseries' => [['currentMeasurement' => ['timestamp' => now()->subDay()->toIso8601String()]]]])]);
            }

            return Http::response([$station('PASSAU DONAU', 395.0, 'low'), $station('GREIN', 708.0, 'unknown')]);
        });
        $rows = collect((new GaugesCollector)->collect())->keyBy('subject_key');

        $kaub = $rows['RHEIN|KAUB'];
        $this->assertSame(76.0, $kaub['value']);
        $this->assertEquals(77.0, $kaub['payload']['glw']);
        $this->assertTrue($kaub['payload']['scored']);
        $this->assertSame('low', $rows['DONAU|PASSAU DONAU']['payload']['state']);
        $this->assertFalse($rows['DONAU|GREIN']['payload']['scored'], 'österreichische Pegel nur Anzeige');
        $this->assertSame('gap', $rows['RHEIN|KÖLN']['status']);
        $this->assertStringContainsString('älter als 6 Stunden', $rows['RHEIN|KÖLN']['gap_reason']);
        $this->assertSame('gap', $rows['RHEIN|MAXAU']['status']);
        $this->assertSame('Pegel in der Quelle nicht gefunden', $rows['RHEIN|MAXAU']['gap_reason']);
    }

    public function test_autobahn_counts_only_current_items_and_real_closures(): void
    {
        $roadworks = ['roadworks' => [['future' => false], ['future' => 'True'], ['future' => false]]];
        $closure = ['closure' => [['display_type' => 'CLOSURE', 'future' => false], ['display_type' => 'CLOSURE_ENTRY_EXIT', 'future' => false], ['display_type' => 'CLOSURE', 'future' => 'True']]];
        $warning = ['warning' => [['future' => false], ['future' => false], ['future' => false]]];
        Http::fake(['*A1/services/roadworks' => Http::response($roadworks), '*A1/services/closure' => Http::response($closure), '*A1/services/warning' => Http::response($warning), '*' => Http::response('', 500)]);
        $rows = collect((new AutobahnCollector)->collect())->keyBy('subject_key');

        $this->assertSame(['roadworks' => 2, 'closures' => 1, 'warnings' => 3], $rows['A1']['payload']);
        $this->assertSame('gap', $rows['A2']['status']);
        $this->assertNull($rows['A2']['value']);
    }

    public function test_autobahn_with_no_road_is_an_error(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $this->expectException(\RuntimeException::class);
        (new AutobahnCollector)->collect();
    }
}
