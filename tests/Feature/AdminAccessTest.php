<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_existing_user_can_open_admin_panel_even_in_production(): void
    {
        $this->app['env'] = 'production';
        $user = User::factory()->create();

        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_admin_panel_links_back_to_the_customer_view_with_the_same_login(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Zur Webseite (Kundenansicht)')->assertSee('/app/obst-gemuese', false);
        $this->actingAs($admin)->get('/app/obst-gemuese')->assertOk();   // keine neue Anmeldung nötig
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/admin/register')->assertNotFound();
    }
}
