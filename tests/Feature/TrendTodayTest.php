<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use App\Modules\FreshRadar\Services\TrendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrendTodayTest extends TestCase
{
    use RefreshDatabase;

    private function score(Product $p, $at, string $level, ?float $score, string $urgency = 'normal'): void
    {
        Score::create(['product_id' => $p->id, 'calculated_at' => $at, 'methodology' => 't', 'level' => $level, 'score' => $score, 'coverage' => 1, 'impact' => 50, 'urgency' => $urgency,
            'result' => ['level' => $level, 'score' => $score, 'urgency' => $urgency, 'headline' => 'Test', 'impact' => ['level' => 'mid', 'score' => 50], 'vulnerability' => ['label' => 'niedrig'], 'drivers' => [], 'methodology' => 't', 'coverage' => 1, 'region' => ['label' => 'X', 'country' => 'AT', 'type' => 'at', 'country_name' => 'Österreich']], 'input' => []]);
    }

    public function test_without_a_reference_calculation_there_is_no_trend_and_no_invented_unchanged(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::first();
        $this->score($p, now(), 'watch', 30);

        $t = app(TrendService::class);
        $this->assertSame('none', $t->trend($p->id)['dir']);
        $this->assertSame([], $t->changes());
        $this->assertNull($t->snapshots()['ref']);
    }

    public function test_trend_arrows_and_level_changes_against_yesterday(): void
    {
        app(StammdatenImporter::class)->import();
        [$a, $b, $c, $d] = Product::orderBy('id')->take(4)->get()->all();
        $y = now()->subHours(24);
        $this->score($a, $y, 'watch', 30);   $this->score($a, now(), 'elevated', 50, 'high');   // schlechter
        $this->score($b, $y, 'elevated', 50); $this->score($b, now(), 'watch', 30);              // besser
        $this->score($c, $y, 'stable', 10);   $this->score($c, now(), 'stable', 12);             // unverändert (unter Schwelle)
        $this->score($d, $y, 'unclear', null); $this->score($d, now(), 'watch', 30);            // Datenlage

        $t = new TrendService;
        $this->assertSame('up', $t->trend($a->id)['dir']);
        $this->assertSame('down', $t->trend($b->id)['dir']);
        $this->assertSame('flat', $t->trend($c->id)['dir']);
        $this->assertSame('none', $t->trend($d->id)['dir']);          // null-Wert: kein Vergleich statt 0
        $kinds = collect($t->changes())->pluck('kind', 'product_id')->all();
        $this->assertSame('worse', $kinds[$a->id]);
        $this->assertSame('better', $kinds[$b->id]);
        $this->assertSame('data', $kinds[$d->id]);
        $this->assertArrayNotHasKey($c->id, $kinds);
        $this->assertSame('worse', collect($t->changes())->first()['kind']);   // schlechter zuerst
    }

    public function test_series_uses_last_value_per_day_and_leaves_gaps_unfilled(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::first();
        $this->score($p, now()->subDays(2)->setTime(10, 0), 'watch', 20);
        $this->score($p, now()->subDays(2)->setTime(22, 0), 'watch', 25);   // zählt für den Tag
        $this->score($p, now(), 'watch', 40);

        $s = (new TrendService)->series(7)[$p->id];
        $this->assertSame([25.0, 40.0], $s);                                // kein Eintrag für den Tag dazwischen
    }

    public function test_today_page_shows_changes_actions_and_honest_empty_states(): void
    {
        app(StammdatenImporter::class)->import();
        $this->actingAs(User::factory()->member()->create());
        $this->get('/app/obst-gemuese')->assertOk()->assertSee('Noch keine Berechnung');

        app(ScoreRunner::class)->run();
        $this->get('/app/obst-gemuese')->assertOk()->assertSee('Vergleich folgt')->assertSee('Was ist neu seit gestern?')->assertSee('Jetzt handeln')->assertSee('Datenlage');

        $p = Product::where('key', 'apfel')->first();
        Score::where('product_id', $p->id)->update(['calculated_at' => now()->subHours(25), 'level' => 'watch', 'score' => 20]);
        Score::where('product_id', '!=', $p->id)->update(['calculated_at' => now()->subHours(25)]);
        app(ScoreRunner::class)->run();
        $this->get('/app/obst-gemuese')->assertOk()->assertDontSee('Vergleich folgt');
    }

    public function test_overview_and_product_pages_show_trend_and_sparkline(): void
    {
        app(StammdatenImporter::class)->import();
        $p = Product::where('key', 'apfel')->first();
        $this->score($p, now()->subDay(), 'watch', 20);
        $this->score($p, now(), 'elevated', 45, 'high');
        $this->actingAs(User::factory()->member()->create());

        $this->get('/app/obst-gemuese/sorten')->assertOk()->assertSee('Lage-Wert +25 seit gestern');
        $this->get('/app/obst-gemuese/sorte/apfel')->assertOk()->assertSee('Verlauf Lage-Wert', false)->assertSee('Lage-Wert +25 seit gestern');
    }
}
