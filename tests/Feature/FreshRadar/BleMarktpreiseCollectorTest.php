<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\BleMarktpreiseCollector;
use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class BleMarktpreiseCollectorTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = ['A' => 'Jahr', 'B' => 'KW', 'C' => 'Kennzahl', 'D' => 'Erzeugnis', 'E' => 'Sorte', 'F' => 'Ursprung', 'G' => 'Größe', 'H' => 'PreisVJ', 'I' => 'PreisVM', 'J' => 'PreisVW', 'K' => 'PreisAW'];

    /** @param list<array<string,string|int|float>> $data */
    private function xlsx(array $data, array $head = self::HEAD): string
    {
        $strings = [];
        $sid = function (string $t) use (&$strings) {
            $i = array_search($t, $strings, true);
            if ($i === false) {
                $strings[] = $t;
                $i = count($strings) - 1;
            }

            return $i;
        };
        $rows = '';
        foreach (array_merge([$head], $data) as $n => $r) {
            $cells = '';
            foreach ($r as $col => $v) {
                $cells .= is_string($v) ? '<c r="'.$col.($n + 1).'" t="s"><v>'.$sid($v).'</v></c>' : '<c r="'.$col.($n + 1).'"><v>'.$v.'</v></c>';
            }
            $rows .= '<row r="'.($n + 1).'">'.$cells.'</row>';
        }
        $sheet = '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rows.'</sheetData></worksheet>';
        $sst = '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($s) => '<si><t>'.htmlspecialchars($s).'</t></si>', $strings)).'</sst>';
        $path = tempnam(sys_get_temp_dir(), 'ble');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->addFromString('xl/sharedStrings.xml', $sst);
        $zip->close();
        $bin = file_get_contents($path);
        @unlink($path);

        return $bin;
    }

    private function row(string $item, string $origin, ?float $aw, ?float $vw = null, ?float $vj = null, string $variety = '/', int $kw = 47): array
    {
        return array_filter(['A' => 2026, 'B' => $kw, 'C' => 11, 'D' => $item, 'E' => $variety, 'F' => $origin, 'G' => '1/2', 'H' => $vj, 'J' => $vw, 'K' => $aw], fn ($v) => $v !== null);
    }

    private function fake(string $bin): void
    {
        Http::fake([
            '*obst-gemuese_node*' => Http::response('<a href="https://www.ble.de/x/Markt_Preisbericht46_26_Excel.xlsx?v=1">alt</a><a href="https://www.ble.de/x/Markt_Preisbericht47_26_Excel.xlsx?__blob=publicationFile&amp;v=3">neu</a>'),
            '*Preisbericht47_26*' => Http::response($bin),
        ]);
    }

    public function test_maps_products_computes_unit_and_like_for_like_change(): void
    {
        $this->fake($this->xlsx([
            $this->row('Orangen', 'Spanien', 150, 200, 100),
            $this->row('Orangen', 'Spanien', 100, null, null),     // ohne Vergleichswert: nur im Preisniveau, nicht in der Veränderung
            $this->row('Blumenkohl', 'Italien', 190, 200),
            $this->row('Rosenkohl', 'Polen', 180),                 // nicht zugeordnet
        ]));

        $this->assertSame('ok', app(CollectorRunner::class)->run('ble_marktpreise')->status);
        $o = Observation::where('subject_key', 'orange')->first();
        $this->assertSame(125.0, $o->value);
        $this->assertSame('2026-W47', $o->period);
        $this->assertSame('kg', $o->payload['unit']);
        $this->assertEquals(-25.0, $o->payload['origins'][0]['vw_pct']);   // 150 gegen 200
        $this->assertEquals(50.0, $o->payload['origins'][0]['vj_pct']);    // 150 gegen 100
        $this->assertSame('stueck', Observation::where('subject_key', 'karfiol')->first()->payload['unit']);
        $this->assertNull(Observation::where('subject_key', 'rosenkohl')->first());
    }

    public function test_missing_comparison_is_gap_not_zero_and_cucumber_needs_snake_variety(): void
    {
        $this->fake($this->xlsx([
            $this->row('Gurken', 'Spanien', 80, null, null, 'Schlangengurken'),
            $this->row('Gurken', 'Spanien', 20, null, null, 'Salatgurken'),
        ]));
        app(CollectorRunner::class)->run('ble_marktpreise');
        $g = Observation::where('subject_key', 'gurke')->first();

        $this->assertSame(80.0, $g->value);
        $this->assertNull($g->payload['origins'][0]['vw_pct']);
        $this->assertNull($g->payload['origins'][0]['vj_pct']);
    }

    public function test_only_latest_week_counts(): void
    {
        $this->fake($this->xlsx([$this->row('Äpfel', 'Italien', 150, kw: 46), $this->row('Birnen', 'Italien', 170, kw: 47)]));
        app(CollectorRunner::class)->run('ble_marktpreise');
        $this->assertNull(Observation::where('subject_key', 'apfel')->first());
        $this->assertNotNull(Observation::where('subject_key', 'birne')->first());
    }

    public function test_changed_layout_is_an_error_not_a_guess(): void
    {
        $bad = self::HEAD;
        $bad['K'] = 'Preis';
        $this->fake($this->xlsx([$this->row('Birnen', 'Italien', 170)], $bad));
        app(CollectorRunner::class)->run('ble_marktpreise');
        $this->assertSame('error', SourceStatus::find('ble_marktpreise')->health());
    }

    public function test_picks_highest_week_link(): void
    {
        $html = '<a href="/a/Markt_Preisbericht46_26_Excel.xlsx">x</a><a href="/a/Markt_Preisbericht02_27_Excel.xlsx?v=2&amp;b=1">y</a><a href="/a/Markt_Preisbericht47_26_Excel.xlsx">z</a>';
        $this->assertSame('/a/Markt_Preisbericht02_27_Excel.xlsx?v=2&b=1', (new BleMarktpreiseCollector)->latestLink($html));
    }
}
