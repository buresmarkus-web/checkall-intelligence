<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_one_line_per_released_radar_with_the_most_important_items(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'logistics']]);
        $r = $this->actingAs($u)->get('/app')->assertOk()->assertSee('Gesamtlage')->assertSee('Energie')->assertSee('Logistik');
        $r->assertSee('Noch keine Bewertung möglich (Datenlücke)');   // ohne Messwerte: Lücke statt Ruhe
        $r->assertDontSee('Rohstoffe</a></strong>', false);
        $r->assertSee('Datenlücke');
    }

    public function test_overview_survives_a_real_cache_store_twice(): void
    {
        config(['cache.default' => 'file']);   // der Cache holt Objekte (z. B. Carbon) nicht zurück – nur einfache Werte dürfen gespeichert sein
        \Illuminate\Support\Facades\Cache::flush();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'logistics']]);
        $this->actingAs($u)->get('/app')->assertOk();
        $this->get('/app')->assertOk()->assertSee('Gesamtlage');
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_home_without_released_radar_has_no_overview(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => []]))->get('/app')->assertOk()->assertDontSee('Gesamtlage');
    }

    public function test_first_steps_show_open_steps_and_disappear_when_everything_is_done(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics', 'energy']]);
        $this->actingAs($u)->get('/app')->assertOk()->assertSee('Erste Schritte')->assertSee('Legen Sie Ihre erste Strecke an.');
        \App\Modules\LogisticsRadar\Models\LogisticsRoute::create(['user_id' => $u->id, 'name' => 'A', 'mode' => 'see', 'nodes' => [], 'importance' => 'mid']);
        \App\Models\LevelAlert::create(['user_id' => $u->id, 'radar' => 'logistics', 'subject' => 'see', 'min_level' => 'watch']);
        $u->update(['briefing_radars' => ['energy']]);
        $this->get('/app')->assertOk()->assertDontSee('Erste Schritte');
    }

    public function test_supplier_users_get_supplier_steps_empty_hint_and_expiring_documents_on_the_start_page(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['supplier', 'energy']]);
        $this->actingAs($u)->get('/app')->assertOk()->assertSee('Tragen Sie Ihre Lieferanten ein')->assertSee('Noch keine Lieferanten eingetragen')->assertDontSee('Merken Sie sich Sorten');
        $s = \App\Modules\SupplierRadar\Models\Supplier::create(['user_id' => $u->id, 'name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid']);
        \App\Modules\SupplierRadar\Models\SupplierDocument::create(['user_id' => $u->id, 'supplier_id' => $s->id, 'type' => 'ifs', 'valid_until' => now('Europe/Vienna')->addDays(10)->toDateString()]);
        \Illuminate\Support\Facades\Cache::flush();
        $this->get('/app')->assertOk()->assertSee('Ihre Nachweise')->assertSee('IFS Food bei Metall GmbH');
        $other = User::factory()->create(['role' => 'user', 'radars' => ['supplier', 'energy']]);
        $this->actingAs($other)->get('/app')->assertOk()->assertDontSee('IFS Food bei Metall GmbH');
    }

    public function test_help_explains_import_optional_fields_and_documents(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['supplier', 'energy']]);
        $this->actingAs($u)->get('/app/hilfe')->assertOk()->assertSee('Einkaufsanteil')->assertSee('Lagerreichweite')->assertSee('Excel-Vorlage')->assertSee('Sorgfaltspflichten')->assertSee('keine Rechtsberatung');
    }
}
