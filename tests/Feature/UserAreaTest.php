<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\DecisionBoard;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserAreaTest extends TestCase
{
    use RefreshDatabase;

    private function scores(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
    }

    public function test_guests_are_sent_to_login_and_pages_are_noindex(): void
    {
        foreach (['/app', '/app/obst-gemuese/entscheidungen', '/app/obst-gemuese/ki', '/app/obst-gemuese/sorte/apfel'] as $url) {
            $this->get($url)->assertRedirect('/anmelden');
        }
        $this->get('/anmelden')->assertOk()->assertSee('noindex', false)->assertDontSee('Registrieren');
    }

    public function test_login_works_and_errors_are_identical_for_unknown_wrong_and_blocked(): void
    {
        $u = User::factory()->member()->create(['email' => 'a@example.org', 'password' => 'geheim-12345']);
        $blocked = User::factory()->member()->create(['email' => 'b@example.org', 'password' => 'geheim-12345', 'active' => false]);

        $msg = 'E-Mail oder Passwort stimmt nicht.';
        $this->post('/anmelden', ['email' => 'x@example.org', 'password' => 'egal-egal-1'])->assertSessionHasErrors(['email' => $msg]);
        $this->post('/anmelden', ['email' => 'a@example.org', 'password' => 'falsch-falsch'])->assertSessionHasErrors(['email' => $msg]);
        $this->post('/anmelden', ['email' => 'b@example.org', 'password' => 'geheim-12345'])->assertSessionHasErrors(['email' => $msg]);
        $this->assertGuest();

        $this->post('/anmelden', ['email' => 'a@example.org', 'password' => 'geheim-12345'])->assertRedirect('/app');
        $this->assertAuthenticatedAs($u);
        $this->post('/abmelden')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post('/anmelden', ['email' => 'x@example.org', 'password' => 'falsch-falsch']);
        }
        $this->post('/anmelden', ['email' => 'x@example.org', 'password' => 'falsch-falsch'])->assertStatus(429);
    }

    public function test_blocked_user_with_running_session_is_logged_out(): void
    {
        $u = User::factory()->member()->create();
        $this->actingAs($u)->get('/app/obst-gemuese/sorten')->assertOk();
        $u->update(['active' => false]);
        $this->get('/app/obst-gemuese/sorten')->assertRedirect('/anmelden');
    }

    public function test_member_sees_all_dashboards_but_not_admin(): void
    {
        $this->scores();
        AiRun::create(['group' => 'beeren', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'items' => [['title' => 'Frost droht', 'text' => 'Prüfen', 'product' => 'erdbeere']]]);
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertSee('Obst &amp; Gemüse', false)->assertSee('Apfel')->assertSee('Lage jetzt')->assertDontSee('>Admin<', false);
        $this->get('/app/obst-gemuese/entscheidungen')->assertOk()->assertSee('Entscheidungen');
        $this->get('/app/obst-gemuese/sorte/apfel')->assertOk()->assertSee('Apfel')->assertSee('Quelle:', false);
        $this->get('/app/obst-gemuese/ki')->assertOk()->assertSee('Frost droht')->assertSee('nicht Teil des Scores');
        $this->get('/app/obst-gemuese/sorte/gibt-es-nicht')->assertNotFound();
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_admin_sees_admin_link_and_can_use_admin_panel(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertSee('>Admin<', false);
        $this->get('/admin/users')->assertOk();
    }

    public function test_decision_board_orders_by_urgency_and_filters_by_role(): void
    {
        $this->scores();
        $board = app(DecisionBoard::class);

        $rank = ['now' => 0, 'high' => 1, 'data' => 2, 'watch' => 3, 'normal' => 4];
        $order = $board->rows()->map(fn ($x) => $rank[$x['r']['urgency']])->all();
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->assertCount(60, $board->rows());

        $einkauf = $board->rows('einkauf');
        $this->assertTrue($einkauf->every(fn ($x) => $x['role'] === 'einkauf'));
        $perRole = collect(['einkauf', 'disposition', 'qm'])->sum(fn ($r) => $board->rows($r)->count());
        $this->assertLessThanOrEqual(60, $perRole);   // jede Sorte hat höchstens eine Rolle
        $this->assertSame(60, collect($board->grouped())->sum(fn ($g) => $g->count()));
    }

    public function test_decision_page_role_filter_and_invalid_role_is_ignored(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese/entscheidungen?rolle=einkauf')->assertOk()->assertSee('Qualitätsmanagement');
        $this->get('/app/obst-gemuese/entscheidungen?rolle=hacker')->assertOk();
    }

    public function test_decisions_without_scores_show_empty_hint(): void
    {
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese/entscheidungen')->assertOk()->assertSee('Noch keine Berechnung');
        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertSee('Noch keine Berechnung');
    }

    public function test_admin_creates_user_with_hashed_password_and_member_cannot_manage_users(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Eva Test', 'email' => 'eva@example.org', 'password' => 'sehr-geheim-1', 'role' => 'user', 'active' => true])
            ->call('create')->assertHasNoFormErrors();

        $eva = User::where('email', 'eva@example.org')->first();
        $this->assertSame('user', $eva->role);
        $this->assertTrue(Hash::check('sehr-geheim-1', $eva->password));
        $this->assertNotSame('sehr-geheim-1', $eva->password);

        Livewire::test(CreateUser::class)->fillForm(['name' => 'X', 'email' => 'y@example.org', 'password' => 'kurz', 'role' => 'user'])->call('create')->assertHasFormErrors(['password']);
    }

    public function test_editing_without_password_keeps_it_and_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->create(['password' => 'alt-geheim-123']);
        $this->actingAs($admin);
        $old = $admin->fresh()->password;

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['name' => 'Neu', 'password' => '', 'role' => 'user', 'active' => false])
            ->call('save');

        $admin->refresh();
        $this->assertSame($old, $admin->password);
        $this->assertSame('admin', $admin->role);     // letzter Administrator bleibt Administrator
        $this->assertTrue($admin->active);
        $this->assertSame('Neu', $admin->name);
    }

    public function test_user_list_shows_users_and_role(): void
    {
        $this->actingAs(User::factory()->create());
        $m = User::factory()->member()->create(['name' => 'Max Muster']);
        Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$m])->assertSee('Max Muster');
    }

    public function test_regions_page_groups_by_country_and_marks_clusters(): void
    {
        $this->scores();
        $list = app(\App\Modules\FreshRadar\Services\RegionBoard::class)->countries();
        $this->assertNotEmpty($list);
        $at = collect($list)->firstWhere('iso', 'AT');
        $this->assertSame($at['count'] >= 5, $at['cluster']);
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese/regionen')->assertOk()->assertSee('Österreich')->assertSee('Klumpen');
    }

    public function test_ai_page_shows_outlook_horizon_and_product_names(): void
    {
        $this->scores();
        AiRun::create(['group' => 'obst_heimisch', 'function' => 'ausblick', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'meta' => ['summary' => 'Ruhig.', 'uncertainty' => 'Wetter'], 'items' => [['horizon' => '3-4 Wochen', 'direction' => 'schlechter', 'text' => 'Frostgefahr', 'evidence' => [['fact_id' => 'F1', 'quote' => 'x']]]]]);
        AiRun::create(['group' => 'obst_heimisch', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(), 'items' => [['product' => 'apfel', 'title' => 'T', 'text' => 'x', 'priority' => 'hoch']]]);
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese/ki')->assertOk()->assertSee('3-4 Wochen')->assertSee('Schlechter')->assertSee('Beleg anzeigen')->assertSee('Apfel')->assertDontSee('>apfel<', false);
    }

    public function test_methodik_page_is_admin_only(): void
    {
        $this->actingAs(User::factory()->member()->create());
        $this->get('/admin/methodik')->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->get('/admin/methodik')->assertOk()->assertSee('increase_only');
        $this->get('/app/obst-gemuese/sorten')->assertDontSee('Methodik');
    }

    public function test_home_goes_straight_to_the_only_available_group_and_old_urls_redirect(): void
    {
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app')->assertRedirect('/app/obst-gemuese');
        $this->get('/app/entscheidungen')->assertRedirect('/app/obst-gemuese/entscheidungen');
        $this->get('/app/sorte/apfel')->assertRedirect('/app/obst-gemuese/sorte/apfel');
        $this->get('/app/obst-gemuese/sorten')->assertSee('class="radarname"', false)->assertSee('Entscheidungen')->assertSee('Regionen');
    }

    public function test_group_picker_appears_when_a_second_group_becomes_available(): void
    {
        config(['radars' => array_map(fn ($r) => $r['key'] === 'energy' ? ['status' => 'available', 'home' => 'app.overview'] + $r : $r, config('radars'))]);
        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh', 'energy']]));
        $this->get('/app')->assertOk()->assertSee('Warengruppen')->assertSee('Energie');
        $this->get('/app/obst-gemuese/sorten')->assertSee('aria-label="Warengruppe"', false);
    }

    public function test_group_picker_shows_only_the_radars_released_for_the_account(): void
    {
        config(['radars' => array_map(fn ($r) => $r['key'] === 'energy' ? ['status' => 'available', 'home' => 'app.overview'] + $r : $r, config('radars'))]);
        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        $this->get('/app')->assertRedirect(route('app.today'));                                  // nur eines freigeschaltet: direkt hinein
        $this->get('/app/obst-gemuese/sorten')->assertDontSee('aria-label="Warengruppe"', false)->assertDontSee('Energie');
    }
}
