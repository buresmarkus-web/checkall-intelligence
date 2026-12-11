<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Services\LogisticsNodes;
use App\Modules\LogisticsRadar\Services\LogisticsRouteImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class LogisticsRouteImportTest extends TestCase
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
        return User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
    }

    private function xlsx(array $rows, string $sheet = 'Strecken'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rt').'.xlsx';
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

    private function parse(string $path, array $existing = []): array
    {
        return app(LogisticsRouteImport::class)->parse($path, 'xlsx', $existing);
    }

    private function errors(array $r): array
    {
        return array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'));
    }

    public function test_good_file_with_von_nach_knoten_columns_and_auto_names(): void
    {
        $r = $this->parse($this->xlsx([
            ['Name', 'Verkehrsträger', 'Von Land', 'Von Ort', 'Nach Land', 'Nach Ort', 'Station 1', 'Station 2', 'Station 3', 'Wichtigkeit'],
            ['Hamburg → Wien', 'Lkw', 'Deutschland', 'Hamburg', 'Österreich', 'Wien', 'Straße: A7', 'a9', 'A3', 'hoch'],
            ['', 'Seefracht', 'China', 'Shanghai', 'Niederlande', 'Rotterdam', 'See: Hamburg', 'Rotterdam', '', ''],
            ['Luft', 'Luft', 'USA', '', 'DE', '', 'EDDF', '', '', 'niedrig'],
            ['Nur Verkehrsträger', 'Straße (Lkw)', 'Italien', '', 'Spanien', '', '', '', '', ''],
        ]));
        $this->assertSame([], $this->errors($r), json_encode($r['issues']));
        $this->assertCount(4, $r['rows']);
        $a = $r['rows'][0];
        $this->assertSame(['strasse', 'high', ['road:A7', 'road:A9', 'road:A3'], 'DE', 'Hamburg', 'AT', 'Wien'], [$a['mode'], $a['importance'], $a['nodes'], $a['from_country'], $a['from_place'], $a['to_country'], $a['to_place']]);
        $b = $r['rows'][1];
        $this->assertSame('Shanghai, China → Rotterdam, Niederlande', $b['name'], 'Name leer: aus Von und Nach gebildet');
        $this->assertSame(['port:port446', 'port:port1114'], $b['nodes']);
        $this->assertSame(['US', null, 'DE', ['airport:EDDF']], [$r['rows'][2]['from_country'], $r['rows'][2]['from_place'], $r['rows'][2]['to_country'], $r['rows'][2]['nodes']]);
        $this->assertSame('Nur Verkehrsträger', $r['rows'][3]['name']);
    }

    public function test_old_single_knoten_column_still_works(): void
    {
        $r = $this->parse($this->xlsx([['Name', 'Verkehrsträger', 'Von Land', 'Nach Land', 'Knoten'], ['X', 'Lkw', 'Deutschland', 'Österreich', "A7; A9\nA3"]]));
        $this->assertSame([], $this->errors($r), json_encode($r['issues']));
        $this->assertSame(['road:A7', 'road:A9', 'road:A3'], $r['rows'][0]['nodes']);
    }

    public function test_errors_say_row_column_and_what_fits(): void
    {
        $h = ['Name', 'Verkehrsträger', 'Von Land', 'Nach Land', 'Knoten 1', 'Wichtigkeit'];
        $r = $this->parse($this->xlsx([
            $h,
            ['A', '', 'Deutschland', 'Österreich', '', ''],            // 2 Verkehrsträger fehlt
            ['B', 'Rakete', 'Deutschland', 'Österreich', '', ''],      // 3 unbekannt
            ['C', 'Lkw', '', 'Österreich', '', ''],                    // 4 Von Land fehlt
            ['D', 'Lkw', 'Deutschland', 'Atlantis', '', ''],           // 5 Nach Land unbekannt
            ['E', 'Lkw', 'Deutschlnad', 'Österreich', '', ''],         // 6 Tippfehler → Vorschlag
            ['F', 'Lkw', 'Deutschland', 'Österreich', 'A77', ''],      // 7 Knoten unbekannt
            ['G', 'Lkw', 'Deutschland', 'Österreich', 'Hamburg', ''],  // 8 Knoten gehört zu See
            ['H', 'Lkw', 'Deutschland', 'Österreich', 'See: Hamburg', ''],   // 9 Präfix passt nicht
            ['I', 'Lkw', 'Deutschland', 'Österreich', 'A7', 'extrem'], // 10 Wichtigkeit
            [str_repeat('N', 81), 'Lkw', 'Deutschland', 'Österreich', '', ''],   // 11 Name zu lang
            ['Gut', 'Lkw', 'Deutschland', 'Österreich', 'A7', 'hoch'],
        ]));
        $this->assertCount(1, $r['rows']);
        $by = array_column($this->errors($r), null, 'row');
        $this->assertSame([2, 3, 4, 5, 6, 7, 8, 9, 10, 11], array_keys($by));
        $this->assertStringContainsString('Straße (Lkw), Schiene, See, Binnenschiff, Luft', $by[3]['message']);
        $this->assertSame('Von Land', $by[4]['column']);
        $this->assertSame('Nach Land', $by[5]['column']);
        $this->assertStringContainsString('Meinten Sie „Deutschland“', $by[6]['message']);
        $this->assertStringContainsString('Blatt „Listen“', $by[7]['message']);
        $this->assertStringContainsString('nicht zum Verkehrsträger', $by[8]['message']);
        $this->assertStringContainsString('nicht zum Verkehrsträger', $by[9]['message']);
        $this->assertStringContainsString('hoch, mittel, niedrig', $by[10]['message']);
        $this->assertSame('Station 1', $by[7]['column']);
    }

    public function test_duplicates_skipped_and_template_reimports_as_examples_only(): void
    {
        $h = ['Name', 'Verkehrsträger', 'Von Land', 'Nach Land'];
        $r = $this->parse($this->xlsx([$h, ['Doppelt', 'Lkw', 'DE', 'AT'], [' doppelt ', 'Straße', 'DE', 'AT'], ['Schon da', 'See', 'DE', 'AT'], ['Neu', 'See', 'DE', 'AT']]), [app(LogisticsRouteImport::class)->key('Schon da', 'see')]);
        $this->assertSame(['Doppelt', 'Neu'], array_column($r['rows'], 'name'));
        $this->assertCount(2, array_filter($r['issues'], fn ($i) => $i['severity'] === 'warning'));

        $u = $this->user();
        $res = $this->actingAs($u)->get('/app/logistik/routen/vorlage.xlsx')->assertOk();
        $f = tempnam(sys_get_temp_dir(), 'rt').'.xlsx';
        $this->tmp[] = $f;
        file_put_contents($f, $res->streamedContent());
        $t = $this->parse($f);
        $this->assertNull($t['fatal']);
        $this->assertSame([], $t['rows']);
        $this->assertGreaterThanOrEqual(3, $t['skipped_examples']);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($f));
        $doc = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        $this->assertNotFalse($doc);
        $this->assertGreaterThanOrEqual(5, count($doc->dataValidations->dataValidation), 'Dropdowns für Verkehrsträger, Länder, Knoten 1–6, Wichtigkeit');
        $this->get('/app/logistik/routen/vorlage.csv')->assertOk()->assertSee('"Name";"Verkehrsträger";"Von Land"', false);
    }

    public function test_broken_files_give_one_message(): void
    {
        foreach ([['das ist kein excel', 'keine gültige Excel'], ['', 'leer']] as [$content, $needle]) {
            $p = tempnam(sys_get_temp_dir(), 'rt').'.xlsx';
            $this->tmp[] = $p;
            file_put_contents($p, $content);
            $r = $this->parse($p);
            $this->assertStringContainsString($needle, (string) $r['fatal']);
        }
        $r = $this->parse($this->xlsx([['Name', 'Ort'], ['a', 'b']]));
        $this->assertStringContainsString('Verkehrsträger', (string) $r['fatal']);
        $r = $this->parse($this->xlsx([['Name', 'Verkehrsträger'], ['a', 'Lkw']]));
        $this->assertStringContainsString('Von Land', (string) $r['fatal']);
        $this->assertStringContainsString('Nach Land', (string) $r['fatal']);
    }

    public function test_upload_preview_confirm_flow_is_private_and_idempotent(): void
    {
        $u = $this->user();
        $o = $this->user();
        LogisticsRoute::create(['user_id' => $o->id, 'name' => 'Fremd', 'mode' => 'see', 'nodes' => [], 'importance' => 'low']);
        $path = $this->xlsx([['Name', 'Verkehrsträger', 'Von Land', 'Nach Land', 'Knoten 1', 'Knoten 2'], ['Hamburg → Wien', 'Lkw', 'Deutschland', 'Österreich', 'A7', 'A9'], ['Fremd', 'See', 'DE', 'NL', '', ''], ['Kaputt', 'Rakete', 'DE', 'NL', '', '']]);
        $this->actingAs($u)->post('/app/logistik/routen/import', ['datei' => UploadedFile::fake()->createWithContent('s.xlsx', file_get_contents($path))])->assertRedirect('/app/logistik/routen/import');
        $this->get('/app/logistik/routen/import')->assertOk()->assertSee('Hamburg → Wien')->assertSee('Rakete')->assertSee('2 Strecken bereit', false);
        $this->assertSame(0, LogisticsRoute::where('user_id', $u->id)->count());
        $this->post('/app/logistik/routen/import/bestaetigen')->assertRedirect('/app/logistik/routen');
        $this->assertSame(['Hamburg → Wien', 'Fremd'], LogisticsRoute::where('user_id', $u->id)->orderBy('id')->pluck('name')->all());
        $first = LogisticsRoute::where('user_id', $u->id)->orderBy('id')->first();
        $this->assertSame(['road:A7', 'road:A9'], $first->nodes);
        $this->assertSame(['DE', 'AT'], [$first->from_country, $first->to_country]);
        $this->post('/app/logistik/routen/import/bestaetigen')->assertRedirect('/app/logistik/routen');
        $this->assertSame(2, LogisticsRoute::where('user_id', $u->id)->count());
        $this->actingAs($o)->get('/app/logistik/routen/import')->assertRedirect();
        $this->post('/app/logistik/routen/import', [])->assertSessionHasErrors('datei');
        $this->get('/app/logistik/routen')->assertOk()->assertSee('Routen auf einmal', false);
    }

    public function test_catalog_names_are_found_for_every_mode(): void
    {
        foreach (app(LogisticsNodes::class)->catalog() as $mode => $items) {
            if ($items === []) {
                continue;
            }
            $name = array_values($items)[0];
            $r = $this->parse($this->xlsx([['Name', 'Verkehrsträger', 'Von Land', 'Nach Land', 'Knoten 1'], ['T', config("logisticsradar_methodik.modes.$mode.name"), 'DE', 'AT', $name]]));
            $this->assertSame([], $this->errors($r), "$mode: $name ".json_encode($r['issues']));
            $this->assertSame([array_keys($items)[0]], $r['rows'][0]['nodes'], $mode);
        }
    }

    public function test_form_needs_start_and_destination_builds_the_name_and_everything_is_editable_by_the_owner_only(): void
    {
        $u = $this->user();
        $o = $this->user();
        $this->actingAs($u);
        $this->post('/app/logistik/routen', ['mode' => 'strasse', 'importance' => 'mid', 'from_country' => '', 'to_country' => 'AT'])->assertSessionHasErrors('from_country');
        $this->post('/app/logistik/routen', ['mode' => 'strasse', 'importance' => 'mid', 'from_country' => 'DE', 'to_country' => 'ZZ'])->assertSessionHasErrors('to_country');
        $this->post('/app/logistik/routen', ['mode' => 'strasse', 'importance' => 'mid', 'name' => '', 'from_country' => 'DE', 'from_place' => 'Hamburg', 'to_country' => 'AT', 'to_place' => 'Wien'])->assertRedirect();
        $r = LogisticsRoute::first();
        $this->assertSame('Hamburg, Deutschland → Wien, Österreich', $r->name);
        $this->get('/app/logistik/routen')->assertOk()->assertSee('Hamburg, Deutschland → Wien, Österreich', false);
        $this->get('/app/logistik/routen/'.$r->id)->assertOk()->assertSee('Verkehrsträger und Stationen ändern Sie', false);
        $this->post('/app/logistik/routen/'.$r->id, ['from_country' => 'PL', 'from_place' => 'Danzig', 'name' => 'Ostsee-Lkw'])->assertRedirect();
        $f = $r->fresh();
        $this->assertSame(['PL', 'Danzig', 'Ostsee-Lkw'], [$f->from_country, $f->from_place, $f->name]);
        $this->post('/app/logistik/routen/'.$r->id, ['to_country' => 'ZZ'])->assertSessionHasErrors('to_country');
        $this->actingAs($o)->get('/app/logistik/routen/'.$r->id)->assertNotFound();
        $this->post('/app/logistik/routen/'.$r->id, ['name' => 'Hack'])->assertForbidden();
    }
}
