<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sends_feedback_and_admins_get_a_mail_not_the_user(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin', 'radars' => ['fresh']]);
        $u = User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
        $this->actingAs($u)->get('/app/hilfe')->assertOk()->assertSee('Rückmeldung');
        $this->post('/app/rueckmeldung', ['kind' => 'idea', 'text' => 'Bitte <b>Excel</b> für Strecken', 'page' => '/app/lieferanten'])->assertRedirect()->assertSessionHas('ok');
        $f = Feedback::first();
        $this->assertSame($u->id, $f->user_id);
        $this->assertSame('idea', $f->kind);
        $this->assertSame('/app/lieferanten', $f->page);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo($admin->email) && ! $m->hasTo($u->email));
    }

    public function test_validation_and_guest_and_throttle(): void
    {
        Mail::fake();
        $this->post('/app/rueckmeldung', ['kind' => 'idea', 'text' => 'x'])->assertRedirect(route('login'));
        $u = User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
        $this->actingAs($u);
        $this->post('/app/rueckmeldung', ['kind' => 'idea', 'text' => ''])->assertSessionHasErrors('text');
        $this->post('/app/rueckmeldung', ['kind' => 'hack', 'text' => 'ok'])->assertSessionHasErrors('kind');
        $this->post('/app/rueckmeldung', ['kind' => 'idea', 'text' => str_repeat('a', 2001)])->assertSessionHasErrors('text');
        $this->assertSame(0, Feedback::count());
        for ($i = 0; $i < 2; $i++) {   // die 3 ungültigen Versuche oben zählen zur Begrenzung (5 je Stunde) mit
            $this->post('/app/rueckmeldung', ['kind' => 'problem', 'text' => "Nr $i"])->assertSessionHasNoErrors();
        }
        $this->post('/app/rueckmeldung', ['kind' => 'problem', 'text' => 'zu viel'])->assertStatus(429);
        $this->assertSame(2, Feedback::count());
    }
}
