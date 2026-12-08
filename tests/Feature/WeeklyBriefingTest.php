<?php

namespace Tests\Feature;

use App\Mail\BriefingMail;
use App\Models\User;
use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Support\WeeklyBriefing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklyBriefingTest extends TestCase
{
    use RefreshDatabase;

    public function test_briefing_covers_exactly_the_radars_of_the_account_and_shows_only_real_data(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity']]);
        EnergyScore::create(['market' => 'AT', 'carrier' => 'gas', 'calculated_at' => now(), 'methodology' => '1.2.0', 'level' => 'elevated', 'urgency' => 'high', 'result' => [], 'input' => []]);
        $d = (new WeeklyBriefing)->forUser($u);

        $this->assertSame(['energy', 'commodity'], array_column($d['sections'], 'radar'));
        $html = view('emails.briefing', ['data' => $d])->render();
        $this->assertStringContainsString('Energie', $html);
        $this->assertStringContainsString('Rohstoffe', $html);
        $this->assertStringNotContainsString('Obst & Gemüse', $html);
        $this->assertStringNotContainsString('Beispieldarstellung', $html);
        $this->assertStringContainsString('keine Prognose', $html);
    }

    public function test_sample_is_marked_as_example(): void
    {
        $html = view('emails.briefing', ['data' => WeeklyBriefing::sample()])->render();
        $this->assertStringContainsString('Beispieldarstellung', $html);
    }

    public function test_nothing_is_sent_without_release_and_only_to_opted_in_users(): void
    {
        Mail::fake();
        User::factory()->create(['role' => 'user', 'radars' => ['energy'], 'briefing' => true]);
        User::factory()->create(['role' => 'user', 'radars' => ['energy'], 'briefing' => false]);

        config(['freshradar.briefing.enabled' => false]);
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertNothingSent();

        config(['freshradar.briefing.enabled' => true]);
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertSent(BriefingMail::class, 1);
    }

    public function test_opt_in_switch_only_visible_after_release(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy']]);
        $this->actingAs($u);
        config(['freshradar.briefing.enabled' => false]);
        $this->get('/app/alarme')->assertOk()->assertDontSee('Wochenbriefing erhalten');
        config(['freshradar.briefing.enabled' => true]);
        $this->get('/app/alarme')->assertOk()->assertSee('Wochenbriefing erhalten');
        $this->post('/app/alarme/briefing', ['briefing' => '1'])->assertRedirect();
        $this->assertTrue($u->fresh()->briefing);
    }
}
