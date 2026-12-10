<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_all_radars(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk()->assertSee('Steuerzentrale')->assertSee('Energie')->assertSee('Rohstoffe')->assertSee('Obst & Gemüse');
    }

    public function test_each_radar_has_its_own_overview_and_filtered_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/energie')->assertOk()->assertSee('Datenquellen')->assertSee('Was fehlt noch');
        $this->get('/admin/rohstoffe')->assertOk()->assertSee('Datenquellen');
        $this->get('/admin/datenquellen?radar=commodity')->assertOk()->assertSee('Weltbank');
        $this->get('/admin/datenquellen?radar=energy&ansicht=luecken')->assertOk()->assertSee('Gasspeicher');
        $this->get('/admin/ki-einschaetzung?radar=energy')->assertOk();
        $this->get('/admin/methodik?radar=commodity')->assertOk();
    }

    public function test_sidebar_has_a_group_per_radar(): void
    {
        $this->actingAs(User::factory()->create());
        $html = $this->get('/admin/energie')->assertOk()->getContent();
        foreach (['Plattform', 'Obst &amp; Gemüse', 'Energie', 'Rohstoffe', 'Verwaltung'] as $g) {
            $this->assertStringContainsString($g, $html);
        }
        $this->assertStringContainsString('datenquellen?radar=commodity', $html);
        $this->assertStringContainsString('methodik?radar=energy', $html);
    }

    public function test_shared_source_is_linked_to_all_radars(): void
    {
        foreach (array_keys(config('freshradar.sources')) as $k) {
            foreach (\App\Support\Radars::ofSource($k) as $r) {
                $this->assertContains($r, ['fresh', 'energy', 'commodity', 'logistics', 'supplier'], "$k");
            }
        }
        $this->assertContains('energy', \App\Support\Radars::ofSource('portwatch'));
    }

    public function test_customer_cannot_open_admin_pages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));
        $this->get('/admin/energie')->assertForbidden();
    }
}
