<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_one_line_per_released_radar_with_the_most_important_items(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'logistics']]);
        $r = $this->actingAs($u)->get('/app')->assertOk()->assertSee('Gesamtlage')->assertSee('Energie')->assertSee('Logistik');
        $r->assertSee('Noch keine Bewertung möglich (Datenlücke)');   // ohne Messwerte: Lücke statt Ruhe
        $r->assertDontSee('Rohstoffe</a></strong>', false);
        $r->assertSee('Datenlücke');
    }

    public function test_overview_survives_a_real_cache_store_twice(): void
    {
        config(['cache.default' => 'file']);   // der Cache holt Objekte (z. B. Carbon) nicht zurück – nur einfache Werte dürfen gespeichert sein
        \Illuminate\Support\Facades\Cache::flush();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'logistics']]);
        $this->actingAs($u)->get('/app')->assertOk();
        $this->get('/app')->assertOk()->assertSee('Gesamtlage');
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_home_without_released_radar_has_no_overview(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => []]))->get('/app')->assertOk()->assertDontSee('Gesamtlage');
    }
}
