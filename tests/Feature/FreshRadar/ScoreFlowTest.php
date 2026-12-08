<?php

namespace Tests\Feature\FreshRadar;

use App\Filament\Pages\FreshRadarUebersicht;
use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Risk\InputBuilder;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScoreFlowTest extends TestCase
{
    use RefreshDatabase;

    private function comext(string $hs, string $period, array $partners): void
    {
        Observation::create([
            'source_key' => 'comext_imports', 'subject_type' => 'hs', 'subject_key' => $hs, 'metric' => 'import_value_eur', 'period' => $period,
            'value' => array_sum($partners), 'status' => 'ok', 'fetched_at' => now(), 'payload' => ['partners' => $partners, 'partner_count' => count($partners)],
        ]);
    }

    private function diesel(array $byWeek): void
    {
        foreach ($byWeek as $period => $v) {
            Observation::create(['source_key' => 'oil_bulletin', 'subject_type' => 'market', 'subject_key' => 'AT', 'metric' => 'diesel_eur_per_1000l',
                'period' => $period, 'value' => $v, 'status' => 'ok', 'fetched_at' => now()]);
        }
    }

    public function test_diesel_input_compares_with_four_weeks_before_and_old_data_is_a_gap(): void
    {
        app(StammdatenImporter::class)->import();
        $now = now()->setDate(2026, 12, 7);
        $this->diesel(['2026-11-30' => 1900, '2026-11-23' => 1950, '2026-11-16' => 1980, '2026-11-09' => 2000, '2026-11-02' => 2000]);

        $d = (new InputBuilder(config('freshradar_methodik'), $now))->build()['apfel']['diesel'];
        $this->assertEqualsWithDelta(-5.0, $d['change_pct'], 0.01);   // 1900 gegen 2000
        $this->assertSame('2026-11-30', $d['period']);

        $old = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2027, 1, 20)))->build()['apfel']['diesel'];
        $this->assertStringContainsString('veraltet', $old['gap']);
    }

    public function test_diesel_without_enough_weeks_is_a_gap_not_zero(): void
    {
        app(StammdatenImporter::class)->import();
        $this->diesel(['2026-11-30' => 1900, '2026-11-23' => 1950]);

        $d = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 12, 7)))->build()['apfel']['diesel'];
        $this->assertArrayHasKey('gap', $d);
    }

    public function test_hhi_ignores_a_half_reported_latest_month(): void
    {
        app(StammdatenImporter::class)->import();
        $many = fn ($top) => ['IT' => $top, 'ES' => 30, 'DE' => 20, 'NL' => 20, 'PL' => 10, 'FR' => 10, 'AT' => 5, 'HU' => 5];
        foreach (['2026-05', '2026-06', '2026-07', '2026-08'] as $m) {
            $this->comext('070200', $m, $many(35));
        }
        $this->comext('070200', '2026-09', ['TR' => 7000, 'AM' => 60, 'AL' => 30, 'XK' => 20, 'GE' => 10]); // 5 Partner, fast nur TR

        $in = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 12, 6)))->build();

        $this->assertArrayNotHasKey('gap', $in['paradeiser']['hhi']);
        $this->assertStringNotContainsString('2026-09', $in['paradeiser']['hhi']['period']);
        $this->assertLessThan(0.3, $in['paradeiser']['hhi']['value']);       // nicht 0,97 wie mit der alten ≥5-Partner-Regel
        $this->assertSame('2026-06 bis 2026-08', $in['paradeiser']['hhi']['period']);
    }

    public function test_products_without_data_are_gaps_and_unclear_not_green(): void
    {
        app(StammdatenImporter::class)->import();

        $n = app(ScoreRunner::class)->run();

        $this->assertSame(60, $n);
        $this->assertSame(0, Score::where('level', 'stable')->count());
        $holunder = Score::whereHas('product', fn ($q) => $q->where('key', 'holunder'))->first();
        $this->assertSame('unclear', $holunder->level);
        $this->assertNull($holunder->result['dimensions']['import']['score']);
    }

    public function test_active_region_switches_to_import_when_eurostat_reports_zero_harvest(): void
    {
        app(StammdatenImporter::class)->import();
        Observation::create(['source_key' => 'apro_crops', 'subject_type' => 'crop', 'subject_key' => 'F2200', 'metric' => 'at_harvest_thousand_t',
            'period' => '2025', 'value' => 0, 'status' => 'ok', 'fetched_at' => now()]);   // Kiwi: 0 t gemeldet

        $in = (new InputBuilder(config('freshradar_methodik'), now()->setDate(2026, 12, 6)))->build();

        $this->assertSame('import', $in['kiwi']['active']['type']);
        $this->assertSame('IT', $in['kiwi']['active']['country']);
        $this->assertStringContainsString('0 t Ernte', $in['kiwi']['region_note']);
    }

    public function test_stale_source_becomes_gap(): void
    {
        app(StammdatenImporter::class)->import();
        Observation::create(['source_key' => 'meteoalarm', 'subject_type' => 'country', 'subject_key' => 'ES', 'metric' => 'warning_max_severity',
            'period' => 'current', 'value' => 0, 'status' => 'ok', 'fetched_at' => now()->subDays(2), 'payload' => ['active_count' => 0]]);

        $in = (new InputBuilder(config('freshradar_methodik'), now()))->build();

        $this->assertStringContainsString('veraltet', $in['paradeiser']['weather']['gap']);
    }

    public function test_command_and_overview_page_work(): void
    {
        app(StammdatenImporter::class)->import();
        SourceStatus::syncWithConfig();
        $this->artisan('freshradar:berechnen')->assertSuccessful();

        $this->actingAs(User::factory()->create());
        $this->get('/admin/freradar')->assertNotFound();
        $this->get('/admin/freshradar')->assertOk()->assertSee('FreshRadar')->assertSee('Unklar')->assertSee('So lesen Sie die Übersicht');

        $apfel = Product::where('key', 'apfel')->first();
        Livewire::test(FreshRadarUebersicht::class)
            ->assertCanSeeTableRecords(Product::all())
            ->assertTableActionVisible('details', $apfel)
            ->mountTableAction('details', $apfel);

        // Detailansicht direkt rendern: Dimensionen mit Quelle, Lücken sichtbar
        $score = Score::where('product_id', $apfel->id)->latest('id')->first();
        $html = view('filament.pages.partials.freshradar-detail', ['r' => $score->result, 'product' => $apfel, 'at' => $score->calculated_at])->render();
        $this->assertStringContainsString('Aktuelle Signale', $html);
        $this->assertStringContainsString('Anfälligkeit', $html);
        $this->assertStringContainsString('Datenlücke', $html);
        $this->assertStringContainsString('Quelle: MeteoAlarm', $html);
    }

    public function test_scores_beyond_the_daily_retention_of_400_days_are_deleted(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::first();
        Score::create(['product_id' => $p->id, 'calculated_at' => now()->subDays(401), 'methodology' => '3.0.0', 'level' => 'stable', 'score' => 1, 'coverage' => 1,
            'impact' => 10, 'urgency' => 'normal', 'result' => [], 'input' => []]);

        app(ScoreRunner::class)->run();

        $this->assertSame(0, Score::where('calculated_at', '<', now()->subDays(400))->count());
    }
}
