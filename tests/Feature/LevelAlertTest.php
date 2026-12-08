<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\LevelAlert;
use App\Models\User;
use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Support\LevelAlertRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LevelAlertTest extends TestCase
{
    use RefreshDatabase;

    private function score(string $level): void
    {
        EnergyScore::create(['market' => 'AT', 'carrier' => 'gas', 'calculated_at' => now()->addSeconds(EnergyScore::count()), 'methodology' => '1.2.0', 'level' => $level, 'urgency' => 'normal', 'result' => [], 'input' => []]);
    }

    public function test_alert_fires_once_and_rearms_after_level_dropped(): void
    {
        Mail::fake();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy']]);
        LevelAlert::create(['user_id' => $u->id, 'radar' => 'energy', 'subject' => 'gas', 'min_level' => 'elevated']);
        $r = new LevelAlertRunner;

        $this->score('watch');
        $this->assertSame(0, $r->run());
        $this->score('elevated');
        $this->assertSame(1, $r->run());
        $this->score('critical');
        $this->assertSame(0, $r->run(), 'kein Dauerfeuer');
        $this->score('unclear');
        $this->assertSame(0, $r->run());
        $this->assertFalse(LevelAlert::first()->armed, '„Unklar“ macht nicht wieder scharf');
        $this->score('stable');
        $r->run();
        $this->assertTrue(LevelAlert::first()->armed);
        $this->score('critical');
        $this->assertSame(1, $r->run());
        Mail::assertSent(SimpleMail::class, 2);
    }

    public function test_no_mail_without_radar_access_or_without_scores(): void
    {
        Mail::fake();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['fresh']]);
        LevelAlert::create(['user_id' => $u->id, 'radar' => 'energy', 'subject' => 'gas', 'min_level' => 'watch']);
        $this->score('critical');
        $this->assertSame(0, (new LevelAlertRunner)->run());
        $u->update(['radars' => ['energy']]);
        EnergyScore::query()->delete();
        $this->assertSame(0, (new LevelAlertRunner)->run(), 'ohne Berechnung kein Alarm');
        Mail::assertNothingSent();
    }

    public function test_page_creates_and_deletes_only_own_alerts_for_allowed_radars(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy']]);
        $o = User::factory()->create(['role' => 'user', 'radars' => ['energy']]);
        $this->actingAs($u);
        $this->get('/app/alarme')->assertOk()->assertSee('Meine Alarme')->assertSee('Monatswerte');
        $this->post('/app/alarme', ['radar' => 'energy', 'subject' => 'gas', 'min_level' => 'elevated'])->assertRedirect();
        $this->post('/app/alarme', ['radar' => 'energy', 'subject' => 'gas', 'min_level' => 'critical']);   // gleicher Eintrag: ersetzt
        $this->assertSame(1, LevelAlert::count());
        $this->assertSame('critical', LevelAlert::first()->min_level);
        $this->post('/app/alarme', ['radar' => 'commodity', 'subject' => 'kupfer', 'min_level' => 'watch'])->assertForbidden();   // Radar nicht freigeschaltet
        $this->post('/app/alarme', ['radar' => 'energy', 'subject' => 'kupfer', 'min_level' => 'watch'])->assertStatus(422);
        $this->post('/app/alarme', ['radar' => 'energy', 'subject' => 'gas', 'min_level' => 'stable'])->assertSessionHasErrors();
        $a = LevelAlert::first();
        $this->actingAs($o)->delete('/app/alarme/'.$a->id)->assertForbidden();
        $this->actingAs($u)->delete('/app/alarme/'.$a->id)->assertRedirect();
        $this->assertSame(0, LevelAlert::count());
    }
}
