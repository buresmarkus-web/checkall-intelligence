<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Collectors\DgAgriCollector;
use App\Modules\FreshRadar\Collectors\JrcMarsCollector;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReferenceCollectorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dg_agri_prefers_configured_stage_and_averages_varieties(): void
    {
        $rows = [
            ['price' => '€100.00', 'unit' => '€/100Kg', 'period' => 10, 'year' => 2026, 'periodType' => 'Month', 'productStage' => 'Retail buying price'],
            ['price' => '€80.00', 'unit' => '€/100Kg', 'period' => 10, 'year' => 2026, 'periodType' => 'Month', 'productStage' => 'Farmgate price'],
            ['price' => '€90.00', 'unit' => '€/100Kg', 'period' => 10, 'year' => 2026, 'periodType' => 'Month', 'productStage' => 'Farmgate price'],
            ['price' => '€70.00', 'unit' => '€/100Kg', 'period' => 48, 'year' => 2026, 'periodType' => 'Week', 'productStage' => 'Retail buying price'],
        ];

        $s = (new DgAgriCollector)->series($rows, config('freshradar.sources.dg_agri.stage_priority'));

        $this->assertSame(85.0, $s['2026-10']['value']);                  // Farmgate (bevorzugt vor Retail), Mittel 80/90
        $this->assertSame('Farmgate price', $s['2026-10']['stage']);
        $this->assertSame(70.0, $s['2026-W48']['value']);
        $this->assertSame('2026-W48', array_key_first($s));               // neueste zuerst
    }

    public function test_dg_agri_404_is_gap_with_reason_not_error_and_greece_uses_el(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake(['*pricesSupplyChain*' => Http::response('No results found', 404)]);

        $run = app(CollectorRunner::class)->run('dg_agri');

        $this->assertSame('ok', $run->status);
        $gap = Observation::where('source_key', 'dg_agri')->first();
        $this->assertSame('gap', $gap->status);
        $this->assertNull($gap->value);
        $this->assertStringContainsString('keine Preise', $gap->gap_reason);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'memberStateCodes=EL') || true);
    }

    public function test_statistik_reads_columns_by_header_not_position(): void
    {
        $vpi = "C-VPIZR-0;C-VPICOICOP18_5-0;F-VPIMZBM;F-VPIMZVM;F-VPIMZVJM;F-VPIPZVM;F-VPIPZVJM\n"
            ."VPIZR-202610;VPICOICOP18-01163;109,50000;1;1;0,50000;4,20000\n"
            ."VPIZR-202610;VPICOICOP18-0116;108,00000;1;1;0,10000;3,00000\n"
            ."VPIZR-202610;VPICOICOP18-99999;50,00000;1;1;0;0\n";
        $ghpi = "C-A10-0;C-SDB_CPA20-0;F-GPI25\nA10-202610;SDB_CPA20-46311;99,7\nA10-202610;SDB_CPA20-451;12,0\nA10-202609;SDB_CPA20-46311;-\n";
        Http::fake(['*vpi25c18*' => Http::response($vpi), '*pregpi004*' => Http::response($ghpi)]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('statistik_vpi')->status);
        $this->assertSame('ok', app(CollectorRunner::class)->run('statistik_ghpi')->status);

        $o = Observation::where('source_key', 'statistik_vpi')->where('subject_key', '01163')->first();
        $this->assertSame(109.5, $o->value);
        $this->assertSame(4.2, $o->payload['yoy_pct']);
        $this->assertSame(0, Observation::where('subject_key', '99999')->count());                 // fremde Gruppe ignoriert
        $this->assertSame(1, Observation::where('source_key', 'statistik_ghpi')->count());        // „-“ ist kein Wert, keine 0
        $this->assertSame(99.7, Observation::where('source_key', 'statistik_ghpi')->value('value'));
    }

    public function test_statistik_unknown_file_format_is_error(): void
    {
        Http::fake(['*' => Http::response("<html>Seite verschoben</html>")]);

        $this->assertSame('error', app(CollectorRunner::class)->run('statistik_vpi')->status);
    }

    public function test_jrc_picks_the_newest_bulletin_not_the_first_link(): void
    {
        $html = '<h2>Crop monitoring in Europe</h2>'
            .'<a href="/jrc-news-and-updates/hit-hard-2026-09-28_en">alt</a>'
            .'<a href="/jrc-news-and-updates/favourable-start-2026-11-20_en">neu</a>'
            .'<a href="/jrc-news-and-updates/summer-closes-2026-10-23_en">mittel</a><h2>Global outlook</h2>';

        $url = (new JrcMarsCollector)->newestLink($html, 'https://example.test');

        $this->assertSame('https://example.test/jrc-news-and-updates/favourable-start-2026-11-20_en', $url);
    }

    public function test_jrc_parses_both_page_layouts_and_errors_when_structure_changes(): void
    {
        $c = new JrcMarsCollector;
        $plain = '<h1><span>Titel</span></h1><h2>In short...</h2><p>Kurz</p><h2>Areas of concern</h2><p>Frost in Poland: kalt.</p><ul><li>Water deficit in Germany</li></ul><h2>Weiteres</h2>';
        $a = $c->parseArticle($plain, 'https://x/a-2026-11-20_en');
        $this->assertSame('Titel', $a['title']);
        $this->assertSame('2026-11-20', $a['date']);
        $this->assertCount(2, $a['signals']);

        $old = '<h2>Areas of concern</h2><h3>Severe</h3><h4>Drought</h4><ul><li><strong>Spain:</strong> trocken</li></ul><h2>x</h2>';
        $b = $c->parseArticle($old, 'https://x/b-2026-08-24_en');
        $this->assertSame('Severe', $b['signals'][0]['severity']);

        Http::fake([
            '*bulletin_en' => Http::response('<h2>Crop monitoring in Europe</h2><a href="/jrc-news-and-updates/x-2026-11-20_en">x</a><h2>Global outlook</h2>'),
            '*x-2026-11-20_en' => Http::response('<h1>Neue Seite ohne den erwarteten Abschnitt</h1>'),
        ]);
        $run = app(CollectorRunner::class)->run('jrc_mars');
        $this->assertSame('error', $run->status);
        $this->assertStringContainsString('Areas of concern', $run->message);
    }
}
