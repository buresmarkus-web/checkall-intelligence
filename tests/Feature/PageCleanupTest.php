<?php

namespace Tests\Feature;

use App\Models\LevelAlert;
use App\Models\User;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Services\LogisticsRouteImport;
use App\Modules\SupplierRadar\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class PageCleanupTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier', 'logistics']]);
    }

    public function test_findings_are_bundled_one_block_per_entry(): void
    {
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'Altlast', 'country' => 'XX', 'importance' => 'mid']);   // Land falsch UND Warengruppe fehlt
        $html = $this->actingAs($u)->get('/app/lieferanten/meine')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<strong>Altlast</strong> <span class="chip"'), 'ein Eintrag, eine Zeile');
        $this->assertStringContainsString('nicht in unserer Liste', $html);
        $this->assertStringContainsString('Warengruppe und Produkt fehlen', $html);
        $this->assertStringContainsString('1 Eintrag', $html);
    }

    public function test_lists_are_slim_and_settings_live_on_the_detail_pages(): void
    {
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid', 'category' => 'metalle']);
        $r = LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Hamburg → Wien', 'mode' => 'strasse', 'nodes' => [], 'importance' => 'mid', 'from_country' => 'DE', 'to_country' => 'AT']);
        $this->actingAs($u);
        $list = $this->get('/app/lieferanten/meine')->assertOk()->getContent();
        $this->assertStringNotContainsString('aria-label="Wichtigkeit"', $list);
        $this->assertStringNotContainsString('aria-label="Alarm ab Stufe"', $list);
        $this->assertStringNotContainsString('>Löschen<', $list);
        $this->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Wichtigkeit für Ihr Unternehmen')->assertSee('Alarm per E-Mail ab Stufe')->assertSee('Lieferant löschen');
        $this->post('/app/lieferanten/meine/'.$s->id, ['importance' => 'high', 'replacement' => '1'])->assertRedirect();
        $this->assertSame(['high', true], [$s->fresh()->importance, $s->fresh()->replacement]);
        $this->post('/app/alarme', ['radar' => 'supplier', 'subject' => (string) $s->id, 'min_level' => 'elevated'])->assertRedirect();
        $this->get('/app/lieferanten/meine/'.$s->id)->assertSee('value="elevated" selected', false);
        $this->get('/app/logistik/routen/'.$r->id)->assertOk()->assertSee('Alarm per E-Mail ab Stufe')->assertSee('Strecke löschen');
        $this->delete('/app/lieferanten/meine/'.$s->id)->assertRedirect();
        $this->assertNull(Supplier::find($s->id));
    }

    public function test_forms_are_folded_but_open_when_empty_and_the_file_button_is_styled_german(): void
    {
        $u = $this->user();
        $this->actingAs($u);
        $empty = $this->get('/app/lieferanten/meine')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<details class="fold" id="neu"[^>]* open/', $empty, 'leere Liste: Formular offen');
        $this->assertStringContainsString('Datei auswählen', $empty);
        $this->assertStringContainsString('Keine Datei gewählt', $empty);
        Supplier::create(['user_id' => $u->id, 'name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid', 'category' => 'metalle', 'goods' => 'Stahl']);
        $full = $this->get('/app/lieferanten/meine')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/<details class="fold" id="neu"[^>]* open/', $full, 'mit Lieferanten: zugeklappt');
        $this->assertStringContainsString('<summary>Neuer Lieferant</summary>', $full);
        $this->get('/app/logistik/routen')->assertOk()->assertSee('Datei auswählen')->assertSee('<summary>Neue Strecke</summary>', false);
    }

    public function test_start_page_uses_sie_and_a_fitting_title(): void
    {
        $u = $this->user();
        $this->actingAs($u)->get('/app')->assertOk()->assertSee('Ihre Radare')->assertSee('Wählen Sie den Bereich, den Sie beobachten möchten.')->assertDontSee('Wähle den Bereich');
    }

    public function test_excel_header_station_n_is_read_like_the_old_knoten_n(): void
    {
        $p = tempnam(sys_get_temp_dir(), 's').'.xlsx';
        $w = new Writer;
        $w->openToFile($p);
        $w->getCurrentSheet()->setName('Strecken');
        $w->addRow(Row::fromValues(['Verkehrsträger', 'Von Land', 'Nach Land', 'Station 1', 'Station 2', 'Knoten 3']));
        $w->addRow(Row::fromValues(['Lkw', 'Deutschland', 'Österreich', 'Straße: A7', 'A9', 'A3']));
        $w->close();
        $r = app(LogisticsRouteImport::class)->parse($p, 'xlsx');
        @unlink($p);
        $this->assertSame(['road:A7', 'road:A9', 'road:A3'], $r['rows'][0]['nodes']);
        $this->assertSame('Deutschland → Österreich', $r['rows'][0]['name']);
    }
}
