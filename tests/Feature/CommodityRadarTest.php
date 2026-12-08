<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\CommodityRadar\Services\CommodityBoard;
use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class CommodityRadarTest extends TestCase
{
    use RefreshDatabase;

    private function months(int $n): array
    {
        return array_map(fn ($i) => now()->startOfMonth()->subMonths($n - 1 - $i), range(0, $n - 1));
    }

    /** Baut eine kleine Excel-Datei wie die Weltbank-Datei: Blatt „Monthly Prices“ (Überschrift in Zeile 5) und „Monthly Indices“. */
    private function xlsx(array $opts = []): string
    {
        $stale = $opts['staleCocoa'] ?? false;
        $strings = ['Copper', 'Gold', 'Barley', 'Cocoa', '…', 'Base Metals (ex. iron ore)', 'Precious Metals', 'Crude oil, Brent'];
        $months = $this->months(14);
        $prices = '<row r="5"><c r="B5" t="s"><v>0</v></c><c r="C5" t="s"><v>1</v></c><c r="D5" t="s"><v>2</v></c><c r="E5" t="s"><v>3</v></c><c r="F5" t="s"><v>7</v></c></row>';
        $idx = '<row r="6"><c r="B6" t="s"><v>5</v></c><c r="C6" t="s"><v>6</v></c></row>';
        foreach ($months as $i => $m) {
            $n = $i + 7;
            $strings[] = $m->format('Y').'M'.$m->format('m');
            $lab = count($strings) - 1;
            $cu = 10800 + $i * 100;      // Kupfer: Vormonat 12.000 → aktuell 12.100 (US-Dollar)
            $cocoa = $stale && $i > 5 ? '<c r="E'.$n.'" t="s"><v>4</v></c>' : '<c r="E'.$n.'"><v>5.4</v></c>';
            $prices .= "<row r=\"$n\"><c r=\"A$n\" t=\"s\"><v>$lab</v></c><c r=\"B$n\"><v>$cu</v></c><c r=\"C$n\"><v>3800</v></c><c r=\"D$n\" t=\"s\"><v>4</v></c>$cocoa<c r=\"F$n\"><v>90</v></c></row>";
            $idx .= '<row r="'.($n + 4).'"><c r="A'.($n + 4)."\" t=\"s\"><v>$lab</v></c><c r=\"B".($n + 4).'"><v>'.(150 + $i).'</v></c><c r="C'.($n + 4).'"><v>290</v></c></row>';
        }
        $sheet = fn ($rows) => '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rows.'</sheetData></worksheet>';
        $wb = '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
            .'<sheet name="Mismatch Details" sheetId="1" r:id="rId1"/><sheet name="Monthly Prices" sheetId="2" r:id="rId2"/><sheet name="Monthly Indices" sheetId="3" r:id="rId3"/></sheets></workbook>';
        $rels = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId3" Target="worksheets/sheet3.xml"/><Relationship Id="rId2" Target="worksheets/sheet2.xml"/><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>';
        $sst = '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($s) => "<si><t>$s</t></si>", $strings)).'</sst>';
        $path = tempnam(sys_get_temp_dir(), 'pink');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', $wb);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet('<row r="1"><c r="A1" t="inlineStr"><is><t>Falsches Blatt</t></is></c></row>'));
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet($prices));
        $zip->addFromString('xl/worksheets/sheet3.xml', $sheet($idx));
        $zip->addFromString('xl/sharedStrings.xml', $sst);
        $zip->close();
        $bin = file_get_contents($path);
        @unlink($path);

        return $bin;
    }

    private function fake(array $opts = []): void
    {
        config(['commodities.items' => [
            'kupfer' => ['name' => 'Kupfer', 'group' => 'metalle', 'series' => 'copper', 'per' => 't'],
            'gold' => ['name' => 'Gold', 'group' => 'edelmetalle', 'series' => 'gold', 'per' => 'oz'],
            'gerste' => ['name' => 'Gerste', 'group' => 'landwirtschaft', 'series' => 'barley', 'per' => 't'],
            'kakao' => ['name' => 'Kakao', 'group' => 'landwirtschaft', 'series' => 'cocoa', 'per' => 'kg'],
        ], 'commodities.indices' => [
            'metalle' => ['label' => 'Metalle', 'series' => 'base metals (ex. iron ore)'],
            'edelmetalle' => ['label' => 'Edelmetalle', 'series' => 'precious metals'],
        ]]);
        $fx = fn (float $r) => "KEY,TIME_PERIOD,OBS_VALUE\n".collect($this->months(14))->map(fn ($m) => 'X,'.$m->format('Y-m').",$r")->implode("\n");
        Http::fake([
            '*worldbank.org/en/research*' => Http::response('<a href="https://thedocs.worldbank.org/en/doc/abc/related/CMO-Historical-Data-Monthly.xlsx">Monthly</a>'),
            '*thedocs.worldbank.org*' => Http::response($this->xlsx($opts)),
            '*EXR/M.USD*' => ($opts['noFx'] ?? false) ? Http::response('', 500) : Http::response($fx(1.0)),
            '*EXR/M.CHF*' => ($opts['noFx'] ?? false) ? Http::response('', 500) : Http::response($fx(0.9)),
        ]);
    }

    public function test_collector_reads_the_named_sheets_and_marks_missing_series_as_gaps_never_zero(): void
    {
        $this->fake();
        $this->assertSame('ok', app(CollectorRunner::class)->run('wb_pinksheet')->status);

        $cu = Observation::where(['source_key' => 'wb_pinksheet', 'subject_key' => 'kupfer'])->first();
        $this->assertSame(now()->format('Y-m'), $cu->period);
        $this->assertSame(12100.0, $cu->value);
        $this->assertCount(14, $cu->payload['points']);
        $gerste = Observation::where('subject_key', 'gerste')->first();
        $this->assertSame('gap', $gerste->status);
        $this->assertNull($gerste->value);
        $this->assertSame(0, Observation::where('source_key', 'wb_pinksheet')->where('value', 0)->count());
        $this->assertSame(150.0 + 13, Observation::where(['subject_type' => 'index', 'subject_key' => 'metalle'])->first()->value);
        $this->assertSame(1.0, Observation::where(['subject_type' => 'fx', 'subject_key' => 'USD'])->first()->value);
    }

    public function test_an_old_last_value_is_a_gap_not_carried_forward(): void
    {
        $this->fake(['staleCocoa' => true]);
        app(CollectorRunner::class)->run('wb_pinksheet');

        $k = Observation::where('subject_key', 'kakao')->first();
        $this->assertSame('gap', $k->status);
        $this->assertStringContainsString('zu alt', $k->gap_reason);
    }

    public function test_wrong_file_is_a_visible_error(): void
    {
        Http::fake([
            '*worldbank.org/en/research*' => Http::response('<a href="https://thedocs.worldbank.org/x/CMO-Historical-Data-Monthly.xlsx">x</a>'),
            '*thedocs.worldbank.org*' => Http::response('<html>Nicht gefunden</html>'),
        ]);
        app(CollectorRunner::class)->run('wb_pinksheet');

        $this->assertSame('error', SourceStatus::find('wb_pinksheet')->health());
        $this->assertSame(0, Observation::where('source_key', 'wb_pinksheet')->count());
    }

    public function test_prices_are_converted_per_market_and_fall_back_to_dollars_without_a_rate(): void
    {
        $this->fake();
        app(CollectorRunner::class)->run('wb_pinksheet');
        $board = new CommodityBoard;

        $eur = $board->one('kupfer', 'EUR');
        $this->assertSame('EUR', $eur['currency']);
        $this->assertEqualsWithDelta(12100.0, $eur['value'], 0.01);            // USD ÷ 1,00
        $this->assertEqualsWithDelta(12100.0 * 0.9, $board->one('kupfer', 'CHF')['value'], 0.01);   // × 0,90 CHF je Euro
        $this->assertEqualsWithDelta(round((12100 / 12000 - 1) * 100, 1), $eur['m1'], 0.01);
        $this->assertEqualsWithDelta(11.0, $eur['y1'], 0.01);                    // 12.100 gegenüber 10.900 vor 12 Monaten

        Observation::where(['subject_type' => 'fx', 'subject_key' => 'USD'])->delete();
        $usd = (new CommodityBoard)->one('kupfer', 'EUR');
        $this->assertSame('USD', $usd['currency']);                             // ehrlich in Dollar, kein erfundener Kurs
        $this->assertSame(12100.0, $usd['value']);
    }

    public function test_pages_for_a_user_with_the_radar(): void
    {
        $this->fake();
        app(CollectorRunner::class)->run('wb_pinksheet');
        $this->actingAs(User::factory()->member()->create(['radars' => ['commodity'], 'markets' => ['AT', 'CH']]));

        $this->get('/app')->assertRedirect(route('commodity.today'));
        $this->get('/app/rohstoffe')->assertOk()->assertSee('Monatswerte')->assertSee('Stärkste Anstiege')->assertSee('Metalle (Index)')->assertSee('Datenlücke')
            ->assertSee('Rohstoffpreise: Weltbank');
        $this->get('/app/rohstoffe/liste')->assertOk()->assertSee('Kupfer')->assertSee('Gerste')->assertSee('Datenlücke');
        $this->get('/app/rohstoffe/liste?gruppe=edelmetalle')->assertOk()->assertSee('Gold')->assertDontSee('<strong>Kupfer</strong>', false);
        $this->get('/app/rohstoffe/liste?q=kup')->assertOk()->assertSee('<strong>Kupfer</strong>', false)->assertDontSee('<strong>Gold</strong>', false);
        $this->get('/app/rohstoffe/kupfer')->assertOk()->assertSee('Monatsdurchschnitt')->assertSee('zum Vorjahr');
        $this->get('/app/rohstoffe/kupfer?w=usd')->assertOk()->assertSee('$');
        $this->get('/app/rohstoffe/gerste')->assertOk()->assertSee('Datenlücke');
        $this->get('/app/rohstoffe/gibtsnicht')->assertNotFound();
        $this->get('/app/rohstoffe/erklaerung')->assertOk()->assertSee('Unklar statt Entwarnung');
        $this->get('/app/rohstoffe?markt=CH')->assertOk()->assertSee('CHF');
    }

    public function test_customers_do_not_see_the_source_but_admins_do(): void
    {
        $this->fake();
        app(CollectorRunner::class)->run('wb_pinksheet');

        $this->actingAs(User::factory()->member()->create(['radars' => ['commodity']]));
        $this->get('/app/rohstoffe/kupfer')->assertOk()->assertDontSee('Pink Sheet; abgerufen');
        $this->actingAs(User::factory()->create());
        $this->get('/app/rohstoffe/kupfer')->assertOk()->assertSee('Pink Sheet; abgerufen');
    }

    public function test_without_data_everything_is_a_gap_and_users_without_the_radar_are_turned_away(): void
    {
        $this->actingAs(User::factory()->member()->create(['radars' => ['commodity']]));
        $this->get('/app/rohstoffe')->assertOk()->assertSee('Datenlücke');
        $this->get('/app/rohstoffe/liste')->assertOk()->assertSee('noch nicht abgerufen');

        $this->actingAs(User::factory()->member()->create(['radars' => ['fresh']]));
        foreach (['/app/rohstoffe', '/app/rohstoffe/liste', '/app/rohstoffe/kupfer', '/app/rohstoffe/erklaerung'] as $u) {
            $this->get($u)->assertRedirect(route('app.home'));
        }
    }

    public function test_start_page_shows_energy_and_commodities_as_beta_and_counts_all_sources(): void
    {
        $r = $this->get('/')->assertOk();
        $r->assertSee('EnergyRadar')->assertSee('CommodityRadar');
        $this->assertGreaterThanOrEqual(2, substr_count($r->getContent(), '>Beta<'));

        $counts = app(\App\Modules\FreshRadar\Services\DataBasis::class)->counts();
        $expected = collect(config('freshradar.sources'))->filter(fn ($c, $k) => empty($c['managed_by']) && SourceStatus::isConnectable($k))->count();
        $this->assertSame($expected, $counts['connected']);   // alle Radare zusammen
        $this->assertSame($counts['connected'], $counts['score'] + $counts['reference']);
        $this->assertGreaterThan(24, $counts['connected']);
        $r->assertSee('Datenquellen angebunden');
    }

    public function test_origin_collector_sums_twelve_months_per_supplier_and_marks_missing_codes_as_gaps(): void
    {
        config(['commodities.items' => [
            'kupfer' => ['name' => 'Kupfer', 'group' => 'metalle', 'series' => 'copper', 'per' => 't', 'hs' => ['7403']],
            'eisenerz' => ['name' => 'Eisenerz', 'group' => 'metalle', 'series' => 'iron ore, cfr spot', 'per' => 'dmtu', 'hs' => ['2601']],
        ]]);
        $stat = function (array $perMonth) {
            $months = array_keys($perMonth);
            $partners = ['DE', 'PL', 'QV'];   // QV = nicht zugeordneter Sammelcode, zählt nicht als Land
            $values = [];
            foreach ($partners as $pi => $p) {
                foreach ($months as $mi => $m) {
                    $values[$pi * count($months) + $mi] = $perMonth[$m][$p] ?? null;
                }
            }

            return ['version' => '2.0', 'class' => 'dataset', 'id' => ['partner', 'time'], 'size' => [3, count($months)], 'value' => array_filter($values, fn ($v) => $v !== null),
                'dimension' => ['partner' => ['category' => ['index' => array_flip($partners)]], 'time' => ['category' => ['index' => array_flip($months)]]]];
        };
        $ms = array_map(fn ($i) => now()->startOfMonth()->subMonths(14 - $i)->format('Y-m'), range(0, 13));
        $copper = $stat(collect($ms)->mapWithKeys(fn ($m) => [$m => ['DE' => 90.0, 'PL' => 10.0, 'QV' => 500.0]])->all());
        Http::fake(function ($request) use ($copper) {
            if (str_contains($request->url(), 'product=7403')) {
                return Http::response($copper);
            }

            return Http::response(['version' => '2.0', 'class' => 'dataset', 'id' => [], 'size' => [], 'value' => [], 'dimension' => []]);
        });

        $this->assertSame('ok', app(CollectorRunner::class)->run('comext_commodities')->status);

        $cu = Observation::where(['source_key' => 'comext_commodities', 'market' => 'AT', 'subject_key' => '7403'])->first();
        $this->assertSame('ok', $cu->status);
        $this->assertSame(12, $cu->payload['months']);                    // nur die letzten 12 Monate
        $this->assertEqualsWithDelta(0.0012, $cu->value, 0.0006);          // Gesamtwert in Mio. € (12 × 100 € = 1.200 €, Sammelcode zählt nicht)
        $this->assertLessThan(1000000, $cu->value);                        // passt sicher in die Spalte
        $this->assertEqualsWithDelta(120.0, $cu->payload['partners']['PL'] ?? 0, 0.1);   // 12 Monate × 10
        $this->assertArrayNotHasKey('QV', $cu->payload['partners']);     // Sammelcode zählt nicht
        $this->assertSame('DE', array_key_first($cu->payload['partners']));
        $iron = Observation::where(['market' => 'AT', 'subject_key' => '2601'])->first();
        $this->assertSame('gap', $iron->status);
        $this->assertNull($iron->value);
        $this->assertSame(0, Observation::where('source_key', 'comext_commodities')->where('value', 0)->count());
    }
}
