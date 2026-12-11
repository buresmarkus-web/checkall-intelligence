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

    public function test_good_file_with_synonyms_and_several_nodes_per_cell(): void
    {
        $r = $this->parse($this->xlsx([
            ['Strecke', 'Verkehrsmittel', 'Knoten', 'Wichtigkeit'],
            ['Hamburg → Wien', 'Lkw', "A7; a9 ,A3", 'hoch'],
            ['Container Asien', 'Seefracht', 'Hamburg | Rotterdam', ''],
            ['Luftfracht FRA', 'Luft', 'EDDF', 'niedrig'],
            ['Nur Verkehrsträger', 'Straße (Lkw)', '', ''],
            ['Mit Zeilenumbruch', 'Straße', "A8\nA6", ''],
        ]));
        $this->assertSame([], $this->errors($r), json_encode($r['issues']));
        $this->assertCount(5, $r['rows']);
        $this->assertSame(['strasse', 'high', ['road:A7', 'road:A9', 'road:A3']], [$r['rows'][0]['mode'], $r['rows'][0]['importance'], $r['rows'][0]['nodes']]);
        $this->assertSame(['see', 'mid', ['port:port446', 'port:port1114']], [$r['rows'][1]['mode'], $r['rows'][1]['importance'], $r['rows'][1]['nodes']]);
        $this->assertSame(['luft', ['airport:EDDF']], [$r['rows'][2]['mode'], $r['rows'][2]['nodes']]);
        $this->assertSame([], $r['rows'][3]['nodes']);
        $this->assertSame(['road:A8', 'road:A6'], $r['rows'][4]['nodes']);
    }

    public function test_errors_say_row_column_and_what_fits(): void
    {
        $r = $this->parse($this->xlsx([
            ['Name', 'Verkehrsträger', 'Knoten', 'Wichtigkeit'],
            ['', 'Lkw', '', ''],                      // 2 Name fehlt
            ['A', '', '', ''],                        // 3 Verkehrsträger fehlt
            ['B', 'Rakete', '', ''],                  // 4 unbekannt
            ['C', 'Lkw', 'A77', ''],                  // 5 Knoten unbekannt
            ['D', 'Lkw', 'Hamburg', ''],              // 6 Knoten gehört zu See
            ['E', 'Lkw', 'A7', 'extrem'],             // 7 Wichtigkeit
            ['F', 'Lkw', implode(';', array_fill(0, 13, 'A7')), ''],   // 8 zu viele Knoten
            ['Gut', 'Lkw', 'A7', 'hoch'],
        ]));
        $this->assertCount(1, $r['rows']);
        $by = array_column($this->errors($r), null, 'row');
        $this->assertSame([2, 3, 4, 5, 6, 7, 8], array_keys($by));
        $this->assertStringContainsString('Straße (Lkw), Schiene, See, Binnenschiff, Luft', $by[4]['message']);
        $this->assertStringContainsString('Blatt „Knoten“', $by[5]['message']);
        $this->assertStringContainsString('See', $by[6]['message']);
        $this->assertStringContainsString('nicht zum Verkehrsträger', $by[6]['message']);
        $this->assertStringContainsString('hoch, mittel, niedrig', $by[7]['message']);
        $this->assertStringContainsString('12', $by[8]['message']);
    }

    public function test_duplicates_skipped_and_template_reimports_as_examples_only(): void
    {
        $r = $this->parse($this->xlsx([['Name', 'Verkehrsträger'], ['Doppelt', 'Lkw'], [' doppelt ', 'Straße'], ['Schon da', 'See'], ['Neu', 'See']]), [app(LogisticsRouteImport::class)->key('Schon da', 'see')]);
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
        $this->get('/app/logistik/routen/vorlage.csv')->assertOk()->assertSee('"Name";"Verkehrsträger"', false);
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
    }

    public function test_upload_preview_confirm_flow_is_private_and_idempotent(): void
    {
        $u = $this->user();
        $o = $this->user();
        LogisticsRoute::create(['user_id' => $o->id, 'name' => 'Fremd', 'mode' => 'see', 'nodes' => [], 'importance' => 'low']);
        $path = $this->xlsx([['Name', 'Verkehrsträger', 'Knoten'], ['Hamburg → Wien', 'Lkw', 'A7;A9'], ['Fremd', 'See', ''], ['Kaputt', 'Rakete', '']]);
        $this->actingAs($u)->post('/app/logistik/routen/import', ['datei' => UploadedFile::fake()->createWithContent('s.xlsx', file_get_contents($path))])->assertRedirect('/app/logistik/routen/import');
        $this->get('/app/logistik/routen/import')->assertOk()->assertSee('Hamburg → Wien')->assertSee('Rakete')->assertSee('2 Strecken bereit', false);
        $this->assertSame(0, LogisticsRoute::where('user_id', $u->id)->count());
        $this->post('/app/logistik/routen/import/bestaetigen')->assertRedirect('/app/logistik/routen');
        $this->assertSame(['Hamburg → Wien', 'Fremd'], LogisticsRoute::where('user_id', $u->id)->orderBy('id')->pluck('name')->all());
        $this->assertSame(['road:A7', 'road:A9'], LogisticsRoute::where('user_id', $u->id)->orderBy('id')->first()->nodes);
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
            $r = $this->parse($this->xlsx([['Name', 'Verkehrsträger', 'Knoten'], ['T', config("logisticsradar_methodik.modes.$mode.name"), $name]]));
            $this->assertSame([], $this->errors($r), "$mode: $name ".json_encode($r['issues']));
            $this->assertSame([array_keys($items)[0]], $r['rows'][0]['nodes'], $mode);
        }
    }
}
