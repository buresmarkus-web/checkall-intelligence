<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Action;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Models\SupplierLevel;
use App\Modules\SupplierRadar\Services\SupplierAssessment;
use App\Modules\SupplierRadar\Services\SupplierTrend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierStep2Test extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
    }

    private function risky(): void
    {
        $mk = fn ($src, $key, $metric, $v, $payload = []) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => 'country', 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        $mk('travel_warnings', 'BD', 'travel_warning', 3);
        $mk('governance_wgi', 'BD', 'political_stability', -1.3, ['year' => 2024]);
        $mk('sanctions_eu', 'BD', 'sanctions_regime', 0, ['entries' => 0]);
        $mk('travel_warnings', 'IT', 'travel_warning', 0);
        $mk('governance_wgi', 'IT', 'political_stability', 0.4, ['year' => 2024]);
        $mk('sanctions_eu', 'IT', 'sanctions_regime', 0, ['entries' => 0]);
        SourceStatus::syncWithConfig();
        SourceStatus::where('key', 'gdacs')->update(['last_ok_at' => now()]);
    }

    public function test_actions_are_suggested_per_supplier_and_stored_only_for_own_suppliers(): void
    {
        $this->risky();
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high']);
        $o = Supplier::create(['user_id' => $this->user()->id, 'name' => 'Fremd', 'country' => 'BD', 'importance' => 'high']);
        $this->actingAs($u)->get('/app/lieferanten/massnahmen')->assertOk()->assertSee('Textil Co.')->assertSee('Ersatzlieferanten in einem anderen Land')->assertDontSee('Fremd');
        $this->post('/app/lieferanten/massnahmen', ['title' => 'Anrufen', 'product_key' => (string) $s->id])->assertRedirect('/app/lieferanten/massnahmen');
        $this->assertSame('supplier', Action::first()->radar);
        $this->post('/app/lieferanten/massnahmen', ['title' => 'x', 'product_key' => (string) $o->id])->assertSessionHasErrors('product_key');
    }

    public function test_scenario_shows_affected_suppliers_other_countries_and_the_no_recommendation_note(): void
    {
        $this->risky();
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high']);
        Supplier::create(['user_id' => $u->id, 'name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid', 'replacement' => true]);
        Supplier::create(['user_id' => $this->user()->id, 'name' => 'Fremd', 'country' => 'BD', 'importance' => 'low']);
        $this->actingAs($u)->get('/app/lieferanten/szenario')->assertOk()->assertDontSee('Fällt aus:');
        $this->get('/app/lieferanten/szenario?land=BD')->assertOk()->assertSee('Fällt aus: Bangladesch')->assertSee('Textil Co.')->assertSee('Italien')->assertSee('keine Empfehlung')->assertDontSee('Fremd');
        $this->get('/app/lieferanten/szenario?land=AT')->assertSee('Keiner Ihrer Lieferanten sitzt in diesem Land');
    }

    public function test_export_csv_and_pdf_contain_only_own_suppliers_and_the_honesty_notes(): void
    {
        $this->risky();
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => '=HYPERLINK("x")', 'country' => 'BD', 'importance' => 'high']);
        Supplier::create(['user_id' => $this->user()->id, 'name' => 'Fremd', 'country' => 'IT', 'importance' => 'low']);
        $this->actingAs($u);
        $csv = $this->get('/app/lieferanten/export/csv')->assertOk()->getContent();
        $this->assertStringContainsString("'=HYPERLINK", str_replace('""', '"', $csv));
        $this->assertStringContainsString('Auswärtiges Amt', $csv);
        $this->assertStringContainsString('kein Compliance-Screening', $csv);
        $this->assertStringNotContainsString('Fremd', $csv);
        $this->assertStringStartsWith('%PDF', $this->get('/app/lieferanten/export/pdf')->assertOk()->getContent());
    }

    public function test_level_history_is_kept_once_per_day_and_gaps_stay_gaps(): void
    {
        $this->risky();
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high']);
        $trend = app(SupplierTrend::class);
        $trend->snapshot(app(SupplierAssessment::class));
        $trend->snapshot(app(SupplierAssessment::class));
        $this->assertSame(1, SupplierLevel::count());
        $series = $trend->series([$s->id], 30);
        $this->assertCount(30, $series[$s->id]);
        $this->assertNotNull($series[$s->id][29]);
        $this->assertNull($series[$s->id][0], 'Tage ohne Eintrag bleiben Lücken');
        $s->delete();
        $this->assertSame(0, SupplierLevel::count());
    }
}
