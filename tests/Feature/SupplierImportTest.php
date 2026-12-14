<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\SupplierImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class SupplierImportTest extends TestCase
{
    use RefreshDatabase;

    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach ($this->tmp as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
    }

    /** Excel-Datei aus Zeilen bauen (erstes Blatt „Lieferanten“). */
    private function xlsx(array $rows, string $sheet = 'Lieferanten'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $this->tmp[] = $path;
        $w = new Writer;
        $w->openToFile($path);
        $w->getCurrentSheet()->setName($sheet);
        foreach ($rows as $r) {
            $w->addRow(Row::fromValues($r));
        }
        $w->close();

        return $path;
    }

    private function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
        $this->tmp[] = $path;
        file_put_contents($path, $content);

        return $path;
    }

    private function parse(string $path, array $existing = []): array
    {
        return app(SupplierImport::class)->parse($path, pathinfo($path, PATHINFO_EXTENSION), $existing);
    }

    private function messages(array $r): string
    {
        return implode("\n", array_map(fn ($i) => $i['message'], $r['issues']));
    }

    public function test_good_file_with_aliases_umlauts_and_defaults(): void
    {
        $r = $this->parse($this->xlsx([
            ['Lieferant', 'Land', 'Stadt', 'Produkt', 'Bedeutung', 'Ersatzlieferant'],
            ['Müller & Söhne GmbH', 'Österreich', 'Graz', 'Stahlteile', 'hoch', 'ja'],
            ['Oesterreich Test', 'oesterreich', null, null, null, null],
            ['Textil Co.', ' bangladesch ', 'Dhaka', 'Stoffe', 'Mittel', 'Nein'],
            ['Chip AG', 'Taiwan', '', '', 'niedrig', 'x'],
            ['Spanisch SL', 'Spain', '', '', '', ''],
            ['Kürzel', 'it', '', '', '', ''],
        ]));
        $this->assertSame([], array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'), $this->messages($r));
        $this->assertCount(6, $r['rows']);
        $first = $r['rows'][0];
        unset($first['line']);
        $this->assertSame(['name' => 'Müller & Söhne GmbH', 'country' => 'AT', 'place' => 'Graz', 'goods' => 'Stahlteile', 'category' => null, 'importance' => 'high', 'replacement' => true, 'share_pct' => null, 'stock_days' => null, 'annual_spend' => null, 'note' => null], $first);
        $this->assertSame('mid', $r['rows'][1]['importance']);   // leer = mittel
        $this->assertFalse($r['rows'][1]['replacement']);         // leer = nein
        $this->assertSame('BD', $r['rows'][2]['country']);
        $this->assertSame('TW', $r['rows'][3]['country']);
        $this->assertTrue($r['rows'][3]['replacement']);
        $this->assertSame(['ES', 'IT'], [$r['rows'][4]['country'], $r['rows'][5]['country']]);
    }

    public function test_headers_with_umlauts_are_recognised_in_any_spelling(): void
    {
        foreach (['Priorität', 'Prioritaet', 'PRIORITÄT'] as $h) {
            $r = $this->parse($this->xlsx([['Name', 'Land', $h], ['A GmbH', 'Italien', 'hoch']]));
            $this->assertSame('high', $r['rows'][0]['importance'] ?? null, $h);
        }
    }

    public function test_csv_semicolon_windows_encoding_and_bom_and_comma_are_detected(): void
    {
        $semi = "Name;Land;Ort\r\nBäckerei Süß;Österreich;Wien\r\n";
        $r = $this->parse($this->csv(mb_convert_encoding($semi, 'Windows-1252', 'UTF-8')));   // Excel-Standard „CSV (Trennzeichen-getrennt)“
        $this->assertCount(1, $r['rows'], $this->messages($r));
        $this->assertSame('Bäckerei Süß', $r['rows'][0]['name']);
        $r = $this->parse($this->csv("\xEF\xBB\xBF".$semi));   // UTF-8 mit BOM
        $this->assertSame('Bäckerei Süß', $r['rows'][0]['name']);
        $r = $this->parse($this->csv("Name,Land\n\"Meier, Hans & Co\",Deutschland\n"));
        $this->assertSame('Meier, Hans & Co', $r['rows'][0]['name']);
        $r = $this->parse($this->csv("Name\tLand\nTab GmbH\tFrankreich\n"));
        $this->assertSame('FR', $r['rows'][0]['country']);
    }

    public function test_title_rows_above_header_and_empty_rows_and_example_rows(): void
    {
        $r = $this->parse($this->xlsx([
            ['Meine Lieferantenliste 2026'], [], ['Name', 'Land', 'Wichtigkeit'],
            ['BEISPIEL – Metallwerk Mustermann', 'Italien', 'hoch'],
            [null, null, null],
            ['Echt GmbH', 'Polen', 'mittel'],
        ]));
        $this->assertCount(1, $r['rows']);
        $this->assertSame('Echt GmbH', $r['rows'][0]['name']);
        $this->assertSame(1, $r['skipped_examples']);
        $this->assertSame([], $r['issues']);
    }

    public function test_errors_name_row_column_value_and_what_to_do(): void
    {
        $r = $this->parse($this->xlsx([
            ['Name', 'Land', 'Wichtigkeit', 'Ersatz'],
            ['', 'Italien', '', ''],                       // Zeile 2: Name fehlt
            ['A GmbH', '', '', ''],                        // Zeile 3: Land fehlt
            ['B GmbH', 'Östereich', '', ''],               // Zeile 4: Tippfehler → Vorschlag
            ['C GmbH', 'Atlantis', '', ''],                // Zeile 5: unbekannt
            ['D GmbH', 'Italien', 'sehr hoch', ''],        // Zeile 6: Wichtigkeit
            ['E GmbH', 'Italien', '', 'vielleicht'],       // Zeile 7: Ersatz
            [str_repeat('X', 81), 'Italien', '', ''],      // Zeile 8: zu lang
            ['Gut GmbH', 'Italien', 'hoch', 'ja'],
        ]));
        $this->assertCount(1, $r['rows']);
        $errs = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'));
        $this->assertCount(7, $errs);
        $by = array_column($errs, null, 'row');
        $this->assertSame('Name', $by[2]['column']);
        $this->assertStringContainsString('leer', $by[2]['message']);
        $this->assertSame('Land', $by[3]['column']);
        $this->assertStringContainsString('Meinten Sie „Österreich“', $by[4]['message']);
        $this->assertSame('Atlantis', $by[5]['value']);
        $this->assertStringContainsString('Blatt „Listen“', $by[5]['message']);
        $this->assertStringContainsString('hoch, mittel, niedrig', $by[6]['message']);
        $this->assertStringContainsString('ja oder nein', $by[7]['message']);
        $this->assertStringContainsString('81', $by[8]['message']);
    }

    public function test_duplicates_in_file_and_existing_suppliers_are_skipped_with_a_note(): void
    {
        $r = $this->parse($this->xlsx([
            ['Name', 'Land'],
            ['Doppelt GmbH', 'Italien'], ['  doppelt gmbh ', 'IT'], ['Schon da AG', 'Spanien'], ['Neu AG', 'Spanien'],
        ]), [app(SupplierImport::class)->key('Schon da AG', 'ES')]);
        $this->assertSame(['Doppelt GmbH', 'Neu AG'], array_column($r['rows'], 'name'));
        $w = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'warning'));
        $this->assertCount(2, $w);
        $this->assertStringContainsString('doppelt', strtolower($w[0]['message']));
        $this->assertStringContainsString('bereits', $w[1]['message']);
    }

    public function test_structural_problems_give_one_clear_message_and_never_an_exception(): void
    {
        $cases = [
            'keine Kopfzeile' => [$this->xlsx([['foo', 'bar'], ['a', 'b']]), 'Kopfzeile'],
            'Land-Spalte fehlt' => [$this->xlsx([['Name', 'Ort'], ['a', 'b']]), 'Land'],
            'leere Datei' => [$this->xlsx([[]]), 'keine Daten'],
            'nur Kopfzeile' => [$this->xlsx([['Name', 'Land']]), 'keine Lieferanten'],
            'Text als xlsx' => [$this->renamed('das ist kein excel', 'xlsx'), 'keine gültige Excel'],
            'Excel als csv' => [$this->renamed(file_get_contents($this->xlsx([['Name', 'Land']])), 'csv'), 'Excel-Datei'],
            'Binärmüll csv' => [$this->renamed(random_bytes(300)."\0\0", 'csv'), 'keine Textdatei'],
            'altes xls' => [$this->renamed('x', 'xls'), '.xlsx'],
            'pdf' => [$this->renamed('%PDF-1.4', 'pdf'), 'xlsx'],
        ];
        foreach ($cases as $label => [$path, $needle]) {
            $r = $this->parse($path);
            $this->assertNotNull($r['fatal'], $label);
            $this->assertStringContainsString($needle, $r['fatal'], $label.': '.$r['fatal']);
            $this->assertSame([], $r['rows'], $label);
        }
    }

    private function renamed(string $content, string $ext): string
    {
        $p = tempnam(sys_get_temp_dir(), 'imp').'.'.$ext;
        $this->tmp[] = $p;
        file_put_contents($p, $content);

        return $p;
    }

    public function test_row_limit(): void
    {
        config(['supplier.import.max_rows' => 3]);
        $r = $this->parse($this->xlsx([['Name', 'Land'], ['A', 'Italien'], ['B', 'Italien'], ['C', 'Italien'], ['D', 'Italien']]));
        $this->assertStringContainsString('3', (string) $r['fatal']);
    }

    public function test_special_characters_are_cleaned_and_formulas_stay_harmless_text(): void
    {
        $r = $this->parse($this->xlsx([
            ['Name', 'Land', 'Ware'],
            ["Zero\u{200B}Width\u{00A0}GmbH\t\n", 'Italien', "Zeile1\nZeile2"],
            ['=HYPERLINK("http://x")', 'Italien', ''],
            ['<script>alert(1)</script> AG', 'Italien', ''],
            ['北京工厂 Beijing', 'China', ''],
            ["Emoji 🍎 Obst", 'Spanien', ''],
        ]));
        $this->assertCount(5, $r['rows'], $this->messages($r));
        $this->assertSame('ZeroWidth GmbH', $r['rows'][0]['name']);
        $this->assertSame('Zeile1 Zeile2', $r['rows'][0]['goods']);
        $this->assertSame('北京工厂 Beijing', $r['rows'][3]['name']);
    }

    public function test_template_is_downloadable_and_reimports_as_only_examples(): void
    {
        $u = $this->user();
        $res = $this->actingAs($u)->get('/app/lieferanten/meine/vorlage.xlsx');
        $res->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('content-type'));
        $f = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $this->tmp[] = $f;
        file_put_contents($f, $res->streamedContent());
        $r = $this->parse($f);
        $this->assertNull($r['fatal']);
        $this->assertSame([], $r['rows']);
        $this->assertGreaterThanOrEqual(3, $r['skipped_examples']);
        // Dropdowns: Datenüberprüfung im Blatt „Lieferanten“, gültiges XML, Listen verweisen auf das Blatt „Listen“
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($f));
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'Blatt-XML muss gültig bleiben');
        $dv = $doc->dataValidations->dataValidation;
        $this->assertCount(6, $dv);
        $this->assertStringContainsString('Listen!$A$2:$A$', (string) $dv[0]->formula1);
        $this->assertSame('"hoch,mittel,niedrig"', (string) $dv[2]->formula1);
        $this->assertSame('decimal', (string) $dv[4]['type']);
        $this->actingAs($u)->get('/app/lieferanten/meine/vorlage.csv')->assertOk()->assertSee('"Name";"Land"', false);
    }

    public function test_upload_preview_confirm_flow_creates_only_own_valid_rows(): void
    {
        $u = $this->user();
        $o = $this->user();
        Supplier::create(['user_id' => $o->id, 'name' => 'Fremd AG', 'country' => 'IT', 'importance' => 'low']);
        Supplier::create(['user_id' => $u->id, 'name' => 'Schon da AG', 'country' => 'ES', 'importance' => 'low']);
        $path = $this->xlsx([['Name', 'Land', 'Wichtigkeit'], ['Neu AG', 'Italien', 'hoch'], ['Schon da AG', 'Spanien', ''], ['Fehler AG', 'Atlantis', ''], ['Fremd AG', 'Italien', '']]);
        $file = UploadedFile::fake()->createWithContent('lieferanten.xlsx', file_get_contents($path));
        $this->actingAs($u);
        $this->post('/app/lieferanten/meine/import', ['datei' => $file])->assertRedirect('/app/lieferanten/meine/import');
        $this->get('/app/lieferanten/meine/import')->assertOk()->assertSee('Neu AG')->assertSee('Atlantis')->assertSee('bereits')->assertSee('2 Lieferanten bereit', false);
        $this->assertSame(1, Supplier::where('user_id', $u->id)->count());   // noch nichts importiert
        $this->post('/app/lieferanten/meine/import/bestaetigen')->assertRedirect('/app/lieferanten/meine');
        $this->assertSame(['Schon da AG', 'Neu AG', 'Fremd AG'], Supplier::where('user_id', $u->id)->orderBy('id')->pluck('name')->all());   // „Fremd AG“ gehört einem anderen Nutzer: kein Duplikat für mich
        $this->assertSame(1, Supplier::where('user_id', $o->id)->count());
        $this->post('/app/lieferanten/meine/import/bestaetigen')->assertRedirect('/app/lieferanten/meine');   // zweites Mal: nichts mehr da, kein Absturz
        $this->assertSame(3, Supplier::where('user_id', $u->id)->count());
        // die Vorschau eines anderen Nutzers ist nicht sichtbar
        $this->actingAs($o)->get('/app/lieferanten/meine/import')->assertRedirect();
    }

    public function test_upload_errors_are_friendly(): void
    {
        $u = $this->user();
        $this->actingAs($u);
        $this->post('/app/lieferanten/meine/import', [])->assertSessionHasErrors('datei');
        $this->post('/app/lieferanten/meine/import', ['datei' => UploadedFile::fake()->create('big.xlsx', 3000)])->assertSessionHasErrors('datei');
        $this->post('/app/lieferanten/meine/import', ['datei' => UploadedFile::fake()->createWithContent('kaputt.xlsx', 'kein excel')])->assertRedirect();
        $this->get('/app/lieferanten/meine/import')->assertOk()->assertSee('keine gültige Excel');
        $this->assertSame(0, Supplier::count());
    }

    public function test_total_supplier_limit(): void
    {
        config(['supplier.import.max_suppliers' => 2]);
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'Eins', 'country' => 'IT', 'importance' => 'low']);
        $path = $this->xlsx([['Name', 'Land'], ['Zwei', 'Italien'], ['Drei', 'Italien']]);
        $this->actingAs($u)->post('/app/lieferanten/meine/import', ['datei' => UploadedFile::fake()->createWithContent('l.xlsx', file_get_contents($path))]);
        $this->post('/app/lieferanten/meine/import/bestaetigen');
        $this->assertSame(2, Supplier::where('user_id', $u->id)->count());   // höchstens 2 insgesamt
    }
}
