<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Collectors\DwdWarningsCollector;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\DwdBoard;
use App\Modules\LogisticsRadar\Risk\LogisticsEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DwdWarningsTest extends TestCase
{
    use RefreshDatabase;

    private function body(): string
    {
        $w = fn ($state, $level, $event, $startH = -1, $endH = 5) => ['state' => $state, 'level' => $level, 'event' => $event, 'regionName' => 'Kreis', 'type' => 1,
            'start' => now()->addHours($startH)->getTimestampMs(), 'end' => now()->addHours($endH)->getTimestampMs()];

        return 'warnWetter.loadWarnings('.json_encode(['time' => 1, 'warnings' => [
            '1' => [$w('Bayern', 3, 'STARKREGEN'), $w('Bayern', 1, 'NEBEL')], '2' => [$w('Hessen', 2, 'WINDBÖEN')], '3' => [$w('Sachsen', 4, 'ORKANBÖEN')],
            '4' => [$w('Hamburg', 3, 'GEWITTER', -10, -2)],           // abgelaufen
            '5' => [$w('Berlin', 3, 'GLÄTTE', 30, 40)],                // beginnt erst in 30 Stunden
            '6' => [$w('Nirgendwo', 3, 'X')],                          // kein Bundesland
        ]], JSON_UNESCAPED_UNICODE).');';
    }

    public function test_collector_reduces_to_one_row_per_state_with_the_highest_current_level(): void
    {
        Http::fake(['*dwd.de*' => Http::response($this->body())]);
        $rows = collect((new DwdWarningsCollector)->collect())->keyBy('subject_key');
        $this->assertCount(16, $rows, 'immer alle 16 Bundesländer, solange die Quelle erreichbar ist');
        $this->assertSame(3.0, $rows['DE-BY']['value']);
        $this->assertSame(2, $rows['DE-BY']['payload']['count']);
        $this->assertSame(['Starkregen', 'Nebel'], $rows['DE-BY']['payload']['events']);
        $this->assertSame(4.0, $rows['DE-SN']['value']);
        $this->assertSame(0.0, $rows['DE-HH']['value'], 'abgelaufene Warnung zählt nicht');
        $this->assertSame(0.0, $rows['DE-BE']['value'], 'Warnung erst in 30 Stunden zählt nicht');
        $this->assertSame(0.0, $rows['DE-NI']['value']);
    }

    public function test_collector_fails_visibly_on_a_bad_or_changed_source(): void
    {
        Http::fake(['*dwd.de*' => Http::response('<html>nope</html>')]);
        $this->expectExceptionMessage('unerwartetes Format');
        (new DwdWarningsCollector)->collect();
    }

    private function store(): void
    {
        Http::fake(['*dwd.de*' => Http::response($this->body())]);
        foreach ((new DwdWarningsCollector)->collect() as $r) {
            Observation::create(['market' => 'DE', 'source_key' => 'dwd_warnings', 'subject_type' => $r['subject_type'], 'subject_key' => $r['subject_key'], 'metric' => $r['metric'], 'period' => $r['period'],
                'value' => $r['value'], 'status' => 'ok', 'payload' => $r['payload'], 'valid_until' => $r['valid_until'], 'fetched_at' => now()]);
        }
    }

    public function test_board_summarises_and_is_a_gap_without_a_complete_fresh_fetch(): void
    {
        $this->assertNull(app(DwdBoard::class)->states(), 'ohne Abruf: Datenlücke, nie „keine Warnung“');
        $this->store();
        $s = app(DwdBoard::class)->summary();
        $this->assertSame(2, $s['unwetter']);
        $this->assertSame(1, $s['extreme']);
        $this->assertEqualsCanonicalizing(['Bayern', 'Sachsen'], $s['names']);
        Observation::where('subject_key', 'DE-BY')->delete();
        $this->assertNull(app(DwdBoard::class)->states(), 'unvollständig = keine belastbare Aussage');
    }

    public function test_engine_uses_the_stronger_of_market_alarm_and_dwd_and_names_gaps(): void
    {
        $e = new LogisticsEngine(config('logisticsradar_methodik'));
        $base = ['closures' => 1, 'warnings' => 5, 'diesel_week_pct' => 0.0];
        $wetter = fn ($sev, $dwd) => $e->assess('strasse', $base + ['alarm_severity' => $sev, 'dwd' => $dwd])['dimensions'][3];
        $this->assertSame(0, $wetter(0, ['unwetter' => 0, 'extreme' => 0, 'names' => [], 'fetched' => now()])['score']);
        $this->assertSame(1, $wetter(0, ['unwetter' => 1, 'extreme' => 0, 'names' => ['Bayern'], 'fetched' => now()])['score']);
        $this->assertSame(2, $wetter(0, ['unwetter' => 1, 'extreme' => 1, 'names' => ['Sachsen'], 'fetched' => now()])['score'], 'eine extreme Warnung allein genügt für 2 Punkte');
        $this->assertSame(2, $wetter(3, null)['score'], 'ohne DWD zählt der Marktalarm weiter');
        $this->assertStringContainsString('Unwetterwarnung in 1 Bundesland', $wetter(null, ['unwetter' => 1, 'extreme' => 0, 'names' => ['Bayern'], 'fetched' => now()])['text']);
        $this->assertNull($wetter(null, null)['score'], 'beides fehlt: Datenlücke');
    }

    public function test_pages_show_the_table_or_the_gap(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['fresh', 'logistics']]);
        $this->actingAs($u);
        $this->get('/app/logistik/verkehrstraeger')->assertOk()->assertSee('Wetterwarnungen Deutschland nach Bundesland')->assertSee('Datenlücke');
        $this->store();
        $this->get('/app/logistik/verkehrstraeger')->assertOk()->assertSee('Unwetterwarnung')->assertSee('Starkregen')->assertSee('Deutscher Wetterdienst');
        $this->get('/app/obst-gemuese/wetter')->assertOk()->assertSee('Sachsen')->assertSee('extreme Unwetterwarnung');
    }
}
