<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketCompareTest extends TestCase
{
    use RefreshDatabase;

    public function test_commodity_and_energy_compare_show_only_the_accounts_markets(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity', 'energy'], 'markets' => ['AT', 'CH']]);
        $this->actingAs($u);
        $this->get('/app/rohstoffe/vergleich')->assertOk()->assertSee('Märkte im Vergleich')->assertSee('Österreich')->assertSee('Schweiz')->assertDontSee('🇩🇪')->assertSee('Kupfer');
        $this->get('/app/energie/vergleich')->assertOk()->assertSee('Erdgas')->assertSee('Schweiz')->assertDontSee('🇩🇪');
    }

    public function test_single_market_account_gets_a_hint(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user', 'radars' => ['commodity']]));
        $this->get('/app/rohstoffe/vergleich')->assertOk()->assertSee('nur einen Markt');
    }

    public function test_admin_sees_all_three_markets(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/app/rohstoffe/vergleich')->assertOk()->assertSee('🇩🇪')->assertSee('Österreich')->assertSee('Schweiz');
    }
}
