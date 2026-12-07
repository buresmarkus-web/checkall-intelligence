<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecisionExportTest extends TestCase
{
    use RefreshDatabase;

    private function scores(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
    }

    public function test_guests_cannot_export(): void
    {
        $this->get('/app/obst-gemuese/entscheidungen/export/csv')->assertRedirect('/anmelden');
        $this->get('/app/obst-gemuese/entscheidungen/export/pdf')->assertRedirect('/anmelden');
    }

    public function test_csv_has_header_bom_one_row_per_product_and_no_invented_zero(): void
    {
        $this->scores();
        $res = $this->actingAs(User::factory()->member()->create())->get('/app/obst-gemuese/entscheidungen/export/csv');

        $res->assertOk();
        $this->assertStringStartsWith('text/csv', $res->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression('/^attachment; filename="entscheidungen-alle-at-\d{4}-\d{2}-\d{2}\.csv"$/', $res->headers->get('Content-Disposition'));
        $body = $res->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF\"✓ CHECKALL Intelligence\"", $body);
        $this->assertStringContainsString('Es werden keine Zahlen erfunden', $body);
        $this->assertStringContainsString('Methodik: Lage (0–100)', $body);
        $this->assertStringContainsString("\r\n\"Sorte\";\"Familie\";\"Lage\"", $body);
        $lines = array_values(array_filter(explode("\r\n", substr($body, strpos($body, "\"Sorte\";")))));
        $this->assertCount(1 + \App\Modules\FreshRadar\Models\Product::where('active', true)->count(), $lines);
        foreach (['MeteoAlarm', 'GDACS', 'Eurostat', 'EPPO', 'RASFF'] as $name) {
            $this->assertStringNotContainsString($name, $body);   // Exporte nennen keine Quellen
        }
        $this->assertStringContainsString('"Apfel"', $body);
    }

    public function test_csv_neutralises_formulas(): void
    {
        $m = new \ReflectionMethod(\App\Modules\FreshRadar\Services\DecisionExport::class, 'row');
        $row = $m->invoke(app(\App\Modules\FreshRadar\Services\DecisionExport::class), ['=HYPERLINK("x")', '-5', 'ok', null]);

        $this->assertStringContainsString("\"'=HYPERLINK(\"\"x\"\")\"", $row);
        $this->assertStringContainsString('"-5"', $row);
        $this->assertStringEndsWith(";\"\"\r\n", $row);
    }

    public function test_pdf_is_a_real_pdf_and_role_filter_is_in_the_filename(): void
    {
        $this->scores();
        $res = $this->actingAs(User::factory()->member()->create(['name' => 'Max Muster']))->get('/app/obst-gemuese/entscheidungen/export/pdf?rolle=einkauf');

        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('entscheidungen-einkauf-at-', $res->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());
    }

    public function test_customer_texts_name_no_sources_but_say_what_is_missing(): void
    {
        $n = fn ($t) => \App\Modules\FreshRadar\Risk\Labels::neutral($t);

        $this->assertSame('Ereignisdaten nicht aktuell abgerufen', $n('GDACS nicht aktuell abgerufen'));
        $this->assertSame('Land nicht bei Wetterwarnungen abgedeckt, Wettervorhersage noch nicht abgerufen', $n('Land nicht bei MeteoAlarm abgedeckt, Wettervorhersage noch nicht abgerufen'));
        $this->assertSame('keine Wechselkurse für TRY', $n('keine EZB-Kurse für TRY'));
        $this->assertSame('Pflanzenschutz: Pflanzenfamilie nicht in der Pflanzenschutz-Liste', $n('Pflanzenschutz (EPPO): Pflanzenfamilie nicht in der EPPO-Leitpflanzenliste'));
        foreach (['GDACS', 'MeteoAlarm', 'Eurostat HICP', 'RASFF', 'EPPO', 'Statistik Austria', 'aWATTar', 'MET Norway'] as $name) {
            $this->assertStringNotContainsString($name, $n("Datenlücke: $name nicht verfügbar, $name veraltet"));
        }
    }

    public function test_unclear_product_page_shows_gaps_without_source_names(): void
    {
        $this->scores();
        $user = User::factory()->member()->create();
        $this->actingAs($user);
        foreach (['/app/obst-gemuese', '/app/obst-gemuese/entscheidungen', '/app/obst-gemuese/sorte/apfel', '/app/obst-gemuese/sorte/holunder'] as $url) {
            $body = $this->get($url)->assertOk()->getContent();
            foreach (['GDACS nicht', 'bei MeteoAlarm', 'EZB-Kurse', 'EPPO-Leit', 'RASFF-Daten', 'Datenlücke: GDACS'] as $leak) {
                $this->assertStringNotContainsString($leak, $body, "$url nennt Quelle: $leak");
            }
        }
    }

    public function test_decisions_page_offers_both_exports(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create())->get('/app/obst-gemuese/entscheidungen?rolle=einkauf')
            ->assertOk()->assertSee('PDF-Bericht')->assertSee('Excel (CSV)')->assertSee('export/pdf?rolle=einkauf', false);
    }
}
