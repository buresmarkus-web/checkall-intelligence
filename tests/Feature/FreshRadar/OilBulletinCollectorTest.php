<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class OilBulletinCollectorTest extends TestCase
{
    use RefreshDatabase;

    /** Baut eine kleine Excel-Datei wie das Oil Bulletin: Kopfzeile, danach neueste Woche zuerst. */
    private function xlsx(array $weeks, string $header = 'AT_price_with_tax_diesel', bool $withDe = false): string
    {
        $strings = ['Prices with taxes', $header, 'DE_price_with_tax_diesel'];
        $rows = '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="R1" t="s"><v>1</v></c>'.($withDe ? '<c r="S1" t="s"><v>2</v></c>' : '').'</row>';
        foreach ($weeks as $i => [$serial, $price]) {
            $n = $i + 2;
            $v = $price === null ? '' : "<c r=\"R$n\"><v>$price</v></c>";
            if ($withDe && $price !== null) {
                $v .= "<c r=\"S$n\"><v>".($price + 100)."</v></c>";
            }
            $rows .= "<row r=\"$n\"><c r=\"A$n\"><v>$serial</v></c>$v</row>";
        }
        $sheet = '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rows.'</sheetData></worksheet>';
        $sst = '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($s) => "<si><t>$s</t></si>", $strings)).'</sst>';
        $path = tempnam(sys_get_temp_dir(), 'oil');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->addFromString('xl/sharedStrings.xml', $sst);
        $zip->close();
        $bin = file_get_contents($path);
        @unlink($path);

        return $bin;
    }

    private function fake(string $bin): void
    {
        Http::fake([
            '*weekly-oil-bulletin_en*' => Http::response('<a href="/document/download/abc_en?filename=Weekly_Oil_Bulletin_Prices_History_x.xlsx">Download</a>'),
            '*document/download*' => Http::response($bin),
        ]);
    }

    public function test_reads_latest_weeks_of_austrian_diesel(): void
    {
        $this->fake($this->xlsx([[46356, 1901], [46349, 1986], [46342, 2035]]));

        $this->assertSame('ok', app(CollectorRunner::class)->run('oil_bulletin')->status);
        $o = Observation::where('metric', 'diesel_eur_per_1000l')->where('status', 'ok')->orderByDesc('period')->get();
        $this->assertCount(3, $o);
        $this->assertSame('2026-11-30', $o[0]->period);
        $this->assertSame(1901.0, $o[0]->value);
    }

    public function test_missing_week_is_skipped_not_zero(): void
    {
        $this->fake($this->xlsx([[46356, 1901], [46349, null], [46342, 2035]]));
        app(CollectorRunner::class)->run('oil_bulletin');

        $this->assertSame(2, Observation::where('metric', 'diesel_eur_per_1000l')->where('status', 'ok')->count());
        $this->assertSame(0, Observation::where('metric', 'diesel_eur_per_1000l')->where('value', 0)->count());
    }

    public function test_changed_file_layout_is_an_error_not_a_guess(): void
    {
        $this->fake($this->xlsx([[46356, 1901], [46349, 1986]], 'DE_price_with_tax_diesel'));

        app(CollectorRunner::class)->run('oil_bulletin');
        $s = SourceStatus::find('oil_bulletin');
        $this->assertSame('error', $s->health());
        $this->assertStringContainsString('AT_price_with_tax_diesel', $s->last_error);
    }

    public function test_germany_diesel_is_stored_for_the_german_market_and_switzerland_stays_open(): void
    {
        $this->fake($this->xlsx([[46356, 1901], [46349, 1986], [46342, 2035]], withDe: true));
        app(CollectorRunner::class)->run('oil_bulletin');

        $o = Observation::where('metric', 'diesel_eur_per_1000l');
        $this->assertSame(2001.0, (clone $o)->where('market', 'DE')->orderByDesc('period')->first()->value);
        $this->assertSame(1901.0, (clone $o)->where('market', 'AT')->orderByDesc('period')->first()->value);
        $this->assertSame(0, (clone $o)->where('market', 'CH')->count());
    }
}
