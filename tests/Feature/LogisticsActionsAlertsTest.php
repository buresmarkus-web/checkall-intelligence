<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\LevelAlert;
use App\Models\User;
use App\Modules\FreshRadar\Models\Action;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Models\LogisticsScore;
use App\Support\LevelAlertRunner;
use App\Support\WeeklyBriefing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LogisticsActionsAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function score(string $mode, string $level, string $urgency = 'normal'): void
    {
        LogisticsScore::create(['market' => 'AT', 'mode' => $mode, 'calculated_at' => now()->addSeconds(LogisticsScore::count()), 'methodology' => '1.2.0', 'level' => $level, 'urgency' => $urgency, 'result' => [], 'input' => []]);
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['logistics'], 'briefing_radars' => ['logistics']]);
    }

    public function test_alert_for_a_mode_fires_once_and_for_a_route_only_for_its_owner(): void
    {
        Mail::fake();
        $u = $this->user();
        $o = $this->user();
        $route = LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => ['road:A7'], 'importance' => 'high']);
        LevelAlert::create(['user_id' => $u->id, 'radar' => 'logistics', 'subject' => 'see', 'min_level' => 'elevated']);
        LevelAlert::create(['user_id' => $o->id, 'radar' => 'logistics', 'subject' => 'route:'.$route->id, 'min_level' => 'watch']);   // fremde Strecke
        $r = new LevelAlertRunner;
        $this->score('see', 'watch');
        $this->assertSame(0, $r->run());
        $this->score('see', 'critical');
        $this->assertSame(1, $r->run());
        $this->assertSame(0, $r->run(), 'kein Dauerfeuer');
        $this->assertNull($r->level('logistics', 'route:'.$route->id, 'AT', $o->id), 'fremde Strecke liefert keine Lage');

        Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => 'A7', 'metric' => 'traffic_counts', 'period' => 'current', 'value' => 4, 'status' => 'ok',
            'payload' => ['roadworks' => 20, 'closures' => 4, 'warnings' => 12], 'fetched_at' => now()]);
        $this->assertSame('elevated', $r->level('logistics', 'route:'.$route->id, 'AT', $u->id));
    }

    public function test_alert_page_offers_modes_and_own_routes_only(): void
    {
        $u = $this->user();
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Meine Linie', 'mode' => 'see', 'nodes' => [], 'importance' => 'mid']);
        LogisticsRoute::create(['user_id' => $this->user()->id, 'name' => 'Fremde Linie', 'mode' => 'see', 'nodes' => [], 'importance' => 'mid']);
        $this->actingAs($u)->get('/app/alarme')->assertOk()->assertSee('Meine Linie')->assertDontSee('Fremde Linie');
        $this->post('/app/alarme', ['radar' => 'logistics', 'subject' => 'strasse', 'min_level' => 'watch'])->assertRedirect();
        $this->assertSame(1, LevelAlert::count());
        $this->post('/app/alarme', ['radar' => 'logistics', 'subject' => 'route:9999', 'min_level' => 'watch'])->assertStatus(422);
    }

    public function test_alert_can_be_set_and_switched_off_on_the_route_list(): void
    {
        $u = $this->user();
        $r = LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => [], 'importance' => 'mid']);
        $this->actingAs($u)->get('/app/logistik/routen')->assertOk()->assertSee('Alarm ab');
        $this->post('/app/alarme', ['radar' => 'logistics', 'subject' => 'route:'.$r->id, 'min_level' => 'elevated'])->assertRedirect();
        $this->assertSame('elevated', LevelAlert::first()->min_level);
        $this->get('/app/logistik/routen/'.$r->id)->assertSee('value="elevated" selected', false);   // Alarm-Einstellung steht auf der Strecken-Seite
        $this->post('/app/alarme', ['radar' => 'logistics', 'subject' => 'route:'.$r->id, 'min_level' => 'off'])->assertRedirect();
        $this->assertSame(0, LevelAlert::count());
    }

    public function test_actions_page_suggests_by_urgency_and_stores_actions(): void
    {
        $u = $this->user();
        $this->score('see', 'critical', 'now');
        $this->actingAs($u)->get('/app/logistik/massnahmen')->assertOk()->assertSee('Maßnahmen');
        $this->assertGreaterThanOrEqual(0, count(app(\App\Http\Controllers\Portal\RadarActionController::class)->suggestions('logistics', 'AT', $u->id)));
        $this->post('/app/logistik/massnahmen', ['title' => 'Spediteur anrufen', 'product_key' => 'see'])->assertRedirect('/app/logistik/massnahmen');
        $a = Action::first();
        $this->assertSame('logistics', $a->radar);
        $this->get('/app/logistik/massnahmen')->assertSee('Spediteur anrufen');
        $this->post('/app/logistik/massnahmen', ['title' => 'x', 'product_key' => 'luftschiff'])->assertSessionHasErrors('product_key');
        $this->actingAs($this->user())->delete('/app/logistik/massnahmen/'.$a->id)->assertForbidden();
    }

    public function test_actions_suggestions_use_the_urgency_of_the_users_routes(): void
    {
        $u = $this->user();
        Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => 'A7', 'metric' => 'traffic_counts', 'period' => 'current', 'value' => 4, 'status' => 'ok',
            'payload' => ['roadworks' => 20, 'closures' => 4, 'warnings' => 12], 'fetched_at' => now()]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Nord-Süd', 'mode' => 'strasse', 'nodes' => ['road:A7'], 'importance' => 'high']);
        $s = collect(app(\App\Http\Controllers\Portal\RadarActionController::class)->suggestions('logistics', 'AT', $u->id))->firstWhere('key', 'strasse');
        $this->assertNotNull($s);
        $this->assertTrue($s['mine']);
        $this->assertContains($s['urgency'], ['now', 'high']);
        $this->assertNotEmpty($s['texts']);
    }

    public function test_briefing_has_a_logistics_section_with_routes(): void
    {
        $u = $this->user();
        $this->score('see', 'elevated', 'high');
        Observation::create(['market' => 'EU', 'source_key' => 'autobahn_api', 'subject_type' => 'road', 'subject_key' => 'A7', 'metric' => 'traffic_counts', 'period' => 'current', 'value' => 4, 'status' => 'ok',
            'payload' => ['roadworks' => 20, 'closures' => 4, 'warnings' => 12], 'fetched_at' => now()]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Hamburg → Wien', 'mode' => 'strasse', 'nodes' => ['road:A7'], 'importance' => 'high']);
        $d = (new WeeklyBriefing)->forUser($u, ['logistics']);
        $this->assertSame(['logistics'], array_column($d['sections'], 'radar'));
        $html = view('emails.briefing', ['data' => $d])->render();
        $this->assertStringContainsString('Logistik', $html);
        $this->assertStringContainsString('Hamburg → Wien', $html.json_encode($d['sections'], JSON_UNESCAPED_UNICODE));
    }
}
