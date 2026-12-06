<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_portal_shows_all_radars_from_registry(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('CHECKALL Intelligence');
        foreach (config('radars') as $radar) {
            $response->assertSee($radar['name']);
        }
    }

    public function test_only_fresh_radar_is_available(): void
    {
        $available = collect(config('radars'))->where('status', 'available');

        $this->assertSame(['FreshRadar'], $available->pluck('name')->values()->all());
    }

    public function test_access_form_has_no_self_registration(): void
    {
        $this->get('/')->assertSee('eine Selbstregistrierung gibt es nicht');
    }
}
