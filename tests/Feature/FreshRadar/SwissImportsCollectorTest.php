<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Collectors\SwissImportsCollector;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Risk\InputBuilder;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class SwissImportsCollectorTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = 'Verkehrsrichtung;Jahr;Quartal;Quartal_txt;Monat;Monat_txt;Tarifnummer8;Tariffnummer8_Txt;Tarifnummer6;Tarifnummer4;Tarifnummer2;Konjunkturelles_Total;Gesamttotal;Land_IsoAlpha2;Land_Num;Land_Txt;Zusatzmengencode;Zusatzmengencode_Txt;Zusatzmenge;Menge_kg;Wert_CHF;Wert_EUR;Wert_USD;Stand;Aktualisierungsdatum';

    private function line(string $tn8, string $iso, string $month, float $eur, float $kg = 1000, string $text = 'Ware', string $total = 'Ja'): string
    {
        [$y, $m] = explode('-', $month);
        $tn6 = substr($tn8, 0, 7);

        return "I;$y;1;1. Quartal;".(int) $m.";Monat;$tn8;$text;$tn6;".substr($tn8, 0, 4).';'.substr($tn8, 0, 2).";$total;ja;$iso;111;Land;228;-;;$kg;".($eur * 1.1).";$eur;".($eur * 1.2).';def;2026-11-11T00:00:00.000+01:00';
    }

    private function zip(array $lines): string
    {
        $path = tempnam(sys_get_temp_dir(), 'chzip');
        $z = new ZipArchive;
        $z->open($path, ZipArchive::OVERWRITE);
        $z->addFromString('TN8_IMP_de.csv', implode("\n", array_merge([self::HEAD], $lines))."\n");
        $z->close();
        $bin = file_get_contents($path);
        @unlink($path);

        return $bin;
    }

    public function test_reads_fruit_and_vegetables_sums_per_month_and_stops_after_chapter_08(): void
    {
        $m1 = now()->startOfMonth()->subMonths(2)->format('Y-m');
        $m2 = now()->startOfMonth()->subMonths(1)->format('Y-m');
        $old = now()->startOfMonth()->subMonths(40)->format('Y-m');
        $zip = $this->zip([
            $this->line('0601.1000', 'NL', $m1, 999),                                                   // Kapitel 06: nicht relevant
            $this->line('0702.0000', 'ES', $m1, 600, 3000),
            $this->line('0702.0000', 'ES', $m1, 400, 2000),                                             // zweite Zeile desselben Landes: Summe
            $this->line('0702.0000', 'NL', $m1, 500),
            $this->line('0702.0000', 'ES', $old, 777),                                                  // zu alt
            $this->line('0702.0000', 'XX1', $m1, 50),                                                   // kein gültiges Länderkürzel
            $this->line('0702.0000', 'IT', $m1, 0),                                                     // kein Wert
            $this->line('0702.0000', 'FR', $m2, 100, 500, '"Tomaten; frisch"'),                         // Text mit Semikolon in Anführungszeichen
            $this->line('0808.1010', 'IT', $m2, 300, total: 'Nein'),                                    // nicht im konjunkturellen Total
            $this->line('0808.1010', 'IT', $m2, 800),
            $this->line('0901.1100', 'BR', $m1, 5000),                                                  // Kapitel 09: Abbruch
            $this->line('0702.0000', 'DE', $m1, 123456),                                                // nach dem Abbruch: wird nie gelesen
        ]);

        $rows = (new SwissImportsCollector)->parse(Utils::streamFor($zip), ['070200', '080810', '999999']);
        $by = fn ($hs, $metric, $p) => collect($rows)->first(fn ($r) => $r['subject_key'] === $hs && $r['metric'] === $metric && $r['period'] === $p);

        $tom = $by('070200', 'import_value_eur', $m1);
        $this->assertSame('CH', $tom['market']);
        $this->assertSame(1500.0, (float) $tom['value']);                                           // ES 1000 + NL 500, nur gültige Länder
        $this->assertEquals(['ES' => 1000, 'NL' => 500], $tom['payload']['partners']);
        $this->assertSame(2, $tom['payload']['partner_count']);
        $this->assertEquals(60.0, $by('070200', 'import_quantity_100kg', $m1)['value']);            // 5.000 kg Spanien + 1.000 kg Niederlande = 60 × 100 kg
        $this->assertEquals(100.0, $by('070200', 'import_value_eur', $m2)['value']);                 // Zeile mit „;“ im Text richtig gelesen
        $this->assertNull($by('070200', 'import_value_eur', $old));                                  // älter als 26 Monate
        $this->assertEquals(800.0, $by('080810', 'import_value_eur', $m2)['value']);                 // „Nein“-Zeile zählt nicht
        $this->assertSame('gap', $by('999999', 'import_value_eur', 'none')['status']);              // nichts gemeldet = Datenlücke, nie 0
        $this->assertNull($by('070200', 'import_value_eur', $m2) === null ? null : (($by('070200', 'import_value_eur', $m2)['payload']['partners']['DE'] ?? null)));   // nach Kapitel 09 wird nichts mehr gelesen
    }

    public function test_changed_file_layout_is_an_error_not_a_guess(): void
    {
        $bad = str_replace('Wert_EUR', 'Wert_XXX', self::HEAD);
        $path = tempnam(sys_get_temp_dir(), 'chzip');
        $z = new ZipArchive;
        $z->open($path, ZipArchive::OVERWRITE);
        $z->addFromString('x.csv', $bad."\n");
        $z->close();
        $bin = file_get_contents($path);
        @unlink($path);

        $this->expectExceptionMessage('Spalte „Wert_EUR“ nicht gefunden');
        (new SwissImportsCollector)->parse(Utils::streamFor($bin), ['070200']);
    }

    public function test_a_file_that_ends_before_chapter_09_is_an_error(): void
    {
        $m = now()->subMonth()->format('Y-m');
        $this->expectExceptionMessage('endete vor Kapitel 09');
        (new SwissImportsCollector)->parse(Utils::streamFor($this->zip([$this->line('0702.0000', 'ES', $m, 600)])), ['070200']);
    }

    public function test_not_a_zip_is_an_error(): void
    {
        $this->expectExceptionMessage('keine ZIP-Datei');
        (new SwissImportsCollector)->parse(Utils::streamFor('<html>Wartung</html>'.str_repeat(' ', 40)), ['070200']);
    }

    public function test_runner_stores_swiss_observations_and_unchanged_file_is_not_downloaded_again(): void
    {
        app(StammdatenImporter::class)->import();
        Cache::flush();
        $m = now()->subMonth()->format('Y-m');
        $zip = $this->zip([$this->line('0702.0000', 'ES', $m, 600), $this->line('0901.1100', 'BR', $m, 1)]);
        Http::fake(['*TN8_IMP_de.zip*' => Http::response($zip, 200, ['ETag' => '"v1"'])]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('ch_imports')->status);
        $o = Observation::where('source_key', 'ch_imports')->where('subject_key', '070200')->where('metric', 'import_value_eur')->first();
        $this->assertSame('CH', $o->market);
        $this->assertEquals(600.0, $o->value);

        // gleiche ETag: nur HEAD, der Download würde scheitern – bestehende Werte bleiben gültig
        Http::fake(['*TN8_IMP_de.zip*' => fn ($req) => $req->method() === 'HEAD' ? Http::response('', 200, ['ETag' => '"v1"']) : Http::response('', 500)]);
        $this->assertSame('ok', app(CollectorRunner::class)->run('ch_imports')->status);
        $this->assertEquals(600.0, Observation::where('source_key', 'ch_imports')->where('subject_key', '070200')->where('metric', 'import_value_eur')->where('status', 'ok')->first()->value);
        $this->assertSame('current', SourceStatus::find('ch_imports')->health());
    }

    public function test_swiss_market_uses_the_swiss_import_statistics_for_concentration(): void
    {
        app(StammdatenImporter::class)->import();
        $lines = [];
        foreach ([3, 2, 1] as $back) {
            $m = now()->startOfMonth()->subMonths($back)->format('Y-m');
            foreach (['IT' => 500, 'FR' => 300, 'DE' => 100, 'ES' => 50, 'PL' => 50] as $iso => $v) {
                $lines[] = $this->line('0808.1010', $iso, $m, $v);
            }
        }
        $lines[] = $this->line('0901.1100', 'BR', now()->subMonth()->format('Y-m'), 1);   // Folgekapitel wie in der echten Datei
        Http::fake(['*TN8_IMP_de.zip*' => Http::response($this->zip($lines), 200)]);
        Cache::flush();
        $run = app(CollectorRunner::class)->run('ch_imports');
        $this->assertSame('ok', $run->status, (string) $run->message);

        $ch = (new InputBuilder(config('freshradar_methodik'), null, 'CH'))->build()['apfel']['hhi'];
        $at = (new InputBuilder(config('freshradar_methodik'), null, 'AT'))->build()['apfel']['hhi'];

        $this->assertArrayNotHasKey('gap', $ch, json_encode($ch, JSON_UNESCAPED_UNICODE));
        $this->assertEqualsWithDelta(0.5 ** 2 + 0.3 ** 2 + 0.1 ** 2 + 2 * 0.05 ** 2, $ch['value'], 0.001);
        $this->assertArrayHasKey('gap', $at);                      // Österreich sieht die Schweizer Daten nicht
    }
}
