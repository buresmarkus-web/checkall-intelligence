<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_compare_page_lists_modes_per_market_with_gaps(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics'], 'markets' => ['AT', 'DE', 'CH']]);
        $this->actingAs($u)->get('/app/logistik/vergleich')->assertOk()->assertSee('Märkte im Vergleich')->assertSee('Straße')->assertSee('Binnenschiff')->assertSee('Datenlücke');
    }

    public function test_csv_export_has_honesty_modes_routes_and_gaps_and_neutralises_formulas(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => '=HYPERLINK("x")', 'mode' => 'see', 'nodes' => ['port:x'], 'importance' => 'high']);
        $r = $this->actingAs($u)->get('/app/logistik/export/csv')->assertOk();
        $this->assertStringContainsString('text/csv', $r->headers->get('Content-Type'));
        $c = $r->getContent();
        $this->assertStringContainsString('Lage Logistik', $c);
        $this->assertStringContainsString(\App\Modules\FreshRadar\Services\DecisionExport::HONESTY, $c);
        $this->assertStringContainsString('Datenlücke', $c);
        $this->assertStringContainsString('Meine Strecken', $c);
        $this->assertStringContainsString('"\'=HYPERLINK', str_replace('""', '"', $c));
        $this->assertStringContainsString('PortWatch', $c, 'Pflicht-Namensnennung bleibt');
    }

    public function test_pdf_export_is_a_pdf_and_requires_radar_access(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics']]);
        $r = $this->actingAs($u)->get('/app/logistik/export/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]))->get('/app/logistik/export/pdf')->assertRedirect();
        $this->get('/app/logistik/vergleich')->assertRedirect();
    }
}
