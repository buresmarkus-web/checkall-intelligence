<?php

namespace Tests\Feature\FreshRadar;

use App\Filament\Pages\KiEinschaetzung;
use App\Models\User;
use App\Modules\FreshRadar\Models\AiRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KiPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_page(): void
    {
        $this->get('/admin/ki-einschaetzung')->assertRedirect();
    }

    public function test_admin_sees_groups_budget_and_verified_items_with_label_and_source(): void
    {
        $this->actingAs(User::factory()->create());
        AiRun::create(['group' => 'beeren', 'function' => 'nachrichten', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 0.05, 'web_searches' => 2,
            'items' => [['title' => 'Streik', 'summary' => 'Lkw stehen.', 'url' => 'https://example.org/a', 'relevance' => 'Beeren betroffen', 'published' => '3. Dezember 2026']]]);
        AiRun::create(['group' => 'beeren', 'function' => 'achtung', 'model' => 'm', 'status' => 'error', 'started_at' => now(), 'message' => 'Kein Anthropic-Zugang hinterlegt']);

        $this->get('/admin/ki-einschaetzung')->assertOk()
            ->assertSee('Kein Anthropic-Zugang hinterlegt')
            ->assertSee('Beeren')
            ->assertSee('Streik')
            ->assertSee('https://example.org/a', false)
            ->assertSee('nicht im Score')
            ->assertSee('0,05 €');
    }

    public function test_start_button_without_key_shows_error_and_creates_error_row(): void
    {
        $this->actingAs(User::factory()->create());
        $this->artisan('freshradar:import-stammdaten');

        Livewire::test(KiEinschaetzung::class)->call('start', 'beeren', 'achtung');

        $this->assertSame('error', AiRun::first()->status);
    }

    public function test_run_all_works_through_the_queue_one_run_per_request(): void
    {
        $this->actingAs(User::factory()->create());
        $this->artisan('freshradar:import-stammdaten');

        $c = Livewire::test(KiEinschaetzung::class)->call('startAll')->assertSet('total', 34);
        for ($i = 0; $i < 34; $i++) {
            $c->call('runNext');
        }
        $c->assertSet('queue', []);
        $this->assertSame(34, AiRun::count());           // ohne Key: 34 Fehlerzeilen (Obst & Gemüse 18, Energie 7, Rohstoffe 3, Logistik 3, Lieferanten 3), kein Absturz
    }

    public function test_run_all_stops_when_budget_is_reached(): void
    {
        $this->actingAs(User::factory()->create());
        $this->artisan('freshradar:import-stammdaten');
        \App\Modules\FreshRadar\Services\Credentials::set('anthropic', 'sk-test');
        AiRun::create(['group' => 'beeren', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 11]);   // mehr als das Gesamtbudget (10 €)

        Livewire::test(KiEinschaetzung::class)->call('startAll')->call('runNext')->assertSet('queue', []);
        $this->assertSame('budget', AiRun::latest('id')->first()->status);
    }

    public function test_when_only_one_area_is_out_of_budget_the_other_areas_keep_running(): void
    {
        $this->actingAs(User::factory()->create());
        $this->artisan('freshradar:import-stammdaten');
        \App\Modules\FreshRadar\Services\Credentials::set('anthropic', 'sk-test');
        AiRun::create(['group' => 'beeren', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'cost_eur' => 3]);   // Obst & Gemüse über 2 €, Gesamt unter 6 €

        $c = Livewire::test(KiEinschaetzung::class)->call('startAll')->call('runNext');
        $left = $c->get('queue');
        $this->assertNotEmpty($left);
        $this->assertSame(['energy', 'commodity', 'logistics', 'supplier'], array_values(array_unique(array_map(fn ($j) => \App\Modules\FreshRadar\Ai\AiGroups::radar($j[0]), $left))));   // nur Obst & Gemüse entfällt
    }

    public function test_run_one_group_queues_three_runs(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(KiEinschaetzung::class)->call('startAll', 'beeren')->assertSet('total', 3);
    }
}
