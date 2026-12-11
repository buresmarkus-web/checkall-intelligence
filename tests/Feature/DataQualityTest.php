<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\DataQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataQualityTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $radars = ['supplier', 'logistics']): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => $radars]);
    }

    private function supplier(User $u, array $a = []): Supplier
    {
        return Supplier::create($a + ['user_id' => $u->id, 'name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid', 'category' => 'metalle', 'goods' => 'Stahl']);
    }

    private function route(User $u, array $a = []): LogisticsRoute
    {
        return LogisticsRoute::create($a + ['user_id' => $u->id, 'name' => 'A → B', 'mode' => 'strasse', 'nodes' => ['road:A7'], 'importance' => 'mid', 'from_country' => 'DE', 'to_country' => 'AT']);
    }

    public function test_clean_data_has_no_findings(): void
    {
        $u = $this->user();
        $this->supplier($u);
        $this->route($u);
        $this->assertSame([], app(DataQuality::class)->forUser($u->id));
    }

    public function test_supplier_findings_say_what_is_wrong_and_where_to_fix_it(): void
    {
        $u = $this->user();
        $bad = $this->supplier($u, ['name' => 'Altlast', 'country' => 'XX']);                        // unbekanntes Land
        $nocat = $this->supplier($u, ['name' => 'Ohne Gruppe', 'category' => null, 'goods' => null]); // keine Warengruppe/Produkt
        $this->supplier($u, ['name' => 'Doppelt GmbH']);
        $this->supplier($u, ['name' => ' doppelt gmbh ']);                                            // Duplikat
        $this->supplier($u, ['name' => 'X', 'category' => 'metalle']);                                // zu kurzer Name
        $this->supplier($u, ['name' => 'Alte Gruppe', 'category' => 'gibt_es_nicht']);                // Warengruppe nicht mehr in Liste
        $f = app(DataQuality::class)->forUser($u->id);
        $by = collect($f)->groupBy('subject');
        $this->assertSame('fix', $by['Altlast'][0]['severity']);
        $this->assertStringContainsString('Land', $by['Altlast'][0]['message']);
        $this->assertSame(route('supplier.show', $bad->id), $by['Altlast'][0]['url']);
        $this->assertSame('hint', $by['Ohne Gruppe'][0]['severity']);
        $this->assertStringContainsString('Warengruppe', $by['Ohne Gruppe'][0]['message']);
        $this->assertTrue(collect($f)->contains(fn ($x) => str_contains($x['message'], 'doppelt')));
        $this->assertTrue(collect($f)->contains(fn ($x) => $x['subject'] === 'X' && str_contains($x['message'], 'Name')));
        $this->assertTrue(collect($f)->contains(fn ($x) => $x['subject'] === 'Alte Gruppe' && str_contains($x['message'], 'Warengruppe')));
        $this->assertSame($nocat->id, collect($f)->firstWhere('subject', 'Ohne Gruppe')['id']);
    }

    public function test_route_findings_start_destination_nodes_and_mode(): void
    {
        $u = $this->user();
        $this->route($u, ['name' => 'Alt ohne Ende', 'from_country' => null, 'to_country' => null]);
        $this->route($u, ['name' => 'Falsches Land', 'from_country' => 'QQ']);
        $this->route($u, ['name' => 'Knoten weg', 'nodes' => ['road:A99999']]);
        $this->route($u, ['name' => 'Knoten passt nicht', 'nodes' => ['port:port446']]);   // Hafen bei Straße
        $this->route($u, ['name' => 'Alte Art', 'mode' => 'teleport', 'nodes' => []]);
        $f = collect(app(DataQuality::class)->forUser($u->id))->groupBy('subject');
        $this->assertSame('fix', $f['Alt ohne Ende'][0]['severity']);
        $this->assertStringContainsString('Start und Ziel', $f['Alt ohne Ende'][0]['message']);
        $this->assertStringContainsString('Land', $f['Falsches Land'][0]['message']);
        $this->assertStringContainsString('nicht mehr', $f['Knoten weg'][0]['message']);
        $this->assertStringContainsString('passt nicht', $f['Knoten passt nicht'][0]['message']);
        $this->assertStringContainsString('Verkehrsträger', $f['Alte Art'][0]['message']);
        $this->assertSame(route('logistics.routes.edit', LogisticsRoute::where('name', 'Alt ohne Ende')->first()->id), $f['Alt ohne Ende'][0]['url']);
    }

    public function test_findings_only_for_the_owner_and_shown_on_the_lists_and_start_page(): void
    {
        $u = $this->user();
        $o = $this->user();
        $this->supplier($u, ['name' => 'Altlast', 'country' => 'XX']);
        $this->route($u, ['name' => 'Alt ohne Ende', 'from_country' => null, 'to_country' => null]);
        $this->supplier($o, ['name' => 'Fremd']);
        $this->actingAs($u);
        $this->get('/app/lieferanten/meine')->assertOk()->assertSee('Bitte prüfen')->assertSee('Altlast')->assertDontSee('Fremd');
        $this->get('/app/logistik/routen')->assertOk()->assertSee('Bitte prüfen')->assertSee('Alt ohne Ende')->assertSee('Start und Ziel');
        $this->get('/app')->assertOk()->assertSee('Jetzt prüfen')->assertSee('2 Einträge brauchen', false);
        $this->actingAs($o)->get('/app/lieferanten/meine')->assertOk()->assertDontSee('Altlast')->assertDontSee('Bitte prüfen');
    }

    public function test_admin_sees_only_counts_never_names(): void
    {
        $u = $this->user();
        $this->supplier($u, ['name' => 'Altlast', 'country' => 'XX']);
        $this->route($u, ['name' => 'Alt ohne Ende', 'from_country' => null, 'to_country' => null]);
        $t = app(DataQuality::class)->totals();
        $this->assertSame(['suppliers' => 1, 'routes' => 1, 'fix' => 2, 'hint' => 0, 'users' => 1], $t);
    }
}
