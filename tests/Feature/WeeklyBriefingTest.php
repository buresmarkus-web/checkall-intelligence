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
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity'], 'briefing_radars' => ['energy', 'commodity']]);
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
        User::factory()->create(['role' => 'user', 'radars' => ['energy'], 'briefing_radars' => ['energy']]);
        User::factory()->create(['role' => 'user', 'radars' => ['energy'], 'briefing_radars' => []]);

        config(['freshradar.briefing.enabled' => false]);
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertNothingSent();

        config(['freshradar.briefing.enabled' => true]);
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertSent(BriefingMail::class, 1);
    }

    public function test_customer_chooses_radars_for_the_briefing_and_only_visible_after_release(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity']]);
        $this->actingAs($u);
        config(['freshradar.briefing.enabled' => false]);
        $this->get('/app/alarme')->assertOk()->assertDontSee('Wählen Sie, für welche Bereiche');
        config(['freshradar.briefing.enabled' => true]);
        $this->get('/app/alarme')->assertOk()->assertSee('Wählen Sie, für welche Bereiche');
        $this->post('/app/alarme/briefing', ['radars' => ['energy', 'fresh']])->assertRedirect();   // „fresh“ ist nicht freigeschaltet → wird verworfen
        $this->assertSame(['energy'], $u->fresh()->briefingRadars());
        $this->post('/app/alarme/briefing', [])->assertRedirect();
        $this->assertSame([], $u->fresh()->briefingRadars());
    }

    public function test_briefing_contains_only_chosen_radars(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity'], 'briefing_radars' => ['commodity', 'fresh']]);
        $this->assertSame(['commodity'], array_column((new WeeklyBriefing)->forUser($u)['sections'], 'radar'));
    }

    public function test_admin_can_set_the_briefing_radars_of_a_user(): void
    {
        $this->actingAs(User::factory()->create());
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity']]);
        \Livewire\Livewire::test(\App\Filament\Resources\Users\Pages\EditUser::class, ['record' => $u->getRouteKey()])
            ->fillForm(['briefing_radars' => ['energy']])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['energy'], $u->fresh()->briefingRadars());
    }

    public function test_sample_can_be_sent_to_an_address_even_without_release_and_is_marked(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp', 'freshradar.briefing.enabled' => false]);
        $this->artisan('freshradar:briefing', ['--beispiel-an' => 'muster@example.org'])->assertSuccessful();
        Mail::assertSent(BriefingMail::class, fn ($m) => $m->hasTo('muster@example.org') && $m->data['sample'] === true && str_starts_with($m->envelope()->subject, '[Muster]'));
        $this->artisan('freshradar:briefing', ['--beispiel-an' => 'kaputt'])->assertFailed();
    }

    public function test_admin_switch_overrides_the_default_and_page_works(): void
    {
        config(['freshradar.briefing.enabled' => true]);
        $this->assertTrue(\App\Models\PlatformSetting::briefingEnabled());
        $this->actingAs(User::factory()->create());
        $this->get('/admin/wochenbriefing')->assertOk()->assertSee('Versand eingeschaltet')->assertSee('Wer bekommt es?');
        \Livewire\Livewire::test(\App\Filament\Pages\Wochenbriefing::class)->call('toggle');
        $this->assertFalse(\App\Models\PlatformSetting::briefingEnabled());
        Mail::fake();
        User::factory()->create(['role' => 'user', 'radars' => ['energy'], 'briefing_radars' => ['energy']]);
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_default_is_on_but_nobody_gets_it_without_their_own_choice(): void
    {
        Mail::fake();
        config(['freshradar.briefing.enabled' => true]);
        User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity']]);   // nichts aktiviert
        $this->artisan('freshradar:briefing')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_send_now_goes_only_to_that_account_with_real_data_and_all_its_radars(): void
    {
        Mail::fake();
        $u = User::factory()->create(['email' => 'mb@example.org', 'role' => 'user', 'radars' => ['energy', 'commodity']]);
        EnergyScore::create(['market' => 'AT', 'carrier' => 'gas', 'calculated_at' => now(), 'methodology' => '1.2.0', 'level' => 'elevated', 'urgency' => 'high', 'result' => [], 'input' => []]);
        $this->artisan('freshradar:briefing', ['--jetzt' => 'mb@example.org'])->assertSuccessful();
        Mail::assertSent(BriefingMail::class, fn ($m) => $m->hasTo('mb@example.org') && $m->data['sample'] === false && array_column($m->data['sections'], 'radar') === ['energy', 'commodity']);
        Mail::assertSent(BriefingMail::class, 1);
        $this->artisan('freshradar:briefing', ['--jetzt' => 'gibt-es-nicht@example.org'])->assertFailed();
    }

    public function test_migration_activates_briefing_for_admins_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $chosen = User::factory()->create(['role' => 'admin', 'briefing_radars' => ['energy']]);
        $customer = User::factory()->create(['role' => 'user', 'radars' => ['energy']]);
        (require base_path('database/migrations/2026_12_19_110000_activate_briefing_for_admins.php'))->up();
        $this->assertSame(['fresh', 'energy', 'commodity'], $admin->fresh()->briefingRadars());
        $this->assertSame(['energy'], $chosen->fresh()->briefingRadars(), 'eigene Auswahl bleibt');
        $this->assertSame([], $customer->fresh()->briefingRadars(), 'Kunden aktivieren selbst');
    }
}
