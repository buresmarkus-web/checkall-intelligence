<?php

namespace Tests\Feature;

use App\Filament\Resources\AccessRequests\Pages\ListAccessRequests;
use App\Mail\SimpleMail;
use App\Models\AccessRequest;
use App\Models\User;
use App\Modules\FreshRadar\Services\EnvWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class MailSetupTest extends TestCase
{
    use RefreshDatabase;

    private string $env;

    protected function setUp(): void
    {
        parent::setUp();
        $this->env = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($this->env, "APP_NAME=Test\nMAIL_MAILER=log\nMAIL_HOST=127.0.0.1\nOTHER=keep\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->env);
        parent::tearDown();
    }

    public function test_only_allowed_mail_settings_are_written_replacing_existing_lines(): void
    {
        $r = (new EnvWriter)->apply([
            'MAIL_MAILER' => 'smtp', 'MAIL_HOST' => 'smtp.example.org', 'MAIL_PASSWORD' => 'ge heim"#$x', 'APP_KEY' => 'base64:boese', 'DB_PASSWORD' => 'x',
            'MAIL_USERNAME' => '', 'MAIL_PORT' => "587\nAPP_DEBUG=true",
        ], $this->env);
        $env = file_get_contents($this->env);

        $this->assertEqualsCanonicalizing(['MAIL_MAILER', 'MAIL_HOST', 'MAIL_PASSWORD'], $r['set']);
        $this->assertEqualsCanonicalizing(['APP_KEY', 'DB_PASSWORD'], $r['ignored']);
        $this->assertStringContainsString("MAIL_MAILER=smtp\n", $env);
        $this->assertStringContainsString("MAIL_HOST=smtp.example.org\n", $env);
        $this->assertSame(1, substr_count($env, 'MAIL_MAILER='));                                  // ersetzt, nicht doppelt
        $this->assertStringContainsString('MAIL_PASSWORD="ge heim\\"#\\$x"', $env);                // Sonderzeichen sicher gequotet
        $this->assertStringContainsString('OTHER=keep', $env);
        $this->assertStringNotContainsString('APP_KEY', $env);
        $this->assertStringNotContainsString('APP_DEBUG', $env);                                    // Zeilenumbruch-Einschleusung abgewehrt
        $this->assertStringNotContainsString('MAIL_USERNAME', $env);                                // leer = nichts schreiben
    }

    public function test_empty_input_leaves_the_env_untouched(): void
    {
        $before = file_get_contents($this->env);
        $r = (new EnvWriter)->apply(['MAIL_HOST' => '', 'MAIL_PORT' => '  '], $this->env);

        $this->assertSame([], $r['set']);
        $this->assertSame($before, file_get_contents($this->env));
    }

    public function test_test_mail_is_sent_to_the_office_mailbox_and_says_when_not_configured(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create());

        config(['freshradar.access.notify_to' => 'office@example.org']);
        Livewire::test(ListAccessRequests::class)->callAction('testMail')->assertNotified('Testmail gesendet');
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('office@example.org') && $m->mailSubject === 'Testmail – CHECKALL Intelligence');

        config(['freshradar.access.notify_to' => null]);
        Livewire::test(ListAccessRequests::class)->callAction('testMail')->assertNotified('Mailversand ist noch nicht eingerichtet');
    }

    public function test_test_mail_failure_is_shown_without_leaking_credentials(): void
    {
        config(['freshradar.access.notify_to' => 'office@example.org']);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Connection refused (password=geheim123)'));
        $this->actingAs(User::factory()->create());

        Livewire::test(ListAccessRequests::class)->callAction('testMail')->assertNotified('Versand fehlgeschlagen');
        $body = collect(session('filament.notifications', []))->pluck('body')->implode(' ');
        $this->assertStringNotContainsString('geheim123', $body);
    }

    public function test_invitation_can_be_sent_again_with_a_new_link_and_older_links_stop_working(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $r = AccessRequest::create(['name' => 'Eva Muster', 'email' => 'eva@example.org', 'consent_at' => now(), 'status' => 'new']);
        Livewire::test(ListAccessRequests::class)->callTableAction('approve', $r, ['role' => 'user', 'radars' => ['fresh'], 'markets' => ['AT']]);
        Mail::assertSent(SimpleMail::class, 1);

        Livewire::test(ListAccessRequests::class)->set('activeTab', 'bearbeitet')->callTableAction('resend', $r->fresh())->assertHasNoTableActionErrors();
        Mail::assertSent(SimpleMail::class, 2);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('eva@example.org') && str_contains($m->mailSubject, 'neuer Link') && str_contains((string) $m->actionUrl, 'einladung=1'));
    }

    public function test_requests_are_marked_not_configured_instead_of_pretending_to_send_when_the_mailer_is_log(): void
    {
        config(['mail.default' => 'log', 'freshradar.access.notify_to' => 'office@example.org']);
        Mail::fake();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class)
            ->post('/zugang-anfragen', ['name' => 'Eva', 'email' => 'eva@example.org', 'consent' => '1', 'website' => '', 'ts' => \Illuminate\Support\Facades\Crypt::encryptString((string) (time() - 30))]);

        $this->assertSame('not_configured', AccessRequest::first()->mail_status);
        Mail::assertNothingSent();
    }

    public function test_replies_to_platform_mails_go_to_the_contact_address_while_the_sender_stays_noreply(): void
    {
        config(['freshradar.access.contact' => 'office@example.org', 'freshradar.access.notify_to' => 'intern@example.org', 'mail.from.address' => 'noreply@example.org']);
        $mail = new SimpleMail('Betreff', 'Titel', ['Text']);

        $this->assertSame('office@example.org', $mail->envelope()->replyTo[0]->address);
        $this->assertStringContainsString('office@example.org', $mail->render());           // Mailfuß nennt die Kontaktadresse

        config(['freshradar.access.contact' => null]);
        $this->assertSame('intern@example.org', (new SimpleMail('B', 'T', ['x']))->envelope()->replyTo[0]->address);   // Rückfall: Anfrage-Postfach (nur im Kopf)
        $this->assertStringNotContainsString('intern@example.org', (new SimpleMail('B', 'T', ['x']))->render());        // …aber nie im sichtbaren Text

        $this->assertSame('x@kunde.example', (new SimpleMail('B', 'T', ['x'], replyAddress: 'x@kunde.example'))->envelope()->replyTo[0]->address);   // Büro-Benachrichtigung: Antwort an den Anfragenden
    }

    public function test_contact_mail_is_an_allowed_setting(): void
    {
        $r = (new EnvWriter)->apply(['FRESHRADAR_CONTACT_MAIL' => 'office@example.org'], $this->env);

        $this->assertSame(['FRESHRADAR_CONTACT_MAIL'], $r['set']);
        $this->assertStringContainsString('FRESHRADAR_CONTACT_MAIL=office@example.org', file_get_contents($this->env));
    }

    public function test_testmail_command_sends_several_lines_as_paragraphs_with_a_subject(): void
    {
        config(['mail.default' => 'array']);
        \Illuminate\Support\Facades\Mail::fake();
        $this->artisan('freshradar:testmail', ['to' => 'mb@example.org', '--text' => "Eins\n\nZwei\nDrei", '--betreff' => 'Meine To-dos'])->assertSuccessful();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SimpleMail::class, fn ($m) => $m->heading === 'Meine To-dos' && $m->lines === ['Eins', 'Zwei', 'Drei'] && str_contains($m->mailSubject, 'Meine To-dos'));
    }

    public function test_testmail_command_sends_the_text_and_refuses_bad_addresses_or_an_unconfigured_mailer(): void
    {
        Mail::fake();
        $this->artisan('freshradar:testmail', ['to' => 'mb@example.org', '--text' => 'test'])->assertSuccessful();
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('mb@example.org') && in_array('test', $m->lines, true));

        $this->artisan('freshradar:testmail', ['to' => 'kein-mail'])->assertFailed();

        config(['mail.default' => 'log']);
        $this->artisan('freshradar:testmail', ['to' => 'mb@example.org'])->assertFailed();
    }

    public function test_approved_requests_leave_the_open_tab_and_deleting_the_user_removes_everything_about_them(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create());
        $r = AccessRequest::create(['name' => 'Eva Muster', 'email' => 'eva@example.org', 'company' => 'Muster GmbH', 'consent_at' => now(), 'status' => 'new']);
        $other = AccessRequest::create(['name' => 'Offen Person', 'email' => 'offen@example.org', 'consent_at' => now(), 'status' => 'new']);

        Livewire::test(ListAccessRequests::class)->callTableAction('approve', $r, ['role' => 'user', 'radars' => ['fresh'], 'markets' => ['AT']]);
        $user = User::where('email', 'eva@example.org')->first();

        Livewire::test(ListAccessRequests::class)->assertSet('activeTab', 'offen')->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$r->fresh()]);
        Livewire::test(ListAccessRequests::class)->set('activeTab', 'bearbeitet')->assertCanSeeTableRecords([$r->fresh()]);

        \App\Modules\FreshRadar\Models\Action::create(['user_id' => $user->id, 'product_key' => 'apfel', 'title' => 'Geheim', 'status' => 'open', 'shared' => true]);
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', 'eva@example.org')->count());   // Einladungs-Link aus der Freischaltung

        $user->delete();

        $this->assertSame(0, AccessRequest::where('email', 'eva@example.org')->count());      // auch die Anfrage mit Name, Firma, Interesse
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', 'eva@example.org')->count());
        $this->assertSame(0, \App\Modules\FreshRadar\Models\Action::where('user_id', $user->id)->count());
        $this->assertSame(1, AccessRequest::where('email', 'offen@example.org')->count());   // andere Anfragen bleiben
    }

    public function test_rejected_requests_are_deleted_after_90_days_but_nothing_else(): void
    {
        $mk = fn (string $mail, string $status, $handled, $created = null) => AccessRequest::create(['name' => $mail, 'email' => $mail, 'consent_at' => now(), 'status' => $status, 'handled_at' => $handled, 'created_at' => $created ?? now()->subDays(200)]);
        $old = $mk('alt@example.org', 'rejected', now()->subDays(91));
        $fresh = $mk('neu@example.org', 'rejected', now()->subDays(89));
        $noDate = $mk('ohne-datum@example.org', 'rejected', null, now()->subDays(95));
        $approved = $mk('ok@example.org', 'approved', now()->subDays(300));
        $open = $mk('offen@example.org', 'new', null, now()->subDays(300));

        $r = app(\App\Modules\FreshRadar\Services\Housekeeping::class)->run();

        $this->assertSame(2, $r['rejected_requests']);
        $this->assertNull(AccessRequest::find($old->id));
        $this->assertNull(AccessRequest::find($noDate->id));              // ohne Bearbeitungsdatum zählt der Eingang
        $this->assertNotNull(AccessRequest::find($fresh->id));
        $this->assertNotNull(AccessRequest::find($approved->id));         // freigeschaltete und offene bleiben
        $this->assertNotNull(AccessRequest::find($open->id));
    }

    public function test_housekeeping_runs_with_every_calculation(): void
    {
        app(\App\Modules\FreshRadar\Services\StammdatenImporter::class)->import();
        AccessRequest::create(['name' => 'x', 'email' => 'x@example.org', 'consent_at' => now(), 'status' => 'rejected', 'handled_at' => now()->subDays(120)]);

        $this->artisan('freshradar:berechnen')->assertSuccessful();

        $this->assertSame(0, AccessRequest::where('email', 'x@example.org')->count());
    }
}
