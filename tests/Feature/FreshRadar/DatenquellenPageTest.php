<?php

namespace Tests\Feature\FreshRadar;

use App\Filament\Pages\Datenquellen;
use App\Models\User;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DatenquellenPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_page(): void
    {
        $this->get('/admin/datenquellen')->assertRedirect();
    }

    public function test_admin_sees_all_sources_and_can_trigger_one(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['*awattar*' => Http::response('', 500), '*' => Http::response(['features' => []])]);

        $this->get('/admin/datenquellen')->assertOk()->assertSee('Strompreis')->assertSee('GDACS');

        Livewire::test(Datenquellen::class)
            ->assertCanSeeTableRecords(SourceStatus::all())
            ->callTableAction('run', 'awattar');

        $this->assertSame('error', SourceStatus::find('awattar')->status);

        Livewire::test(Datenquellen::class)->callTableAction('runAll');
        $this->assertNotNull(SourceStatus::find('gdacs')->last_run_at);

    }

    public function test_every_source_has_website_and_unconnected_ones_show_reason_and_key_state(): void
    {
        foreach (config('freshradar.sources') as $key => $c) {
            $this->assertNotEmpty($c['website'] ?? null, "Quelle $key ohne Internetseite");
            $this->assertTrue(! empty($c['collector']) || ! empty($c['not_connected']), "Quelle $key: weder Collector noch Grund");
        }

        $this->actingAs(User::factory()->create());
        config(['services.eppo.key' => null]);
        $this->get('/admin/datenquellen')->assertOk()
            ->assertSee('data.eppo.int')
            ->assertSee('Nicht verbunden')
            ->assertSee('Key fehlt')
            ->assertSee('Zugang eintragen');

        $this->assertSame('missing', SourceStatus::keyState('eppo'));
        \App\Modules\FreshRadar\Services\Credentials::set('eppo', 'dummy-wert-1234');
        $this->assertSame('set', SourceStatus::keyState('eppo'));
        $this->assertNull(SourceStatus::keyState('gdacs'));
    }

    public function test_page_shows_stored_record_counts_per_source(): void
    {
        $this->actingAs(User::factory()->create());
        \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'fx', 'subject_type' => 'currency', 'subject_key' => 'USD', 'metric' => 'fx_rate_eur',
            'period' => '2026-12-05', 'value' => 1.08, 'status' => 'ok', 'fetched_at' => now()]);

        $this->get('/admin/datenquellen')->assertOk()->assertSee('Gespeicherte Daten')->assertSee('1 Werte');
    }

    public function test_future_credentials_can_be_entered_before_the_collector_exists(): void
    {
        $this->actingAs(User::factory()->create());
        SourceStatus::syncWithConfig();

        \Livewire\Livewire::test(Datenquellen::class)
            ->assertTableActionVisible('credential', 'open_meteo')
            ->assertTableActionVisible('credential', 'anthropic')
            ->assertTableActionVisible('run', 'open_meteo')       // Zugang optional: Abruf auch ohne Key (kostenlos)
            ->assertTableActionHidden('run', 'anthropic');
    }
}
