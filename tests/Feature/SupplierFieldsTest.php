<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Risk\SupplierEngine;
use App\Modules\SupplierRadar\Services\SupplierImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class SupplierFieldsTest extends TestCase
{
    use RefreshDatabase;

    private function e(): SupplierEngine
    {
        return new SupplierEngine(config('supplierradar_methodik'));
    }

    /** Land mit „Erhöht“ (Reisewarnung 3 + Stabilität 1 von 8 Punkten Höchstwert der drei Dimensionen mit Daten). */
    private function elevated(): array
    {
        return ['gdacs' => null, 'meteoalarm' => null, 'travel' => 3, 'pv' => ['value' => -0.6, 'year' => 2024], 'governance' => null, 'sanctions' => ['regime' => false, 'entries' => 0]];
    }

    public function test_methodology_version_and_new_thresholds_are_versioned_config(): void
    {
        $this->assertSame('1.3.0', config('supplierradar_methodik.version'));
        $this->assertSame([30, 30, 7], [config('supplierradar_methodik.share_high'), config('supplierradar_methodik.stock_ok_days'), config('supplierradar_methodik.stock_low_days')]);
    }

    public function test_without_the_new_fields_nothing_changes(): void
    {
        $a = $this->e()->assess($this->elevated(), 'mid', false);
        $b = $this->e()->assess($this->elevated(), 'mid', false, null, null);
        $this->assertSame($a['urgency'], $b['urgency']);
        $this->assertSame([], $b['adjustments']);
    }

    public function test_high_purchase_share_raises_the_importance_one_step_visibly(): void
    {
        $base = $this->e()->assess($this->elevated(), 'low');
        $r = $this->e()->assess($this->elevated(), 'mid', false, 45, null);
        $low = $this->e()->assess($this->elevated(), 'low', false, 45, null);
        $this->assertSame('elevated', $r['level']);
        $this->assertSame('high', $r['impact']);
        $this->assertSame('mid', $low['impact'], 'niedrig wird mittel, nicht höher');
        $this->assertNotSame($base['urgency'], $low['urgency']);
        $this->assertStringContainsString('Einkaufsanteil 45 %', implode(' ', $r['adjustments']));
        $this->assertSame('mid', $this->e()->assess($this->elevated(), 'mid', false, 29, null)['impact'], 'unter der Schwelle: keine Änderung');
        $this->assertSame('high', $this->e()->assess($this->elevated(), 'high', false, 80, null)['impact'], 'hoch bleibt hoch');
    }

    public function test_long_stock_lowers_once_together_with_replacement_and_short_stock_raises(): void
    {
        $plain = $this->e()->assess($this->elevated(), 'mid');
        $this->assertSame('high', $plain['urgency']);
        $stock = $this->e()->assess($this->elevated(), 'mid', false, null, 45);
        $this->assertSame('watch', $stock['urgency']);
        $this->assertStringContainsString('Lagerreichweite 45 Tage', implode(' ', $stock['adjustments']));
        $both = $this->e()->assess($this->elevated(), 'mid', true, null, 45);
        $this->assertSame('watch', $both['urgency'], 'Ersatz und Lager senken zusammen nur eine Stufe');
        $short = $this->e()->assess($this->elevated(), 'mid', false, null, 3);
        $this->assertSame('now', $short['urgency']);
        $this->assertStringContainsString('nur 3 Tage', implode(' ', $short['adjustments']));
        $this->assertSame('high', $this->e()->assess($this->elevated(), 'mid', false, null, 15)['urgency'], 'dazwischen: keine Änderung');
        $stable = $this->e()->assess(['gdacs' => ['level' => 0, 'events' => []], 'meteoalarm' => 0, 'travel' => 0, 'pv' => ['value' => 0.8, 'year' => 2024], 'governance' => null, 'sanctions' => ['regime' => false, 'entries' => 0]], 'mid', false, 50, 2);
        $this->assertSame('normal', $stable['urgency'], 'ruhige Lage wird durch wenig Lager nicht zum Alarm');
    }

    public function test_unclear_stays_data_gap_whatever_the_fields_say(): void
    {
        $r = $this->e()->assess(['gdacs' => null, 'meteoalarm' => null, 'travel' => null, 'pv' => null, 'governance' => null, 'sanctions' => null], 'mid', true, 90, 100);
        $this->assertSame('unclear', $r['level']);
        $this->assertSame('data', $r['urgency']);
    }

    public function test_forms_save_and_validate_the_fields_and_scorecard_names_the_effect(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
        $this->actingAs($u);
        $this->post('/app/lieferanten/meine', ['name' => 'A GmbH', 'country' => 'IT', 'importance' => 'mid', 'share_pct' => '40', 'stock_days' => '10'])->assertRedirect();
        $s = Supplier::first();
        $this->assertSame([40, 10], [$s->share_pct, $s->stock_days]);
        $this->post('/app/lieferanten/meine', ['name' => 'B', 'country' => 'IT', 'importance' => 'mid', 'share_pct' => '101'])->assertSessionHasErrors('share_pct');
        $this->post('/app/lieferanten/meine', ['name' => 'C', 'country' => 'IT', 'importance' => 'mid', 'stock_days' => '-1'])->assertSessionHasErrors('stock_days');
        $this->post('/app/lieferanten/meine', ['name' => 'D', 'country' => 'IT', 'importance' => 'mid', 'share_pct' => '', 'stock_days' => ''])->assertSessionHasNoErrors();
        $this->assertNull(Supplier::where('name', 'D')->first()->share_pct);
        $this->post('/app/lieferanten/meine/'.$s->id, ['share_pct' => '15', 'stock_days' => '60'])->assertRedirect();
        $this->assertSame([15, 60], [$s->fresh()->share_pct, $s->fresh()->stock_days]);
        $this->post('/app/lieferanten/meine/'.$s->id, ['share_pct' => '', 'stock_days' => ''])->assertRedirect();
        $this->assertNull($s->fresh()->share_pct);
        $o = User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
        $this->actingAs($o)->post('/app/lieferanten/meine/'.$s->id, ['share_pct' => '99'])->assertForbidden();
        $this->actingAs($u)->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Einkaufsanteil')->assertSee('Lagerreichweite');
    }

    private function xlsx(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'f').'.xlsx';
        $w = new Writer;
        $w->openToFile($path);
        $w->getCurrentSheet()->setName('Lieferanten');
        foreach ($rows as $r) {
            $w->addRow(Row::fromValues($r));
        }
        $w->close();

        return $path;
    }

    public function test_import_reads_and_validates_the_optional_columns(): void
    {
        $p = $this->xlsx([
            ['Name', 'Land', 'Einkaufsanteil', 'Lagerreichweite'],
            ['A', 'Italien', '35 %', '12 Tage'], ['B', 'Italien', '12,6', 45], ['C', 'Italien', '', ''],
            ['D', 'Italien', '150', ''], ['E', 'Italien', 'viel', ''], ['F', 'Italien', '', '-3'], ['G', 'Italien', '', 'lang'],
        ]);
        $r = app(SupplierImport::class)->parse($p, 'xlsx');
        @unlink($p);
        $this->assertSame([[35, 12], [13, 45], [null, null]], array_map(fn ($x) => [$x['share_pct'], $x['stock_days']], $r['rows']));
        $by = array_column(array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'), null, 'row');
        $this->assertSame([5, 6, 7, 8], array_keys($by));
        $this->assertStringContainsString('0 und 100', $by[5]['message']);
        $this->assertStringContainsString('Zahl', $by[6]['message']);
        $this->assertSame('Lagerreichweite', $by[7]['column']);
    }

    public function test_template_has_the_new_columns(): void
    {
        $this->assertContains('Einkaufsanteil', \App\Modules\SupplierRadar\Services\SupplierImportTemplate::HEADER);
        $this->assertContains('Lagerreichweite', \App\Modules\SupplierRadar\Services\SupplierImportTemplate::HEADER);
    }
}
