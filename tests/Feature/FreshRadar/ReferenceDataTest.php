<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Services\ReferenceData;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReferenceDataTest extends TestCase
{
    use RefreshDatabase;

    private function obs(string $source, string $key, string $metric, string $period, ?float $value, array $payload = []): void
    {
        Observation::create(['source_key' => $source, 'subject_type' => 'x', 'subject_key' => $key, 'metric' => $metric, 'period' => $period,
            'value' => $value, 'status' => 'ok', 'fetched_at' => now(), 'payload' => $payload]);
    }

    public function test_reference_items_carry_source_and_asof_and_missing_sources_are_simply_absent(): void
    {
        app(StammdatenImporter::class)->import();
        $this->obs('ama', 'Tomaten|Spanien', 'ama_price_eur_kg', '2026-W43', 1.5, ['from' => 1.0, 'to' => 2.0, 'issue' => '30. November 2026', 'report' => 'https://x/pdf']);
        $this->obs('ama', 'Tomaten|Spanien', 'ama_price_eur_kg', '2026-W44', 1.8, ['from' => 1.2, 'to' => 2.4, 'issue' => '30. November 2026', 'report' => 'https://x/pdf']);
        $this->obs('dg_agri', 'paradeiser:AT', 'dgagri_price', '2026-10', 150.0, ['unit' => '€/100Kg', 'stage' => 'Retail buying price']);

        $items = collect(app(ReferenceData::class)->forProduct(Product::where('key', 'paradeiser')->first(),
            ['region' => ['country' => 'ES', 'type' => 'import', 'label' => 'Almería (ES)']]));

        $ama = $items->firstWhere('title', 'Großhandelspreis Wien (AMA)');
        $this->assertStringContainsString('Tomaten aus Spanien: 1,80 €/kg in 2026 KW 44', $ama['text']);
        $this->assertStringContainsString('+20,0 % ggü. Vorwoche', $ama['text']);
        $this->assertStringContainsString('30. November 2026', $ama['source']);
        $this->assertNotNull($ama['asof']);
        $this->assertNotNull($items->firstWhere('title', 'EU-Preismeldung (DG AGRI)'));
        $this->assertNull($items->firstWhere('title', 'Verbraucherpreisindex (Statistik Austria)'));   // nicht abgerufen: kein Ersatzwert
        $this->assertNull($items->firstWhere('title', 'Klima-Treiber El Niño'));
    }

    public function test_enso_hint_only_for_affected_country_and_moderate_or_stronger_el_nino(): void
    {
        app(StammdatenImporter::class)->import();
        $this->obs('enso', 'enso', 'oni_anomaly', '2026-SON', 2.73, ['season' => 'SON', 'year' => 2026]);
        $ref = app(ReferenceData::class);
        $avocado = Product::where('key', 'avocado')->first();

        $peru = collect($ref->forProduct($avocado, ['region' => ['country' => 'PE', 'type' => 'import', 'label' => 'Ica (PE)']]))->firstWhere('title', 'Klima-Treiber El Niño');
        $this->assertStringContainsString('Sehr starker El Niño', $peru['text']);
        $this->assertStringContainsString('Allgemeine klimatologische Einschätzung', $peru['note']);

        $spain = collect($ref->forProduct($avocado, ['region' => ['country' => 'ES', 'type' => 'import', 'label' => 'x']]))->firstWhere('title', 'Klima-Treiber El Niño');
        $this->assertNull($spain);

        Observation::where('source_key', 'enso')->update(['value' => 0.3]);
        $this->assertNull(collect($ref->forProduct($avocado, ['region' => ['country' => 'PE', 'type' => 'import', 'label' => 'x']]))->firstWhere('title', 'Klima-Treiber El Niño'));
    }

    public function test_enso_levels_are_a_list_so_decimal_keys_cannot_collide(): void
    {
        $levels = config('freshradar.sources.enso.levels');

        $this->assertCount(4, $levels);                                   // 2,0 / 1,5 / 1,0 / 0,5 bleiben vier Stufen
        $this->assertSame([2.0, 1.5, 1.0, 0.5], array_column($levels, 'min'));
        $this->assertSame(['sehr stark', 'stark', 'moderat', 'schwach'], array_column($levels, 'label'));
    }

    public function test_jrc_mention_is_matched_by_country_name_with_source_and_link(): void
    {
        app(StammdatenImporter::class)->import();
        $this->obs('jrc_mars', 'jrc_mars', 'areas_of_concern', '2026-11-20', 1, ['url' => 'https://jrc/x', 'signals' => [['severity' => null, 'text' => 'Frost in Spain and Portugal: kalt']]]);

        $items = collect(app(ReferenceData::class)->forProduct(Product::where('key', 'orange')->first(), ['region' => ['country' => 'ES', 'type' => 'import', 'label' => 'Valencia (ES)']]));

        $jrc = $items->firstWhere('title', 'EU-Agrarmeteorologie (JRC MARS)');
        $this->assertStringContainsString('Spanien wird im Bulletin vom 2026-11-20', $jrc['text']);
        $this->assertSame('https://jrc/x', $jrc['url']);
        $this->assertNull(collect(app(ReferenceData::class)->forProduct(Product::where('key', 'orange')->first(), ['region' => ['country' => 'IT', 'type' => 'import', 'label' => 'x']]))->firstWhere('title', 'EU-Agrarmeteorologie (JRC MARS)'));
    }

    public function test_geosphere_collector_stores_listed_warnings_per_region_and_failure_is_gap(): void
    {
        app(StammdatenImporter::class)->import();
        Http::fake([
            '*warnungen.zamg.at*lat=48.3*' => Http::response(['properties' => ['location' => ['properties' => ['name' => 'Weikendorf']], 'warnings' => [['properties' => ['text' => 'Sturm']]]]]),
            '*warnungen.zamg.at*' => Http::response('', 500),
        ]);

        $this->assertSame('ok', app(CollectorRunner::class)->run('geosphere')->status);

        $marchfeld = Observation::where('source_key', 'geosphere')->where('subject_key', 'Marchfeld')->first();
        $this->assertSame(1.0, $marchfeld->value);
        $this->assertSame('Weikendorf', $marchfeld->payload['municipality']);
        $failed = Observation::where('source_key', 'geosphere')->where('status', 'gap')->first();
        $this->assertNull($failed->value);                      // Ausfall = Lücke, nie „keine Warnung“
    }
}
