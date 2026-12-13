<?php

namespace Tests\Feature;

use App\Mail\BriefingMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BriefingMarketsTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $o = []): User
    {
        return User::factory()->create($o + ['role' => 'user', 'active' => true, 'radars' => ['fresh'], 'markets' => ['AT', 'DE', 'CH'], 'default_market' => 'AT', 'briefing_radars' => ['fresh']]);
    }

    public function test_without_choice_only_first_market_gets_one_mail(): void
    {
        Mail::fake();
        $this->user();
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertSent(BriefingMail::class, 1);
    }

    public function test_one_mail_per_chosen_market_with_market_in_subject(): void
    {
        Mail::fake();
        $this->user(['briefing_markets' => ['AT', 'DE']]);
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertSent(BriefingMail::class, 2);
        Mail::assertSent(BriefingMail::class, fn ($m) => $m->data['market'] === 'DE' && str_contains($m->envelope()->subject, 'Deutschland'));
    }

    public function test_choice_is_limited_to_own_markets_and_saved_from_alerts_page(): void
    {
        $u = $this->user(['markets' => ['AT', 'DE']]);
        $this->actingAs($u)->post('/app/alarme/briefing', ['radars' => ['fresh'], 'markets_sent' => 1, 'markets' => ['DE', 'CH']])->assertRedirect();
        $this->assertSame(['DE'], $u->fresh()->briefingMarkets());
        $this->actingAs($u)->get('/app/alarme')->assertOk()->assertSee('eigene E-Mail');
        $this->actingAs($u)->post('/app/alarme/briefing', ['radars' => ['fresh']]);   // ohne Marktfeld bleibt die Auswahl
        $this->assertSame(['DE'], $u->fresh()->briefingMarkets());
    }
}
