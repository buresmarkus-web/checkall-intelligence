<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\LevelAlert;
use App\Models\User;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Support\LevelAlertRunner;
use App\Support\WeeklyBriefing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupplierPagesTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'radars' => ['supplier'], 'briefing_radars' => ['supplier']]);
    }

    private function data(): void
    {
        $mk = fn ($src, $key, $metric, $v, $payload = []) => Observation::create(['market' => 'EU', 'source_key' => $src, 'subject_type' => 'country', 'subject_key' => $key, 'metric' => $metric, 'period' => 'p', 'value' => $v, 'status' => 'ok', 'payload' => $payload, 'fetched_at' => now()]);
        foreach (['IT' => 0, 'BD' => 3] as $c => $w) {
            $mk('travel_warnings', $c, 'travel_warning', $w);
            $mk('governance_wgi', $c, 'political_stability', $c === 'BD' ? -1.2 : 0.4, ['year' => 2024]);
            $mk('sanctions_eu', $c, 'sanctions_regime', 0, ['entries' => 0, 'programmes' => []]);
        }
        $mk('gdacs', 'BD', 'gdacs_alert', 2, ['name' => 'Sturmflut Bangladesch']);
        SourceStatus::syncWithConfig();
        SourceStatus::where('key', 'gdacs')->update(['last_ok_at' => now()]);
    }

    public function test_owner_manages_own_suppliers_and_sees_level_action_and_gaps(): void
    {
        $this->data();
        $u = $this->user();
        $o = $this->user();
        Supplier::create(['user_id' => $o->id, 'name' => 'Fremde Firma', 'country' => 'IT', 'importance' => 'low']);
        $this->actingAs($u);

        $this->get('/app/lieferanten')->assertOk()->assertSee('Lieferanten eintragen');
        $this->post('/app/lieferanten/meine', ['name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high', 'goods' => 'Stoffe'])->assertRedirect('/app/lieferanten/meine');
        $this->post('/app/lieferanten/meine', ['name' => 'Metall GmbH', 'country' => 'IT', 'importance' => 'mid', 'replacement' => '1'])->assertRedirect();
        $this->post('/app/lieferanten/meine', ['name' => 'X', 'country' => 'ZZ', 'importance' => 'mid'])->assertSessionHasErrors('country');
        $this->post('/app/lieferanten/meine', ['name' => '', 'country' => 'IT', 'importance' => 'mid'])->assertSessionHasErrors('name');
        $this->assertSame(2, Supplier::where('user_id', $u->id)->count());

        $this->get('/app/lieferanten')->assertOk()->assertSee('Textil Co.')->assertSee('Bangladesch')->assertSee('Reisewarnung des Auswärtigen Amts')->assertSee('Sturmflut Bangladesch')->assertSee('Metall GmbH')->assertDontSee('Fremde Firma');
        $this->get('/app/lieferanten/meine')->assertOk()->assertSee('Textil Co.')->assertSee('Bangladesch')->assertSee('Metall GmbH')->assertSee('Öffnen')->assertDontSee('Fremde Firma');   // schlanke Liste; Gründe stehen auf der Lieferanten-Seite
        $first = Supplier::where('name', 'Textil Co.')->first();
        $this->get('/app/lieferanten/meine/'.$first->id)->assertOk()->assertSee('Reisewarnung des Auswärtigen Amts')->assertSee('Sturmflut Bangladesch')->assertSee('Alarm per E-Mail');
        $this->get('/app/lieferanten')->assertSee('Wetterwarnungen: Land nicht abgedeckt', false);   // BD ohne Wetterwarnungs-Feed: genannt
        $s = Supplier::where('name', 'Textil Co.')->first();
        $this->post('/app/lieferanten/meine/'.$s->id, ['importance' => 'low'])->assertRedirect();
        $this->assertSame('low', $s->fresh()->importance);
        $this->actingAs($o)->delete('/app/lieferanten/meine/'.$s->id)->assertForbidden();
        $this->post('/app/lieferanten/meine/'.$s->id, ['importance' => 'high'])->assertForbidden();
        $this->actingAs($u)->delete('/app/lieferanten/meine/'.$s->id)->assertRedirect();
        $this->assertNull(Supplier::find($s->id));
    }

    public function test_countries_page_lookup_and_explain_and_access(): void
    {
        $this->data();
        $u = $this->user();
        $this->actingAs($u)->get('/app/lieferanten/laender?land=BD')->assertOk()->assertSee('Bangladesch')->assertSee('Politische Stabilität')->assertSee('Noch keine Lieferanten');
        $this->get('/app/lieferanten/laender?land=ZZ')->assertOk();
        $this->get('/app/lieferanten/erklaerung')->assertOk()->assertSee('nicht die Firmen', false)->assertSee('Unklar statt Entwarnung');
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]))->get('/app/lieferanten')->assertRedirect();
    }

    public function test_world_view_lists_countries_of_concern_in_few_queries_and_keeps_unclear_apart(): void
    {
        $this->data();
        $u = $this->user();
        $w = app(\App\Modules\SupplierRadar\Services\SupplierAssessment::class)->world();
        $this->assertCount(count(config('supplier.countries')), $w);
        $this->assertSame('BD', $w[0]['iso']);   // schlechteste zuerst
        $this->assertContains($w[0]['level'], ['elevated', 'critical']);
        $this->assertSame('unclear', end($w)['level']);
        \Illuminate\Support\Facades\DB::flushQueryLog();
        \Illuminate\Support\Facades\DB::enableQueryLog();
        $this->actingAs($u)->get('/app/lieferanten/laender')->assertOk()->assertSee('Weltlage')->assertSee('Bangladesch')->assertSee('keine Entwarnung');
        $this->assertLessThan(60, count(\Illuminate\Support\Facades\DB::getQueryLog()));
    }

    public function test_without_any_data_every_supplier_is_unclear_never_calm(): void
    {
        $u = $this->user();
        Supplier::create(['user_id' => $u->id, 'name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high']);
        $this->actingAs($u)->get('/app/lieferanten')->assertOk()->assertSee('Unklar')->assertSee('Datenlücke')->assertDontSee('Keine Auffälligkeit');
    }

    public function test_alert_briefing_and_search_include_suppliers(): void
    {
        $this->data();
        Mail::fake();
        $u = $this->user();
        $s = Supplier::create(['user_id' => $u->id, 'name' => 'Textil Co.', 'country' => 'BD', 'importance' => 'high']);
        LevelAlert::create(['user_id' => $u->id, 'radar' => 'supplier', 'subject' => (string) $s->id, 'min_level' => 'watch']);
        $this->assertSame(1, (new LevelAlertRunner)->run());
        Mail::assertSent(SimpleMail::class);
        $this->assertArrayHasKey((string) $s->id, LevelAlertRunner::subjects($u->id)['supplier']);

        $d = (new WeeklyBriefing)->forUser($u, ['supplier']);
        $this->assertSame('supplier', $d['sections'][0]['radar']);
        $this->assertSame(1, $d['sections'][0]['total']);

        $this->actingAs($u)->get('/app/suche?q=Textil')->assertSee('Meine Lieferanten')->assertSee('Textil Co.');
        $this->get('/app/suche?q=Bangla')->assertSee('Bangladesch');
        $this->post('/app/alarme', ['radar' => 'supplier', 'subject' => (string) $s->id, 'min_level' => 'off'])->assertRedirect();
        $this->assertSame(0, LevelAlert::count());
    }
}
