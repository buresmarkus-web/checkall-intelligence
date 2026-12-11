<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Risk\LogisticsEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function mode(string $level, string $name = 'Straße (Lkw)'): array
    {
        return ['level' => $level, 'headline' => 'Test-Überschrift', 'name' => $name];
    }

    private function engine(): LogisticsEngine
    {
        return new LogisticsEngine(config('logisticsradar_methodik'));
    }

    public function test_route_level_is_the_worst_of_mode_and_nodes_and_never_calm_without_data(): void
    {
        $e = $this->engine();
        $r = $e->route($this->mode('stable'), [['name' => 'A7', 'status' => 'ok', 'text' => ''], ['name' => 'A9', 'status' => 'high', 'text' => '3 Sperrungen']], 'high');
        $this->assertSame('elevated', $r['level']);
        $this->assertSame('high', $r['urgency']);   // erhöht × hohe Wichtigkeit
        $this->assertSame(['A9: 3 Sperrungen'], $r['reasons']);

        $r = $e->route($this->mode('watch'), [['name' => 'A7', 'status' => 'ok', 'text' => '']], 'low');
        $this->assertSame('watch', $r['level'], 'die Lage des Verkehrsträgers zählt mit');
        $this->assertSame('normal', $r['urgency']);

        $r = $e->route($this->mode('unclear'), [['name' => 'Kaub', 'status' => 'gap', 'text' => '']], 'mid');
        $this->assertSame('unclear', $r['level'], 'alles ohne Daten: Unklar, nie Entwarnung');
        $this->assertSame(['Kaub'], $r['gaps']);
        $this->assertSame('data', $r['urgency']);

        $r = $e->route($this->mode('unclear'), [['name' => 'Hamburg', 'status' => 'ok', 'text' => ''], ['name' => 'Genua', 'status' => 'gap', 'text' => '']], 'mid');
        $this->assertSame('stable', $r['level']);
        $this->assertSame(['Genua'], $r['gaps'], 'Lücke wird genannt, nicht als in Ordnung verbucht');
    }

    public function test_user_creates_updates_and_deletes_only_own_routes(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        $o = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        $this->actingAs($u);
        $this->get('/app/logistik/routen')->assertOk()->assertSee('Noch keine Strecke')->assertSee('Autobahnen')->assertSee('Pegel');

        $this->post('/app/logistik/routen', ['name' => 'Hamburg → Wien', 'mode' => 'strasse', 'importance' => 'high', 'from_country' => 'DE', 'to_country' => 'AT', 'nodes' => ['road:A7', 'road:A9']])->assertRedirect('/app/logistik/routen');
        $r = LogisticsRoute::first();
        $this->assertSame(['road:A7', 'road:A9'], $r->nodes);
        $this->assertSame('high', $r->importance);

        $this->post('/app/logistik/routen', ['name' => 'Falsch', 'mode' => 'strasse', 'importance' => 'mid', 'from_country' => 'DE', 'to_country' => 'AT', 'nodes' => ['gauge:RHEIN|KAUB']])->assertSessionHasErrors('nodes.0');   // Knoten passt nicht zum Verkehrsträger
        $this->post('/app/logistik/routen', ['name' => '', 'mode' => 'strasse', 'importance' => 'mid'])->assertSessionHasErrors(['from_country', 'to_country']);   // Start und Ziel sind Pflicht, der Name nicht
        $this->assertSame(1, LogisticsRoute::count());

        $this->post('/app/logistik/routen/'.$r->id, ['importance' => 'low'])->assertRedirect();
        $this->assertSame('low', $r->fresh()->importance);
        $this->actingAs($o)->delete('/app/logistik/routen/'.$r->id)->assertForbidden();
        $this->post('/app/logistik/routen/'.$r->id, ['importance' => 'high'])->assertForbidden();
        $this->actingAs($u)->delete('/app/logistik/routen/'.$r->id)->assertRedirect();
        $this->assertSame(0, LogisticsRoute::count());
    }

    public function test_routes_show_level_action_and_named_gaps_on_both_pages(): void
    {
        Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => 'A7', 'metric' => 'traffic_counts', 'period' => 'current', 'value' => 4, 'status' => 'ok',
            'payload' => ['roadworks' => 20, 'closures' => 4, 'warnings' => 12], 'fetched_at' => now()]);
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => ['road:A7', 'road:A9'], 'importance' => 'high']);
        $this->actingAs($u);
        foreach (['/app/logistik', '/app/logistik/routen'] as $url) {
            $this->get($url)->assertOk()->assertSee('Nord-Süd')->assertSee('Erhöht')->assertSee('Hohe Aufmerksamkeit')->assertSee('A7: 4 Streckensperrungen')->assertSee('Ohne Daten: A9');
        }
    }

    public function test_other_users_routes_are_never_shown_and_radar_access_is_required(): void
    {
        $o = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        LogisticsRoute::create(['user_id' => $o->id, 'name' => 'Geheime Strecke', 'mode' => 'see', 'nodes' => [], 'importance' => 'mid']);
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['logistics']]))->get('/app/logistik/routen')->assertOk()->assertDontSee('Geheime Strecke');
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]))->get('/app/logistik/routen')->assertRedirect();
    }

    public function test_runner_keeps_one_level_per_route_and_day_and_series_shows_gaps(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        $r = LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => ['road:A7'], 'importance' => 'high']);
        app(\App\Modules\LogisticsRadar\Services\LogisticsScoreRunner::class)->run();
        app(\App\Modules\LogisticsRadar\Services\LogisticsScoreRunner::class)->run();
        $this->assertSame(1, \App\Modules\LogisticsRadar\Models\LogisticsRouteLevel::count());
        $series = app(\App\Modules\LogisticsRadar\Services\LogisticsTrend::class)->routeSeries([$r->id], 30);
        $this->assertCount(30, $series[$r->id]);
        $this->assertNull($series[$r->id][29], '„Unklar“ bleibt eine Lücke im Verlauf');
        $modes = app(\App\Modules\LogisticsRadar\Services\LogisticsTrend::class)->modeSeries('AT', 30);
        $this->assertArrayHasKey('strasse', $modes);
        $this->assertCount(30, $modes['strasse']);
        $this->actingAs($u)->get('/app/logistik')->assertOk();
        $this->get('/app/logistik/routen')->assertOk()->assertSee('Verlauf');
        $u->delete();
        $this->assertSame(0, \App\Modules\LogisticsRadar\Models\LogisticsRouteLevel::count(), 'Verlauf wird mit der Strecke gelöscht');
    }
}
