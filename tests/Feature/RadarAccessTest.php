<?php

namespace Tests\Feature;

use App\Filament\Resources\AccessRequests\Pages\ListAccessRequests;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\AccessRequest;
use App\Models\User;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RadarAccessTest extends TestCase
{
    use RefreshDatabase;

    private function scores(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
    }

    public function test_user_with_the_radar_sees_it_and_goes_straight_in(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create());   // Standard: FreshRadar

        $this->get('/app')->assertRedirect(route('app.today'));
        $this->get('/app/obst-gemuese/sorten')->assertOk();
    }

    public function test_user_without_radar_is_blocked_everywhere_and_told_why(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create(['radars' => []]));

        foreach (['/app/obst-gemuese', '/app/obst-gemuese/sorten', '/app/obst-gemuese/sorte/apfel', '/app/obst-gemuese/entscheidungen/export/csv', '/app/obst-gemuese/ki'] as $url) {
            $this->get($url)->assertRedirect(route('app.home'));
        }
        $this->get('/app')->assertOk()->assertSee('noch kein Radar freigeschaltet');
        $this->followingRedirects()->get('/app/obst-gemuese/sorten')->assertSee('nicht freigeschaltet');
        $this->get('/app/konto')->assertOk();   // Konto und Passwort bleiben erreichbar
    }

    public function test_missing_selection_means_no_access_not_everything(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create(['radars' => null]));

        $this->get('/app/obst-gemuese/sorten')->assertRedirect(route('app.home'));
    }

    public function test_admin_always_sees_all_radars(): void
    {
        $this->scores();
        $admin = User::factory()->create(['radars' => null]);
        $this->actingAs($admin);

        $this->get('/app/obst-gemuese/sorten')->assertOk();
        $this->assertTrue($admin->canSeeRadar('fresh'));
        $this->assertTrue($admin->canSeeRadar('energy'));
    }

    public function test_blocked_account_never_sees_a_radar_even_with_the_checkbox(): void
    {
        $u = User::factory()->member()->create(['active' => false]);
        $this->assertFalse($u->canSeeRadar('fresh'));
    }

    public function test_admin_sets_radars_with_checkboxes_when_creating_and_editing(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Eva', 'email' => 'eva@example.org', 'password' => 'sehr-geheim-1', 'role' => 'user', 'radars' => ['fresh', 'energy']])
            ->call('create')->assertHasNoFormErrors();
        $eva = User::where('email', 'eva@example.org')->first();
        $this->assertEqualsCanonicalizing(['fresh', 'energy'], $eva->radars);

        Livewire::test(EditUser::class, ['record' => $eva->getRouteKey()])->fillForm(['radars' => []])->call('save')->assertHasNoFormErrors();
        $this->assertSame([], $eva->fresh()->radars);
        $this->assertFalse($eva->fresh()->canSeeRadar('fresh'));
    }

    public function test_approval_of_an_access_request_sets_the_chosen_radars_and_ignores_unknown_keys(): void
    {
        $this->actingAs(User::factory()->create());
        $r = AccessRequest::create(['name' => 'Neu Kunde', 'email' => 'neu@example.org', 'consent_at' => now(), 'status' => 'new']);

        Livewire::test(ListAccessRequests::class)->callTableAction('approve', $r, ['role' => 'user', 'radars' => ['energy']])->assertHasNoTableActionErrors();
        $this->assertSame(['energy'], User::where('email', 'neu@example.org')->first()->radars);

        // Das Formular lehnt unbekannte Schlüssel ab; zusätzlich filtert die Anlage selbst.
        $r2 = AccessRequest::create(['name' => 'Zwei', 'email' => 'zwei@example.org', 'consent_at' => now(), 'status' => 'new']);
        \App\Filament\Resources\AccessRequests\AccessRequestResource::approve($r2, 'user', ['fresh', 'gibt-es-nicht']);
        $this->assertSame(['fresh'], User::where('email', 'zwei@example.org')->first()->radars);
    }
}
