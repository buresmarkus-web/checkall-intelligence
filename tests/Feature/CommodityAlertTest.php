<?php

namespace Tests\Feature;

use App\Mail\SimpleMail;
use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use App\Modules\CommodityRadar\Services\CommodityAlertRunner;
use App\Modules\CommodityRadar\Services\CommodityBoard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CommodityAlertTest extends TestCase
{
    use RefreshDatabase;

    private function item(?float $m1, string $period = '2026-11', bool $gap = false): array
    {
        return ['gap' => $gap, 'm1' => $m1, 'period' => $period, 'name' => 'Kupfer', 'value' => 9000.0, 'currency' => 'EUR', 'per' => 't'];
    }

    public function test_evaluate_respects_threshold_direction_and_period(): void
    {
        $r = new CommodityAlertRunner(new CommodityBoard);
        $this->assertNotNull($r->evaluate($this->item(5.2), 5.0, 'both', null));
        $this->assertNotNull($r->evaluate($this->item(-5.2), 5.0, 'both', null));
        $this->assertNull($r->evaluate($this->item(4.9), 5.0, 'both', null));
        $this->assertNull($r->evaluate($this->item(-8.0), 5.0, 'up', null));
        $this->assertNotNull($r->evaluate($this->item(-8.0), 5.0, 'down', null));
        $this->assertNull($r->evaluate($this->item(9.0), 5.0, 'both', '2026-11'), 'pro Monatswert nur ein Alarm');
        $this->assertNotNull($r->evaluate($this->item(9.0, '2026-12'), 5.0, 'both', '2026-11'), 'neuer Monatswert, neuer Alarm');
        $this->assertNull($r->evaluate($this->item(null), 5.0, 'both', null), 'Datenlücke löst nie aus');
        $this->assertNull($r->evaluate($this->item(9.0, '2026-11', true), 5.0, 'both', null));
    }

    public function test_runner_mails_once_per_month_value(): void
    {
        Mail::fake();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity']]);
        CommodityWatch::create(['user_id' => $u->id, 'commodity' => 'kupfer', 'alert_pct' => 5.0, 'alert_dir' => 'both']);
        $board = new class extends CommodityBoard
        {
            public function one(string $key, string $currency): ?array
            {
                return ['gap' => false, 'm1' => 7.5, 'period' => '2026-11', 'name' => 'Kupfer', 'value' => 9000.0, 'currency' => $currency, 'per' => 't'];
            }
        };
        $runner = new CommodityAlertRunner($board);
        $this->assertSame(1, $runner->run());
        $this->assertSame(0, $runner->run(), 'zweiter Lauf im selben Monat: keine Mail');
        Mail::assertSent(SimpleMail::class, 1);
        $this->assertSame('2026-11', CommodityWatch::first()->alert_last_period);
    }

    public function test_runner_skips_users_without_radar_access(): void
    {
        Mail::fake();
        $u = User::factory()->create(['role' => 'user', 'radars' => ['fresh']]);
        CommodityWatch::create(['user_id' => $u->id, 'commodity' => 'kupfer', 'alert_pct' => 3.0]);
        $this->assertSame(0, (new CommodityAlertRunner(new CommodityBoard))->run());
        Mail::assertNothingSent();
    }

    public function test_user_sets_and_clears_alert(): void
    {
        $u = User::factory()->create(['role' => 'user', 'radars' => ['commodity']]);
        $this->actingAs($u);
        $this->post('/app/rohstoffe/kupfer/alarm', ['alert_pct' => '5', 'alert_dir' => 'down'])->assertRedirect();
        $w = CommodityWatch::where('user_id', $u->id)->first();
        $this->assertSame(5.0, (float) $w->alert_pct);
        $this->assertSame('down', $w->alert_dir);
        $this->get('/app/rohstoffe/kupfer')->assertOk()->assertSee('Preisalarm per E-Mail')->assertSee('Monatswert');
        $this->post('/app/rohstoffe/kupfer/alarm', ['alert_pct' => '0', 'alert_dir' => 'both']);
        $this->assertNull(CommodityWatch::first()->alert_pct);
        $this->post('/app/rohstoffe/kupfer/alarm', ['alert_pct' => '7'])->assertSessionHasErrors();
        $this->get('/app/rohstoffe')->assertOk()->assertSee('Preisalarm');
    }
}
