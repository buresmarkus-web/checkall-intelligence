<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Collectors\JsonStat;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EurostatCollectorsTest extends TestCase
{
    use RefreshDatabase;

    /** Aufbau wie die echte Eurostat-Antwort: flacher Index, Zeit als letzte Dimension, fehlende Werte fehlen. */
    private function stat(array $dims, array $values): array
    {
        $ids = array_keys($dims);

        return [
            'id' => $ids,
            'size' => array_map('count', array_values($dims)),
            'dimension' => array_map(fn ($cats) => ['category' => ['index' => array_flip($cats)]], $dims),
            'value' => $values,
        ];
    }

    public function test_jsonstat_decodes_flat_index_and_skips_missing(): void
    {
        $d = $this->stat(['partner' => ['IT', 'ES'], 'time' => ['2026-08', '2026-09']], [0 => 10, 3 => 40]); // IT/08, ES/09
        $rows = JsonStat::rows($d);

        $this->assertCount(2, $rows);
        $this->assertEquals(['partner' => 'IT', 'time' => '2026-08'], $rows[0]['dims']);
        $this->assertEquals(['partner' => 'ES', 'time' => '2026-09'], $rows[1]['dims']);
    }

    public function test_jsonstat_rejects_unexpected_format(): void
    {
        $this->expectException(\RuntimeException::class);
        JsonStat::rows(['foo' => 'bar']);
    }

    public function test_comext_sums_only_country_partners_per_month(): void
    {
        app(StammdatenImporter::class)->import();
        $body = $this->stat(['partner' => ['IT', 'EU27_EXTRA', 'QR', 'ES'], 'time' => ['2026-08']], [0 => 100, 1 => 9999, 2 => 5, 3 => 50]);
        Http::fake(['*comext*' => Http::response($body)]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('comext_imports')->status);

        $o = Observation::where('subject_key', '080810')->where('period', '2026-08')->first();
        $this->assertSame(150.0, $o->value);                       // Aggregat und Q-Code ausgeschlossen
        $this->assertSame(2, $o->payload['partner_count']);
        $this->assertEquals(['IT' => 100, 'ES' => 50], $o->payload['partners']);
    }

    public function test_comext_failed_code_is_gap_not_zero(): void
    {
        app(StammdatenImporter::class)->import();
        $body = $this->stat(['partner' => ['IT'], 'time' => ['2026-08']], [0 => 100]);
        Http::fake(['*product=080810*' => Http::response('', 500), '*comext*' => Http::response($body)]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('comext_imports')->status);

        $gap = Observation::where('subject_key', '080810')->first();
        $this->assertSame('gap', $gap->status);
        $this->assertNull($gap->value);
        $this->assertStringContainsString('500', $gap->gap_reason);
    }

    public function test_hicp_skips_month_without_value(): void
    {
        $body = $this->stat(['coicop18' => ['CP0116'], 'time' => ['2026-09', '2026-10', '2026-11']], [0 => 4.6, 1 => 4.5]); // Nov fehlt
        $body['dimension']['coicop18']['category']['label'] = ['CP0116' => 'Fruits and nuts (ND)'];
        Http::fake(['*prc_hicp_minr*' => Http::response($body)]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('hicp')->status);

        $this->assertSame(0, Observation::where('subject_key', 'obst')->where('period', '2026-11')->count());
        $this->assertSame(4.5, Observation::where('subject_key', 'obst')->where('period', '2026-10')->value('value'));
    }

    public function test_crop_zero_is_real_value_and_missing_is_gap(): void
    {
        app(StammdatenImporter::class)->import();
        $zero = $this->stat(['crops' => ['F2200'], 'time' => ['2024', '2025']], [0 => 0, 1 => 0]);
        $none = $this->stat(['crops' => ['F1110'], 'time' => ['2024']], []);
        Http::fake(['*crops=F2200*' => Http::response($zero), '*' => Http::response($none)]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('apro_crops')->status);

        $kiwi = Observation::where('subject_key', 'F2200')->where('period', '2025')->first();
        $this->assertSame('ok', $kiwi->status);
        $this->assertSame(0.0, $kiwi->value);                     // gemeldete 0 t = echter Wert
        $apfel = Observation::where('subject_key', 'F1110')->first();
        $this->assertSame('gap', $apfel->status);                  // nichts gemeldet = Lücke
        $this->assertNull($apfel->value);
    }
}
