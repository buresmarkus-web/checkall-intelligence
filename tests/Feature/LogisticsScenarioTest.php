<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsScenarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_scenario_shows_own_affected_routes_alternatives_and_gaps_only_for_the_owner(): void
    {
        Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => 'A7', 'metric' => 'traffic_counts', 'period' => 'p', 'value' => 1, 'status' => 'ok',
            'payload' => ['roadworks' => 5, 'closures' => 4, 'warnings' => 3], 'fetched_at' => now()]);
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        $o = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => ['road:A7', 'road:A9'], 'importance' => 'high']);
        LogisticsRoute::create(['user_id' => $o->id, 'name' => 'Fremde Linie', 'mode' => 'strasse', 'nodes' => ['road:A7'], 'importance' => 'low']);

        $this->actingAs($u)->get('/app/logistik/szenario')->assertOk()->assertSee('Angenommen')->assertDontSee('Fällt aus:');
        $r = $this->get('/app/logistik/szenario?knoten=road:A7')->assertOk();
        $r->assertSee('Fällt aus: A7')->assertSee('Nord-Süd')->assertSee('A9 (Datenlücke)')->assertSee('keine Empfehlung')->assertDontSee('Fremde Linie');
        $this->get('/app/logistik/szenario?knoten=road:A9')->assertSee('Datenlücke');
        $this->get('/app/logistik/szenario?knoten=road:A1')->assertSee('Keine Ihrer Strecken führt über diesen Knoten');
        $this->get('/app/logistik/szenario?knoten=unsinn')->assertOk()->assertDontSee('Fällt aus:');
    }

    public function test_scenario_needs_the_radar(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]))->get('/app/logistik/szenario')->assertRedirect();
    }
}
