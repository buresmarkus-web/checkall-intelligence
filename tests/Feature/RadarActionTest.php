<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Action;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RadarActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_energy_and_commodity_actions_are_separate_from_fresh(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity', 'fresh']]);
        $this->actingAs($u);
        $this->post('/app/energie/massnahmen', ['title' => 'Gasvertrag prüfen', 'product_key' => 'gas'])->assertRedirect('/app/energie/massnahmen');
        $this->post('/app/rohstoffe/massnahmen', ['title' => 'Bestand Kupfer prüfen', 'product_key' => 'kupfer', 'shared' => '1'])->assertRedirect();

        $this->assertSame(['energy', 'commodity'], Action::orderBy('id')->pluck('radar')->all());
        $this->get('/app/energie/massnahmen')->assertOk()->assertSee('Gasvertrag prüfen')->assertDontSee('Bestand Kupfer prüfen')->assertSee('Vorschläge aus der aktuellen Lage')->assertSee('keine Prognose');
        $this->get('/app/rohstoffe/massnahmen')->assertOk()->assertSee('Bestand Kupfer prüfen')->assertDontSee('Gasvertrag prüfen');
        $this->get(route('app.actions'))->assertOk()->assertDontSee('Gasvertrag prüfen')->assertDontSee('Bestand Kupfer prüfen');
    }

    public function test_subject_must_belong_to_the_radar_and_other_users_cannot_delete(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity']]);
        $o = User::factory()->create(['role' => 'user', 'radars' => ['energy', 'commodity']]);
        $this->actingAs($u)->post('/app/energie/massnahmen', ['title' => 'x', 'product_key' => 'kupfer'])->assertSessionHasErrors('product_key');
        $a = Action::create(['user_id' => $u->id, 'radar' => 'energy', 'title' => 'Mein', 'status' => 'open', 'shared' => true]);
        $this->actingAs($o)->delete('/app/energie/massnahmen/'.$a->id)->assertForbidden();
        $this->post('/app/energie/massnahmen/'.$a->id.'/status', ['status' => 'doing'])->assertRedirect();   // geteilte Maßnahme: Status darf jeder ändern
        $this->assertSame('doing', $a->fresh()->status);
    }

    public function test_user_without_radar_access_is_blocked(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['fresh']]));
        $this->get('/app/energie/massnahmen')->assertRedirect();
        $this->get('/app/rohstoffe/massnahmen')->assertRedirect();
    }

    public function test_suggestions_follow_the_rules_and_never_invent(): void
    {
        $c = app(\App\Http\Controllers\Portal\RadarActionController::class);
        $this->assertSame([], $c->suggestions('energy', 'AT'));   // ohne Daten: Handlung „Datenlage prüfen“, keine Vorschläge
        $this->assertSame([], $c->suggestions('commodity', 'AT'));
    }
}
