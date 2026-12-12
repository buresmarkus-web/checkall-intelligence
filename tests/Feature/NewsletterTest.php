<?php

namespace Tests\Feature;

use App\Filament\Resources\Newsletter\Pages\ListNewsletterSubscribers;
use App\Mail\SimpleMail;
use App\Models\NewsletterSubscriber;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $over = []): array
    {
        return $over + ['name' => 'Eva', 'email' => 'Eva@Example.org', 'consent' => '1', 'website' => '', 'ts' => Crypt::encryptString((string) (time() - 30))];
    }

    private function on(): void
    {
        PlatformSetting::put('newsletter_public', '1');
    }

    private function link(string $html, string $needle): string
    {
        preg_match('~href="([^"]*'.preg_quote($needle, '~').'[^"]*)"~', $html, $m);

        return html_entity_decode($m[1] ?? '');
    }

    public function test_public_signup_is_off_by_default_and_hidden(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Newsletter abonnieren');
        $this->post('/newsletter', $this->form())->assertNotFound();
        $this->assertSame(0, NewsletterSubscriber::count());
    }

    public function test_signup_creates_pending_entry_and_sends_confirmation_only(): void
    {
        Mail::fake();
        $this->on();
        $this->get('/')->assertSee('Newsletter abonnieren');

        $this->post('/newsletter', $this->form())->assertRedirect(route('portal').'?newsletter=1#newsletter');

        $s = NewsletterSubscriber::first();
        $this->assertSame('eva@example.org', $s->email);
        $this->assertSame('pending', $s->status);
        $this->assertNull($s->confirmed_at);
        $this->assertSame(config('newsletter.consent_version'), $s->consent_version);
        $this->assertNotNull($s->consent_ip_hash);
        $this->assertStringNotContainsString('127.0.0.1', (string) $s->consent_ip_hash);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('eva@example.org') && str_contains($m->render(), '/newsletter/bestaetigen/'));
    }

    public function test_confirm_link_activates_and_works_only_with_valid_signature(): void
    {
        Mail::fake();
        $this->on();
        $this->post('/newsletter', $this->form());
        $s = NewsletterSubscriber::first();

        $this->get('/newsletter/bestaetigen/'.$s->id.'/falsch')->assertStatus(410);
        $this->assertSame('pending', $s->fresh()->status);

        $this->get(Newsletter::confirmUrl($s))->assertOk()->assertSee('Anmeldung bestätigt');
        $this->assertSame('active', $s->fresh()->status);
        $this->assertNotNull($s->fresh()->confirmed_at);
        $this->get(Newsletter::confirmUrl($s))->assertOk()->assertSee('bereits');      // Zweiter Klick bleibt harmlos
    }

    public function test_confirm_link_expires(): void
    {
        Mail::fake();
        $this->on();
        $this->post('/newsletter', $this->form());
        $s = NewsletterSubscriber::first();
        $url = Newsletter::confirmUrl($s);
        $this->travel(config('newsletter.confirm_days') + 1)->days();

        $this->get($url)->assertStatus(410);
        $this->assertSame('pending', $s->fresh()->status);
    }

    public function test_same_answer_for_known_address_and_no_second_mail_when_active(): void
    {
        Mail::fake();
        $this->on();
        $this->post('/newsletter', $this->form());
        Newsletter::confirm(NewsletterSubscriber::first());
        Mail::fake();

        $this->post('/newsletter', $this->form())->assertRedirect(route('portal').'?newsletter=1#newsletter');

        Mail::assertNothingSent();
        $this->assertSame(1, NewsletterSubscriber::count());
    }

    public function test_repeated_signup_while_pending_is_rate_limited_then_resent(): void
    {
        Mail::fake();
        $this->on();
        $this->post('/newsletter', $this->form());
        $this->post('/newsletter', $this->form());
        Mail::assertSentCount(1);
        $this->travel(config('newsletter.resend_minutes') + 1)->minutes();
        $this->post('/newsletter', $this->form(['ts' => Crypt::encryptString((string) (time() - 30))]));
        Mail::assertSentCount(2);
        $this->assertSame(1, NewsletterSubscriber::count());
    }

    public function test_spam_protection_honeypot_missing_consent_and_too_fast(): void
    {
        Mail::fake();
        $this->on();
        $this->post('/newsletter', $this->form(['website' => 'http://spam']))->assertSessionHasErrors('website');
        $this->post('/newsletter', $this->form(['consent' => null]))->assertSessionHasErrors('consent');
        $this->post('/newsletter', $this->form(['ts' => Crypt::encryptString((string) time())]))->assertSessionHasErrors('email');
        $this->post('/newsletter', $this->form(['email' => 'kein-mail']))->assertSessionHasErrors('email');
        $this->assertSame(0, NewsletterSubscriber::count());
        Mail::assertNothingSent();
    }

    public function test_unsubscribe_needs_a_click_and_works_with_one(): void
    {
        $s = NewsletterSubscriber::create(['email' => 'a@example.org', 'source' => 'website', 'status' => 'active', 'confirmed_at' => now(), 'requested_at' => now()]);
        $url = Newsletter::unsubscribeUrl($s);

        $this->get($url)->assertOk()->assertSee('Jetzt abmelden');           // Seitenaufruf allein meldet nicht ab
        $this->assertSame('active', $s->fresh()->status);

        $this->post($url)->assertOk()->assertSee('abgemeldet');
        $this->assertSame('unsubscribed', $s->fresh()->status);
        $this->assertNotNull($s->fresh()->unsubscribed_at);
        $this->post($url)->assertOk();                                       // wiederholbar
        $this->post('/newsletter/abmelden/'.$s->id.'/falsch')->assertStatus(410);
    }

    public function test_unsubscribe_by_email_sends_link_only_to_active_but_answers_equally(): void
    {
        Mail::fake();
        NewsletterSubscriber::create(['email' => 'a@example.org', 'source' => 'website', 'status' => 'active', 'confirmed_at' => now(), 'requested_at' => now()]);

        $this->get('/newsletter/abmelden')->assertOk();
        $r1 = $this->post('/newsletter/abmelden', ['email' => 'A@example.org'])->assertOk()->getContent();
        $r2 = $this->post('/newsletter/abmelden', ['email' => 'unbekannt@example.org'])->assertOk()->getContent();

        $this->assertStringContainsString('Bitte E-Mail prüfen', $r1);
        $this->assertStringContainsString('Bitte E-Mail prüfen', $r2);
        Mail::assertSentCount(1);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('a@example.org') && str_contains($m->render(), '/newsletter/abmelden/'));
    }

    public function test_resubscribing_after_unsubscribe_needs_new_confirmation(): void
    {
        Mail::fake();
        $this->on();
        NewsletterSubscriber::create(['email' => 'eva@example.org', 'source' => 'website', 'status' => 'unsubscribed', 'unsubscribed_at' => now()->subDay(), 'confirmed_at' => now()->subMonth(), 'requested_at' => now()->subMonth()]);

        $this->post('/newsletter', $this->form());

        $s = NewsletterSubscriber::first();
        $this->assertSame('pending', $s->status);
        $this->assertNull($s->unsubscribed_at);
        Mail::assertSentCount(1);
    }

    public function test_user_can_subscribe_and_unsubscribe_in_account(): void
    {
        $u = User::factory()->create(['email' => 'Kunde@Example.org', 'role' => 'user', 'active' => true, 'radars' => ['fresh']]);
        $this->actingAs($u)->get('/app/konto')->assertOk()->assertSee('Newsletter anmelden');

        $this->actingAs($u)->post('/app/newsletter', ['aktion' => 'an'])->assertRedirect(route('app.account'));
        $s = NewsletterSubscriber::first();
        $this->assertSame('kunde@example.org', $s->email);
        $this->assertSame('active', $s->status);
        $this->assertSame('konto', $s->source);
        $this->assertTrue($s->isUser());
        $this->actingAs($u)->get('/app/konto')->assertSee('Newsletter abmelden');

        $this->actingAs($u)->post('/app/newsletter', ['aktion' => 'ab']);
        $this->assertSame('unsubscribed', $s->fresh()->status);
        $this->actingAs($u)->post('/app/newsletter', ['aktion' => 'quatsch'])->assertSessionHasErrors('aktion');
    }

    public function test_account_newsletter_requires_login(): void
    {
        $this->post('/app/newsletter', ['aktion' => 'an'])->assertRedirect();
        $this->assertSame(0, NewsletterSubscriber::count());
    }

    public function test_admin_separates_users_from_newsletter_only_and_lists_users_in_both(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $kunde = User::factory()->create(['email' => 'kunde@example.org', 'role' => 'user', 'active' => true]);
        foreach (['kunde@example.org', 'nur@example.org'] as $e) {
            NewsletterSubscriber::create(['email' => $e, 'source' => 'website', 'status' => 'active', 'confirmed_at' => now(), 'requested_at' => now()]);
        }
        NewsletterSubscriber::create(['email' => 'wartet@example.org', 'source' => 'website', 'status' => 'pending', 'requested_at' => now()]);
        $this->actingAs($admin);

        $c = Livewire::test(ListNewsletterSubscribers::class);
        $c->assertCanSeeTableRecords(NewsletterSubscriber::whereIn('email', ['kunde@example.org', 'nur@example.org'])->get())
            ->assertCanNotSeeTableRecords(NewsletterSubscriber::where('email', 'wartet@example.org')->get());
        Livewire::test(ListNewsletterSubscribers::class, ['activeTab' => 'nur'])
            ->assertCanSeeTableRecords(NewsletterSubscriber::where('email', 'nur@example.org')->get())
            ->assertCanNotSeeTableRecords(NewsletterSubscriber::where('email', 'kunde@example.org')->get());
        Livewire::test(ListNewsletterSubscribers::class, ['activeTab' => 'benutzer'])
            ->assertCanSeeTableRecords(NewsletterSubscriber::where('email', 'kunde@example.org')->get())
            ->assertCanNotSeeTableRecords(NewsletterSubscriber::where('email', 'nur@example.org')->get());
        Livewire::test(ListNewsletterSubscribers::class, ['activeTab' => 'wartend'])
            ->assertCanSeeTableRecords(NewsletterSubscriber::where('email', 'wartet@example.org')->get());

        $this->get('/admin/users')->assertOk();                          // Benutzerliste zeigt Newsletter-Spalte
        $this->assertTrue(NewsletterSubscriber::isActiveEmail($kunde->email));
        $this->assertFalse(NewsletterSubscriber::isActiveEmail('wartet@example.org'));
    }

    public function test_admin_invite_never_activates_directly_and_toggle_switches_public_form(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));

        Livewire::test(ListNewsletterSubscribers::class)->callAction('invite', ['email' => 'neu@example.org', 'name' => 'Neu']);
        $this->assertSame('pending', NewsletterSubscriber::first()->status);
        $this->assertSame('admin', NewsletterSubscriber::first()->source);
        Mail::assertSentCount(1);

        $this->assertFalse(Newsletter::publicEnabled());
        Livewire::test(ListNewsletterSubscribers::class)->callAction('public');
        $this->assertTrue(Newsletter::publicEnabled());
        Livewire::test(ListNewsletterSubscribers::class)->callAction('public');
        $this->assertFalse(Newsletter::publicEnabled());
    }

    public function test_admin_unsubscribe_and_delete_and_normal_user_has_no_access(): void
    {
        $s = NewsletterSubscriber::create(['email' => 'a@example.org', 'source' => 'website', 'status' => 'active', 'confirmed_at' => now(), 'requested_at' => now()]);
        $this->actingAs(User::factory()->create(['role' => 'user', 'active' => true]))->get('/admin/newsletter')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
        Livewire::test(ListNewsletterSubscribers::class)->callTableAction('unsubscribe', $s);
        $this->assertSame('unsubscribed', $s->fresh()->status);
        Livewire::test(ListNewsletterSubscribers::class, ['activeTab' => 'alle'])->callTableAction('delete', $s);
        $this->assertNull(NewsletterSubscriber::find($s->id));
    }

    public function test_export_contains_only_active_and_neutralises_formulas(): void
    {
        NewsletterSubscriber::create(['email' => 'ok@example.org', 'name' => '=HYPERLINK("x")', 'source' => 'website', 'status' => 'active', 'confirmed_at' => now(), 'requested_at' => now()]);
        NewsletterSubscriber::create(['email' => 'weg@example.org', 'source' => 'website', 'status' => 'unsubscribed', 'requested_at' => now()]);
        NewsletterSubscriber::create(['email' => 'wartet@example.org', 'source' => 'website', 'status' => 'pending', 'requested_at' => now()]);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));

        $c = Livewire::test(ListNewsletterSubscribers::class)->callAction('export');
        $c->assertFileDownloaded();
        ob_start();
        $r = $c->effects['download'] ?? null;
        ob_end_clean();
        $this->assertNotNull($r);
        $csv = base64_decode($r['content']);
        $this->assertStringContainsString('ok@example.org', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('weg@example.org', $csv);
        $this->assertStringNotContainsString('wartet@example.org', $csv);
    }

    public function test_housekeeping_deletes_unconfirmed_after_link_expiry_only(): void
    {
        $mk = fn ($e, $st, $ago) => NewsletterSubscriber::create(['email' => $e, 'source' => 'website', 'status' => $st, 'requested_at' => now()->subDays($ago)]);
        $old = $mk('alt@example.org', 'pending', 8);
        $new = $mk('neu@example.org', 'pending', 2);
        $act = $mk('aktiv@example.org', 'active', 90);
        $r = app(\App\Modules\FreshRadar\Services\Housekeeping::class)->run();

        $this->assertSame(1, $r['newsletter_pending']);
        $this->assertNull(NewsletterSubscriber::find($old->id));
        $this->assertNotNull(NewsletterSubscriber::find($new->id));
        $this->assertNotNull(NewsletterSubscriber::find($act->id));
    }
}
