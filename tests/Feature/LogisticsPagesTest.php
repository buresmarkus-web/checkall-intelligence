<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsPagesTest extends TestCase
{
    use RefreshDatabase;

    private function seedData(): void
    {
        $mk = fn ($src, $type, $key, $metric, $v, $payload) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => $type, 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        foreach (['A1', 'A2', 'A3', 'A5', 'A6', 'A7'] as $r) {
            $mk('autobahn_api', 'road', $r, 'traffic_counts', 1, ['roadworks' => 12, 'closures' => 1, 'warnings' => 6]);
        }
        $mk('pegelonline', 'gauge', 'RHEIN|KAUB', 'water_level_cm', 70.0, ['water' => 'RHEIN', 'name' => 'Kaub', 'scored' => true, 'state' => 'normal', 'state_hw' => 'normal', 'glw' => 77, 'lat' => 50.08, 'lon' => 7.76, 'timestamp' => now()->toIso8601String()]);
        $mk('pegelonline', 'gauge', 'DONAU|GREIN', 'water_level_cm', 708.0, ['water' => 'DONAU', 'name' => 'Grein (AT)', 'scored' => false, 'state' => 'unknown', 'state_hw' => 'normal', 'glw' => null, 'lat' => 48.23, 'lon' => 14.86, 'timestamp' => now()->toIso8601String()]);
        $mk('aviationweather', 'airport', 'EHAM', 'flight_category', 3.0, ['icao' => 'EHAM', 'name' => 'Amsterdam', 'lat' => 52.31, 'lon' => 4.76, 'category' => 'LIFR', 'visibility_mi' => 1.86, 'wind_kt' => 11, 'gust_kt' => null, 'wx' => 'BR', 'observed' => now()->toIso8601String(), 'restricted' => true]);
        $mk('portwatch_ports', 'port', 'port446', 'portcalls_7d_avg', 16.3, ['name' => 'Hamburg', 'last_day' => now()->subDays(4)->format('Y-m-d'), 'avg7' => 16.3, 'avg28' => 20.0, 'dev28_pct' => -18.5, 'container_avg7' => 8.0, 'flag' => true]);
    }

    public function test_pages_for_a_user_with_the_radar(): void
    {
        $this->seedData();
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['logistics']]));

        $this->get('/app/logistik')->assertOk()->assertSee('Heute · Logistik')->assertSee('Straße (Lkw)')->assertSee('Binnenschiff')->assertSee('Schiene')->assertSee('Datenlücke')->assertSee('Karte der Stationen')
            ->assertSee('Methodik 1.5.0')->assertSee('Treibstoff')->assertSee('Beta')->assertSee('IMF PortWatch / UN Global Platform')->assertSee('Frachtraten');
        $this->get('/app/logistik/verkehrstraeger')->assertOk()->assertSee('Hamburg')->assertSee('auffällig')->assertSee('Kaub')->assertSee('nur Anzeige')->assertSee('A3')->assertSee('PEGELONLINE')->assertSee('Flughafenwetter an Frachtdrehkreuzen')->assertSee('Amsterdam')->assertSee('beschränkt');
        $this->get('/app/logistik/erklaerung')->assertOk()->assertSee('So kommt die Lage zustande')->assertSee('Unklar statt Entwarnung')->assertSee('gleichwertigen Wasserstand');
    }

    public function test_without_data_every_number_is_a_named_gap(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['logistics']]));
        $this->get('/app/logistik')->assertOk()->assertSee('die Messwerte für die Karte sind noch nicht abgerufen');
        $this->get('/app/logistik/verkehrstraeger')->assertOk()->assertSee('Datenlücke – keine Hafendaten abgerufen')->assertSee('Datenlücke – keine Pegeldaten abgerufen')->assertSee('Datenlücke – keine Verkehrsdaten abgerufen')->assertSee('Datenlücke – keine Flughafenwetter-Meldungen abgerufen');
    }

    public function test_access_requires_the_radar_and_the_radar_is_in_the_registry_and_on_the_landing_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]));
        $this->get('/app/logistik')->assertRedirect();
        $this->assertSame('beta', collect(config('radars'))->firstWhere('key', 'logistics')['status']);
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('LogisticsRadar');
    }

    public function test_admin_sees_logistics_area_and_overview(): void
    {
        $this->actingAs(User::factory()->create());
        $html = $this->get('/admin/logistik')->assertOk()->assertSee('Logistik')->assertSee('Datenquellen')->assertSee('Was fehlt noch')->getContent();
        $this->assertStringContainsString('datenquellen?radar=logistics', $html);
        $this->get('/admin/datenquellen?radar=logistics')->assertOk()->assertSee('PEGELONLINE')->assertSee('Autobahn GmbH')->assertSee('PortWatch')->assertSee('Flughafenwetter');
        $this->get('/admin/methodik?radar=logistics')->assertOk()->assertSee('LogisticsRadar');
        $this->get('/admin')->assertOk()->assertSee('Logistik');
    }

    public function test_landing_page_shows_observation_objects_from_live_data(): void
    {
        \App\Modules\FreshRadar\Models\Product::create(['key' => 'apfel', 'name_de' => 'Apfel', 'active' => true]);
        $html = $this->get('/')->assertOk()->assertSee('Beobachtungsobjekte zur Auswahl')->assertSee('Messorte liefern die Werte')->assertSee('Verkehrsträger')->assertSee('Rohstoffe')->getContent();
        $o = app(\App\Modules\FreshRadar\Services\DataBasis::class)->objects();
        $this->assertSame(1 + 42 + 3 + 5, $o['selectable']);
        $this->assertStringContainsString('<b>'.$o['selectable'].'</b><span>Beobachtungsobjekte zur Auswahl', $html);
        $this->assertGreaterThan(60, $o['places']);
        $this->get('/sprache/en');
        $this->get('/')->assertSee('observation objects to choose from')->assertSee('Transport modes');
    }

    public function test_english_pages_are_translated_without_a_key_for_known_texts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['logistics']]));
        $this->withSession(['locale' => 'en'])->get('/app/logistik')->assertOk()->assertSee('Logistics')->assertSee('Today')->assertSee('Sign out');
    }
}
