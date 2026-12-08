<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\DataBasis;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataBasisTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_connected_score_and_reference_sources_and_marks_stale_ones(): void
    {
        SourceStatus::create(['key' => 'gdacs', 'status' => 'ok', 'last_ok_at' => now()]);                 // Berechnung, aktuell
        SourceStatus::create(['key' => 'meteoalarm', 'status' => 'ok', 'last_ok_at' => now()->subDays(3)]); // Berechnung, veraltet
        SourceStatus::create(['key' => 'enso', 'status' => 'ok', 'last_ok_at' => now()]);                  // Referenz, aktuell

        $b = app(DataBasis::class)->summary();
        $connected = collect(config('freshradar.sources'))->filter(fn ($c, $k) => empty($c['managed_by']) && in_array('fresh', \App\Support\Radars::ofSource($k), true) && SourceStatus::isConnectable($k));

        $this->assertSame($connected->count(), $b['connected']);
        $this->assertSame($connected->where('role', 'score')->count(), $b['score']);
        $this->assertSame(1, $b['score_ok']);
        $this->assertSame(1, $b['reference_ok']);
        $this->assertSame($b['connected'] - 2, $b['problem']);   // alles ohne Abruf zählt nicht als aktuell
        $this->assertNotContains('anthropic', array_column($b['sources'], 'key'));
        $this->assertSame('stale', collect($b['sources'])->firstWhere('key', 'meteoalarm')['state']);
    }

    public function test_start_page_shows_the_data_basis(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        SourceStatus::create(['key' => 'gdacs', 'status' => 'ok', 'last_ok_at' => now()]);

        $this->actingAs(User::factory()->member()->create())->get('/app/obst-gemuese')
            ->assertOk()->assertSee('Datengrundlage')->assertSee('Quellen angebunden')->assertSee('fließen in die Berechnung')
            ->assertDontSee('Alle Quellen anzeigen')->assertDontSee('Eurostat Comext')->assertDontSee('GDACS – Globale Ereignisse')->assertDontSee('MeteoAlarm – Wetterwarnungen Europa');
    }
}
