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
}
