<?php

namespace Tests\Feature;

use App\Filament\Resources\AccessRequests\AccessRequestResource;
use App\Filament\Resources\AccessRequests\Pages\ListAccessRequests;
use App\Mail\SimpleMail;
use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

class AccessAndPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $over = []): array
    {
        return $over + ['name' => 'Eva Muster', 'company' => 'Muster GmbH', 'email' => 'Eva@Example.org', 'interest' => 'Obst & Gemüse', 'consent' => '1', 'website' => '',
            'ts' => Crypt::encryptString((string) (time() - 30))];
    }

    public function test_request_is_stored_notifies_the_configured_mailbox_and_confirms_without_showing_the_address(): void
    {
        Mail::fake();
        config(['freshradar.access.notify_to' => 'postfach@example.test']);

        $this->post('/zugang-anfragen', $this->form())->assertRedirect(route('portal').'?angefragt=1#zugang');

        $r = AccessRequest::first();
        $this->assertSame('eva@example.org', $r->email);
        $this->assertSame('new', $r->status);
        $this->assertSame('sent', $r->mail_status);
        $this->assertNotNull($r->consent_at);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('postfach@example.test') && $m->hasReplyTo('eva@example.org'));
        Mail::assertSent(SimpleMail::class, function ($m) {                                  // Eingangsbestätigung
            if (! $m->hasTo('eva@example.org')) {
                return false;
            }
            $html = $m->render();

            return str_contains($html, 'wird jetzt bearbeitet') && str_contains($html, 'So geht es weiter') && str_contains($html, 'Muster GmbH')
                && ! str_contains($html, 'postfach@example.test');                           // Postfach steht nicht im Text
        });

        $page = $this->get('/?angefragt=1')->assertOk()->assertSee('Ihre Anfrage ist eingegangen')->getContent();
        $this->assertStringNotContainsString('postfach@example.test', $page);                // Empfängeradresse nie auf der Seite
    }

    public function test_request_without_configured_mailbox_is_still_saved_and_flagged(): void
    {
        Mail::fake();
        config(['freshradar.access.notify_to' => null]);
        $this->post('/zugang-anfragen', $this->form())->assertRedirect();
        $this->assertSame('not_configured', AccessRequest::first()->mail_status);
    }

    public function test_active_admins_are_notified_even_without_a_configured_mailbox_and_it_can_be_switched_off(): void
    {
        Mail::fake();
        config(['freshradar.access.notify_to' => null]);
        $admin = \App\Models\User::factory()->create(['role' => 'admin', 'active' => true]);
        $off = \App\Models\User::factory()->create(['role' => 'admin', 'active' => false]);
        $this->post('/zugang-anfragen', $this->form())->assertRedirect();
        $this->assertSame('sent', AccessRequest::first()->mail_status);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo($admin->email) && ! $m->hasTo($off->email) && $m->hasReplyTo('eva@example.org'));

        Mail::fake();
        AccessRequest::query()->delete();
        config(['freshradar.access.notify_admins' => false]);
        $this->post('/zugang-anfragen', $this->form())->assertRedirect();
        $this->assertSame('not_configured', AccessRequest::first()->mail_status);
    }

    public function test_mail_failure_does_not_lose_the_request(): void
    {
        config(['freshradar.access.notify_to' => 'postfach@example.test']);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $this->post('/zugang-anfragen', $this->form())->assertRedirect();
        $this->assertSame('failed', AccessRequest::first()->mail_status);
    }

    public function test_spam_protection_honeypot_timing_consent_and_duplicates(): void
    {
        Mail::fake();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);   // Begrenzung wird separat getestet
        $this->post('/zugang-anfragen', $this->form(['website' => 'http://spam']))->assertSessionHasErrors('website');
        $this->post('/zugang-anfragen', $this->form(['ts' => Crypt::encryptString((string) time())]))->assertSessionHasErrors('name');            // zu schnell
        $this->post('/zugang-anfragen', $this->form(['ts' => Crypt::encryptString((string) (time() - 9000))]))->assertSessionHasErrors('name');    // zu alt
        $this->post('/zugang-anfragen', $this->form(['ts' => 'kaputt']))->assertSessionHasErrors('name');
        $this->post('/zugang-anfragen', $this->form(['consent' => null]))->assertSessionHasErrors('consent');
        $this->post('/zugang-anfragen', $this->form(['email' => 'keine-mail']))->assertSessionHasErrors('email');
        $this->assertSame(0, AccessRequest::count());

        $this->post('/zugang-anfragen', $this->form());
        $this->post('/zugang-anfragen', $this->form())->assertRedirect();                       // gleiche Antwort, keine zweite Zeile
        $this->assertSame(1, AccessRequest::count());
    }

    public function test_request_is_rate_limited_per_sender(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/zugang-anfragen', $this->form(['email' => "a$i@example.org"]));
        }
        $this->post('/zugang-anfragen', $this->form(['email' => 'a9@example.org']))->assertStatus(429);
    }

    public function test_admin_approves_request_creates_user_and_sends_invitation_without_setting_a_password(): void
    {
        Mail::fake();
        $r = AccessRequest::create(['name' => 'Eva Muster', 'email' => 'eva@example.org', 'consent_at' => now(), 'status' => 'new']);
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(ListAccessRequests::class)->callTableAction('approve', $r, ['role' => 'user'])->assertHasNoTableActionErrors();

        $u = User::where('email', 'eva@example.org')->first();
        $this->assertSame('user', $u->role);
        $this->assertTrue($u->active);
        $this->assertSame('approved', $r->fresh()->status);
        $this->assertSame($u->id, $r->fresh()->user_id);
        $this->assertSame($admin->id, $r->fresh()->handled_by);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('eva@example.org') && str_contains($m->actionUrl, '/passwort/zuruecksetzen/') && str_contains($m->actionUrl, 'einladung=1')
            && str_contains($m->render(), 'Der Link ist 3 Tage gültig, bis') && str_contains($m->render(), 'In drei Schritten zum Start'));

        // Einladung einlösen: Person legt Passwort selbst fest, danach Anmeldung möglich
        preg_match('#/passwort/zuruecksetzen/([^?]+)#', $this->mailedUrl($u), $m);
        $this->post('/passwort/zuruecksetzen', ['token' => $m[1], 'email' => 'eva@example.org', 'einladung' => 1, 'password' => 'mein-neues-pw-1', 'password_confirmation' => 'mein-neues-pw-1'])->assertRedirect('/anmelden');
        $this->assertTrue(Hash::check('mein-neues-pw-1', $u->fresh()->password));
        $this->post('/anmelden', ['email' => 'eva@example.org', 'password' => 'mein-neues-pw-1'])->assertRedirect();
    }

    private function mailedUrl(User $u): string
    {
        $token = Password::broker('invitations')->createToken($u);

        return route('password.reset', ['token' => $token, 'email' => $u->email, 'einladung' => 1]);
    }

    public function test_approval_refuses_existing_email_and_rejection_sends_no_mail(): void
    {
        Mail::fake();
        User::factory()->member()->create(['email' => 'eva@example.org']);
        $r = AccessRequest::create(['name' => 'Eva', 'email' => 'eva@example.org', 'consent_at' => now()]);
        $o = AccessRequest::create(['name' => 'Otto', 'email' => 'otto@example.org', 'consent_at' => now()]);
        $this->actingAs(User::factory()->create());

        Livewire::test(ListAccessRequests::class)->callTableAction('approve', $r, ['role' => 'user']);
        $this->assertSame('new', $r->fresh()->status);
        $this->assertSame(1, User::where('email', 'eva@example.org')->count());

        Livewire::test(ListAccessRequests::class)->callTableAction('reject', $o, ['note' => 'kein Bedarf']);
        $this->assertSame('rejected', $o->fresh()->status);
        $this->assertSame('kein Bedarf', $o->fresh()->note);
        Mail::assertNothingSent();
    }

    public function test_only_admins_see_requests(): void
    {
        $this->actingAs(User::factory()->member()->create());
        $this->get('/admin/access-requests')->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->get('/admin/access-requests')->assertOk()->assertSee('Zugangsanfragen');
    }

    public function test_forgot_password_gives_the_same_answer_for_known_unknown_and_blocked_accounts(): void
    {
        Mail::fake();
        User::factory()->member()->create(['email' => 'a@example.org']);
        User::factory()->member()->create(['email' => 'b@example.org', 'active' => false]);

        $msg = 'Wenn zu dieser Adresse ein Konto besteht';
        $this->post('/passwort-vergessen', ['email' => 'a@example.org'])->assertSessionHas('status', fn ($s) => str_contains($s, $msg));
        $this->post('/passwort-vergessen', ['email' => 'x@example.org'])->assertSessionHas('status', fn ($s) => str_contains($s, $msg));
        $this->post('/passwort-vergessen', ['email' => 'b@example.org'])->assertSessionHas('status', fn ($s) => str_contains($s, $msg));
        Mail::assertSent(SimpleMail::class, 1);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('a@example.org') && str_contains($m->actionUrl, '/passwort/zuruecksetzen/'));
    }

    public function test_reset_with_valid_token_works_and_with_bad_token_or_short_password_fails(): void
    {
        $u = User::factory()->member()->create(['email' => 'a@example.org', 'password' => 'altes-passwort-1']);
        $token = Password::broker('users')->createToken($u);

        $this->post('/passwort/zuruecksetzen', ['token' => 'falsch', 'email' => 'a@example.org', 'password' => 'neues-passwort-1', 'password_confirmation' => 'neues-passwort-1'])->assertSessionHasErrors('email');
        $this->post('/passwort/zuruecksetzen', ['token' => $token, 'email' => 'a@example.org', 'password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('altes-passwort-1', $u->fresh()->password));

        $this->post('/passwort/zuruecksetzen', ['token' => $token, 'email' => 'a@example.org', 'password' => 'neues-passwort-1', 'password_confirmation' => 'neues-passwort-1'])->assertRedirect('/anmelden');
        $this->assertTrue(Hash::check('neues-passwort-1', $u->fresh()->password));
        $this->post('/passwort/zuruecksetzen', ['token' => $token, 'email' => 'a@example.org', 'password' => 'nochmal-neu-123', 'password_confirmation' => 'nochmal-neu-123'])->assertSessionHasErrors('email');   // Token nur einmal gültig
    }

    public function test_invitation_token_lives_longer_than_a_reset_token(): void
    {
        $this->assertSame(4320, config('auth.passwords.invitations.expire'));
        $this->assertSame(60, config('auth.passwords.users.expire'));
    }

    public function test_logged_in_user_changes_password_with_current_password_check(): void
    {
        $u = User::factory()->member()->create(['password' => 'altes-passwort-1']);
        $this->actingAs($u)->get('/app/konto')->assertOk()->assertSee('Passwort ändern');

        $this->post('/app/konto/passwort', ['current_password' => 'falsch', 'password' => 'neues-passwort-1', 'password_confirmation' => 'neues-passwort-1'])->assertSessionHasErrors('current_password');
        $this->post('/app/konto/passwort', ['current_password' => 'altes-passwort-1', 'password' => 'altes-passwort-1', 'password_confirmation' => 'altes-passwort-1'])->assertSessionHasErrors('password');
        $this->post('/app/konto/passwort', ['current_password' => 'altes-passwort-1', 'password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('altes-passwort-1', $u->fresh()->password));

        $this->post('/app/konto/passwort', ['current_password' => 'altes-passwort-1', 'password' => 'neues-passwort-1', 'password_confirmation' => 'neues-passwort-1'])->assertSessionHas('status');
        $this->assertTrue(Hash::check('neues-passwort-1', $u->fresh()->password));
    }

    public function test_login_page_links_to_reset_and_request_and_admin_panel_has_password_reset(): void
    {
        $this->get('/anmelden')->assertOk()->assertSee('Passwort vergessen?')->assertSee('Zugang anfragen');
        $this->get('/passwort-vergessen')->assertOk()->assertSee('Link senden');
        $this->get('/admin/login')->assertOk()->assertSee('Passwort vergessen', false);
    }
}
