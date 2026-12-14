<?php

namespace Tests\Feature;

use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\SupplierExposure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierExposureTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_sums_by_level_and_marks_missing_entries_as_gap_not_zero(): void
    {
        $rows = [
            ['id' => 1, 'name' => 'A', 'country_name' => 'X', 'level' => 'critical', 'annual_spend' => 600000],
            ['id' => 2, 'name' => 'B', 'country_name' => 'Y', 'level' => 'elevated', 'annual_spend' => 200000],
            ['id' => 3, 'name' => 'C', 'country_name' => 'Z', 'level' => 'stable', 'annual_spend' => 200000],
            ['id' => 4, 'name' => 'D', 'country_name' => 'Z', 'level' => 'critical', 'annual_spend' => null],
        ];
        $s = SupplierExposure::summarize($rows);

        $this->assertSame(1000000, $s['total']);
        $this->assertSame(800000, $s['at_risk']);
        $this->assertEqualsWithDelta(0.8, $s['pct'], 0.0001);
        $this->assertSame(1, $s['without']);                       // D zählt nicht als 0 €
        $this->assertSame([1, 2], array_column($s['top'], 'id'));   // größte zuerst
        $this->assertSame('1,2 Mio. €', SupplierExposure::eur(1200000));
        $this->assertSame('250.000 €', SupplierExposure::eur(250000));
        $this->assertNull(SupplierExposure::summarize([])['pct']);
    }

    public function test_form_saves_validates_and_today_page_shows_euro_exposure_only_for_owner(): void
    {
        $u = User::factory()->create(['role' => 'user', 'active' => true, 'radars' => ['supplier']]);
        $this->actingAs($u)->post('/app/lieferanten/meine', ['name' => 'Alpha', 'country' => 'IT', 'importance' => 'high', 'annual_spend' => '250000'])->assertRedirect();
        $s = Supplier::first();
        $this->assertSame(250000, $s->annual_spend);
        $this->actingAs($u)->post('/app/lieferanten/meine', ['name' => 'Beta', 'country' => 'IT', 'importance' => 'high', 'annual_spend' => '12,5 Mio'])->assertSessionHasErrors('annual_spend');
        $this->actingAs($u)->post('/app/lieferanten/meine', ['name' => 'Gamma', 'country' => 'IT', 'importance' => 'high'])->assertRedirect();
        $this->assertNull(Supplier::where('name', 'Gamma')->first()->annual_spend);

        $this->actingAs($u)->get('/app/lieferanten')->assertOk()->assertSee('Einkaufsvolumen nach Lage')->assertSee('keine Prognose')->assertSee('fehlt die Angabe');
        $this->actingAs($u)->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('250.000 €');
        $other = User::factory()->create(['role' => 'user', 'active' => true, 'radars' => ['supplier']]);
        $this->actingAs($other)->get('/app/lieferanten')->assertOk()->assertDontSee('250.000 €');
    }

    public function test_import_reads_spend_in_common_spellings_and_rejects_nonsense(): void
    {
        $imp = app(\App\Modules\SupplierRadar\Services\SupplierImport::class);
        $csv = "Name;Land;Jahreseinkauf\nA;Italien;250000\nB;Italien;1.250.000 €\nC;Italien;12,5 Mio\nD;Italien;\n";
        $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
        file_put_contents($path, $csv);
        $r = $imp->parse($path, 'csv');
        $byName = collect($r['rows'])->keyBy('name');
        $this->assertSame(250000, $byName['A']['annual_spend']);
        $this->assertSame(1250000, $byName['B']['annual_spend']);
        $this->assertNull($byName['D']['annual_spend']);
        $this->assertFalse($byName->has('C'));
        $this->assertStringContainsString('Jahreseinkauf', json_encode($r['issues'], JSON_UNESCAPED_UNICODE));
    }
}
