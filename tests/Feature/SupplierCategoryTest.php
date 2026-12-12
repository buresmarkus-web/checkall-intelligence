<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\SupplierCategories;
use App\Modules\SupplierRadar\Services\SupplierImport;
use App\Support\LevelAlertRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class SupplierCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier', 'energy']]);
    }

    public function test_categories_are_a_fixed_list_with_unique_labels(): void
    {
        $all = SupplierCategories::all();
        $this->assertArrayHasKey('metalle', $all);
        $this->assertArrayHasKey('sonstiges', $all);
        $this->assertCount(count($all), array_unique(array_map(fn ($l) => mb_strtolower($l), $all)));
        $this->assertSame('metalle', SupplierCategories::find(' Metalle (Stahl, Nichteisen) '));
        $this->assertSame('metalle', SupplierCategories::find('METALLE'));
        $this->assertNull(SupplierCategories::find('Raumschiffe'));
        $this->assertSame('Metalle (Stahl, Nichteisen) · Stahlteile', SupplierCategories::what('metalle', 'Stahlteile'));
        $this->assertSame('Stahlteile', SupplierCategories::what(null, 'Stahlteile'));
        $this->assertSame('', SupplierCategories::what(null, null));
    }

    public function test_form_saves_category_and_product_and_validates(): void
    {
        $u = $this->user();
        $this->actingAs($u);
        $this->post('/app/lieferanten/meine', ['name' => 'A GmbH', 'country' => 'IT', 'importance' => 'mid', 'category' => 'metalle', 'goods' => 'Stahlteile'])->assertRedirect();
        $this->assertSame(['metalle', 'Stahlteile'], [Supplier::first()->category, Supplier::first()->goods]);
        $this->post('/app/lieferanten/meine', ['name' => 'B', 'country' => 'IT', 'importance' => 'mid', 'category' => 'raumschiffe'])->assertSessionHasErrors('category');
        $this->post('/app/lieferanten/meine', ['name' => 'C', 'country' => 'IT', 'importance' => 'mid', 'category' => ''])->assertSessionHasNoErrors();
        $this->assertNull(Supplier::where('name', 'C')->first()->category);
    }

    public function test_everything_can_be_edited_later_but_only_by_the_owner(): void
    {
        $u = $this->user();
        $o = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Tippfehler GmbH', 'country' => 'IT', 'importance' => 'mid']);
        $this->actingAs($u)->post('/app/lieferanten/meine/'.$s->id, ['name' => 'Korrekt GmbH', 'country' => 'ES', 'place' => 'Valencia', 'category' => 'kunststoff', 'goods' => 'Folien'])->assertRedirect();
        $f = $s->fresh();
        $this->assertSame(['Korrekt GmbH', 'ES', 'Valencia', 'kunststoff', 'Folien'], [$f->name, $f->country, $f->place, $f->category, $f->goods]);
        $this->post('/app/lieferanten/meine/'.$s->id, ['country' => 'ZZ'])->assertSessionHasErrors('country');
        $this->post('/app/lieferanten/meine/'.$s->id, ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($o)->post('/app/lieferanten/meine/'.$s->id, ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($u)->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Korrekt GmbH')->assertSee('Valencia')->assertSee('Folien');
    }

    public function test_category_and_product_show_on_every_page_that_names_the_supplier(): void
    {
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Stahl AG', 'country' => 'IT', 'importance' => 'mid', 'category' => 'metalle', 'goods' => 'Stahlteile']);
        $this->actingAs($u);
        foreach (['/app/lieferanten', '/app/lieferanten/meine', '/app/lieferanten/laender', '/app/lieferanten/szenario?land=IT', '/app/lieferanten/meine/'.$s->id] as $url) {
            $this->get($url)->assertOk()->assertSee('Stahl AG')->assertSee('Stahlteile', false);
        }
        $this->get('/app/lieferanten/laender')->assertSee('Metalle (Stahl, Nichteisen)', false);
        $this->assertStringContainsString('Stahlteile', LevelAlertRunner::subjects($u->id)['supplier'][(string) $s->id]);
        $briefing = collect(app(\App\Support\WeeklyBriefing::class)->forUser($u, ['supplier'])['sections'])->first();
        $this->assertNotNull($briefing);
        $csv = $this->get('/app/lieferanten/export/csv')->getContent();
        $this->assertStringContainsString('Warengruppe', $csv);
        $this->assertStringContainsString('Metalle (Stahl, Nichteisen)', $csv);
    }

    private function xlsx(array $rows): string
    {
        $p = tempnam(sys_get_temp_dir(), 'c').'.xlsx';
        $w = new Writer;
        $w->openToFile($p);
        $w->getCurrentSheet()->setName('Lieferanten');
        foreach ($rows as $r) {
            $w->addRow(Row::fromValues($r));
        }
        $w->close();

        return $p;
    }

    public function test_import_reads_category_and_product_and_names_wrong_categories(): void
    {
        $p = $this->xlsx([['Name', 'Land', 'Warengruppe', 'Produkt'], ['A', 'Italien', 'Metalle (Stahl, Nichteisen)', 'Stahlteile'], ['B', 'Italien', 'kunststoff', ''], ['C', 'Italien', '', ''], ['D', 'Italien', 'Metale', '']]);
        $r = app(SupplierImport::class)->parse($p, 'xlsx');
        @unlink($p);
        $this->assertSame([['metalle', 'Stahlteile'], ['kunststoff', null], [null, null]], array_map(fn ($x) => [$x['category'], $x['goods']], $r['rows']));
        $e = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'));
        $this->assertCount(1, $e);
        $this->assertSame('Warengruppe', $e[0]['column']);
        $this->assertStringContainsString('Meinten Sie „Metalle (Stahl, Nichteisen)“', $e[0]['message']);
        $this->assertStringContainsString('Blatt „Listen“', $e[0]['message']);
        $this->assertContains('Warengruppe', \App\Modules\SupplierRadar\Services\SupplierImportTemplate::HEADER);
        $this->assertContains('Produkt', \App\Modules\SupplierRadar\Services\SupplierImportTemplate::HEADER);
    }

    public function test_garden_trade_categories_exist_and_fertiliser_points_to_the_commodity_prices(): void
    {
        $all = SupplierCategories::all();
        $this->assertSame(['Blumen und Pflanzen', 'Erde und Substrate', 'Dünger und Pflanzenschutz'], [$all['blumen_pflanzen'], $all['erde_substrate'], $all['duenger']]);
        $this->assertSame('blumen_pflanzen', SupplierCategories::find('blumen und pflanzen'));
        $u = User::factory()->create(['role' => 'user', 'radars' => ['supplier', 'commodity']]);
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Dünger AG', 'country' => 'DE', 'importance' => 'mid', 'category' => 'duenger']);
        $p = Supplier::create(['user_id' => $u->id, 'name' => 'Gärtnerei', 'country' => 'NL', 'importance' => 'mid', 'category' => 'blumen_pflanzen']);
        $this->actingAs($u);
        $this->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Düngerpreise im Blick behalten')->assertSee('Düngemittel öffnen')->assertSee('keine Preisdaten', false);
        $this->get('/app/lieferanten/meine/'.$p->id)->assertOk()->assertDontSee('Düngerpreise im Blick behalten');
        $this->get('/app/rohstoffe/liste?gruppe=duenger')->assertOk()->assertSee('Harnstoff');
        $only = User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
        $t = Supplier::create(['user_id' => $only->id, 'name' => 'Dünger 2', 'country' => 'DE', 'importance' => 'mid', 'category' => 'duenger']);
        $this->actingAs($only)->get('/app/lieferanten/meine/'.$t->id)->assertOk()->assertSee('Düngerpreise im Blick behalten')->assertDontSee('Düngemittel öffnen');
    }
}
