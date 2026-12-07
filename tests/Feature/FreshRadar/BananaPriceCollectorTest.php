<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BananaPriceCollectorTest extends TestCase
{
    use RefreshDatabase;

    public function test_reads_monthly_prices_and_skips_missing_months(): void
    {
        Http::fake(['*fredgraph*' => Http::response("observation_date,PBANSOPUSDM\n2026-08-01,1104.97\n2026-09-01,.\n2026-10-01,1187.84\n")]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('imf_banana')->status);
        $o = Observation::where('metric', 'banana_usd_per_t')->where('status', 'ok')->orderBy('period')->get();
        $this->assertCount(2, $o);
        $this->assertSame('2026-10', $o->last()->period);
        $this->assertSame(1187.8, $o->last()->value);
        $this->assertSame(0, Observation::where('value', 0)->count());
    }

    public function test_unexpected_format_is_an_error(): void
    {
        Http::fake(['*fredgraph*' => Http::response("<html>Rate limit</html>")]);
        app(CollectorRunner::class)->run('imf_banana');

        $this->assertSame('error', SourceStatus::find('imf_banana')->health());
    }

    public function test_banana_page_shows_price_with_source_and_gap_otherwise(): void
    {
        app(\App\Modules\FreshRadar\Services\StammdatenImporter::class)->import();
        app(\App\Modules\FreshRadar\Risk\ScoreRunner::class)->run();
        $user = \App\Models\User::factory()->member()->create();
        $url = '/app/obst-gemuese/sorte/banane?rolle=einkauf';

        $this->actingAs($user)->get($url)->assertOk()->assertSee('Weltmarktpreis Bananen')->assertSee('Datenlücke');

        Http::fake(['*fredgraph*' => Http::response("observation_date,PBANSOPUSDM\n2025-10-01,1000\n2026-09-01,1100\n2026-10-01,1200\n")]);
        app(CollectorRunner::class)->run('imf_banana');
        $this->actingAs($user)->get($url)->assertOk()->assertSee('1.200 $')->assertSee('+9,1 %')->assertSee('+20,0 %');
    }
}
