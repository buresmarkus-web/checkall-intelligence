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

    public function test_public_page_advertises_data_basis_and_method_without_naming_sources(): void
    {
        $body = $this->get('/')->assertOk()->assertSee('Datenquellen angebunden')->assertSee('fließen direkt in die Berechnung')
            ->assertSee('Keine erfundenen Zahlen')->assertSee('Lage')->assertSee('Anfälligkeit')->assertSee('Wichtigkeit')->assertSee('Handlung')->getContent();

        foreach (['MeteoAlarm', 'GDACS', 'Eurostat', 'EPPO', 'RASFF', 'Open-Meteo', 'MET Norway', 'BLE', 'IMF'] as $name) {
            $this->assertStringNotContainsString($name, $body);
        }
    }

    public function test_public_page_has_a_decorative_radar_graphic(): void
    {
        $this->get('/')->assertOk()->assertSee('class="radar"', false)->assertSee('r-sweep', false)->assertSee('aria-hidden="true"', false)->assertSee('is-red', false)->assertSee('is-amber', false)->assertSee('is-green', false);
    }
}
