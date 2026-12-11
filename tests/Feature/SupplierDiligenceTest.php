<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Models\SupplierDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierDiligenceTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier']]);
    }

    private function data(): void
    {
        $mk = fn ($src, $key, $metric, $v, $payload = []) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => 'country', 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        foreach (['IT' => 0, 'BD' => 3] as $c => $w) {
            $mk('travel_warnings', $c, 'travel_warning', $w);
            $mk('governance_wgi', $c, 'political_stability', $c === 'BD' ? -1.4 : 0.4, ['year' => 2024]);
            $mk('sanctions_eu', $c, 'sanctions_regime', 0, ['entries' => 0, 'programmes' => []]);
        }
        SourceStatus::syncWithConfig();
    }

    public function test_page_ranks_suppliers_by_country_risk_then_missing_documents_and_names_gaps(): void
    {
        $this->data();
        $u = $this->user();
        $it = Supplier::create(['user_id' => $u->id, 'name' => 'Italo AG', 'country' => 'IT', 'importance' => 'mid']);
        $bd = Supplier::create(['user_id' => $u->id, 'name' => 'Textil Dhaka', 'country' => 'BD', 'importance' => 'high']);
        $zz = Supplier::create(['user_id' => $u->id, 'name' => 'Unbekannt Ltd', 'country' => 'LK', 'importance' => 'mid']);   // keine Daten → Unklar
        SupplierDocument::create(['user_id' => $u->id, 'supplier_id' => $it->id, 'type' => 'coc', 'valid_until' => now()->addYear()]);
        SupplierDocument::create(['user_id' => $u->id, 'supplier_id' => $bd->id, 'type' => 'selbstauskunft', 'valid_until' => now()->subDays(3)]);   // abgelaufen
        $res = $this->actingAs($u)->get('/app/lieferanten/sorgfalt')->assertOk();
        $res->assertSeeInOrder(['Textil Dhaka', 'Italo AG'])->assertSee('Keine Rechtsberatung')->assertSee('abgelaufen')->assertSee('fehlt')->assertSee('Datenlücke');
        $res->assertSee('Unbekannt Ltd');
    }

    public function test_only_my_data_and_export_is_private_and_honest(): void
    {
        $this->data();
        $a = $this->user();
        $b = $this->user();
        $sa = Supplier::create(['user_id' => $a->id, 'name' => 'Nur Meine GmbH', 'country' => 'IT', 'importance' => 'mid']);
        SupplierDocument::create(['user_id' => $a->id, 'supplier_id' => $sa->id, 'type' => 'risikoanalyse', 'issuer' => 'Geheim', 'valid_until' => now()->addYear()]);
        $this->actingAs($b)->get('/app/lieferanten/sorgfalt')->assertOk()->assertDontSee('Nur Meine GmbH')->assertDontSee('Geheim');
        $this->get('/app/lieferanten/sorgfalt/export/csv')->assertOk()->assertDontSee('Nur Meine GmbH');
        $csv = $this->actingAs($a)->get('/app/lieferanten/sorgfalt/export/csv')->assertOk()->getContent();
        $this->assertStringContainsString('Nur Meine GmbH', $csv);
        $this->assertStringContainsString('Keine Rechtsberatung', $csv);
        $this->assertStringContainsString('Länder, nicht Firmen', $csv);
        $this->get('/app/lieferanten/sorgfalt/export/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/app/lieferanten/sorgfalt/export/xml')->assertNotFound();
    }

    public function test_diligence_document_types_can_be_entered_and_show_on_the_scorecard(): void
    {
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Kakao Ltd', 'country' => 'CI', 'importance' => 'mid']);
        $this->actingAs($u);
        foreach (['coc', 'selbstauskunft', 'risikoanalyse', 'eudr'] as $t) {
            $this->post('/app/lieferanten/meine/'.$s->id.'/nachweise', ['type' => $t, 'valid_until' => now()->addMonths(6)->toDateString()])->assertRedirect();
        }
        $this->assertSame(4, SupplierDocument::count());
        $this->get('/app/lieferanten/meine/'.$s->id)->assertOk()->assertSee('Verhaltenskodex')->assertSee('Selbstauskunft')->assertSee('Risikoanalyse')->assertSee('EUDR');
        $this->get('/app/lieferanten/sorgfalt')->assertOk()->assertSee('Kakao Ltd');
    }

    public function test_empty_state_and_navigation(): void
    {
        $u = $this->user();
        $this->actingAs($u)->get('/app/lieferanten/sorgfalt')->assertOk()->assertSee('Noch keine Lieferanten');
        $this->get('/app/lieferanten')->assertOk()->assertSee('Sorgfaltspflichten');
    }
}
