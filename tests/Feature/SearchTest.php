<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_only_what_the_account_may_see_and_only_own_routes(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['logistics', 'energy']]);
        LogisticsRoute::create(['user_id' => $u->id, 'name' => 'Hamburg-Wien', 'mode' => 'strasse', 'nodes' => [], 'importance' => 'mid']);
        LogisticsRoute::create(['user_id' => User::factory()->create(['role' => 'user', 'radars' => ['logistics']])->id, 'name' => 'Hamburg-Geheim', 'mode' => 'strasse', 'nodes' => [], 'importance' => 'mid']);
        $this->actingAs($u);

        $this->get('/app/suche?q=Hamburg')->assertOk()->assertSee('Hamburg-Wien')->assertSee('Stationen (Szenario)')->assertDontSee('Hamburg-Geheim');
        $this->get('/app/suche?q=Erdgas')->assertOk()->assertSee('Erdgas');
        $this->get('/app/suche?q=Kupfer')->assertOk()->assertSee('Nichts gefunden')->assertDontSee('Rohstoffe</h2>', false);   // Rohstoff-Radar nicht freigeschaltet
        $this->get('/app/suche?q=x')->assertOk()->assertSee('mindestens zwei Zeichen');
        $this->get('/app/suche')->assertOk()->assertSee('Was suchen Sie?');
    }

    public function test_search_requires_login(): void
    {
        $this->get('/app/suche')->assertRedirect();
    }
}
