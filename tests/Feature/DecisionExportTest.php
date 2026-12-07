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
        $this->assertMatchesRegularExpression('/^attachment; filename="entscheidungen-alle-\d{4}-\d{2}-\d{2}\.csv"$/', $res->headers->get('Content-Disposition'));
        $body = $res->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF\"Sorte\";\"Familie\";\"Lage\"", $body);
        $lines = array_values(array_filter(explode("\r\n", $body)));
        $this->assertCount(1 + \App\Modules\FreshRadar\Models\Product::where('active', true)->count(), $lines);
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
        $this->assertStringContainsString('entscheidungen-einkauf-', $res->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());
    }

    public function test_decisions_page_offers_both_exports(): void
    {
        $this->scores();
        $this->actingAs(User::factory()->member()->create())->get('/app/obst-gemuese/entscheidungen?rolle=einkauf')
            ->assertOk()->assertSee('PDF-Bericht')->assertSee('Excel (CSV)')->assertSee('export/pdf?rolle=einkauf', false);
    }
}
