<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StammdatenTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_60_products_and_is_idempotent(): void
    {
        $first = app(StammdatenImporter::class)->import();
        $second = app(StammdatenImporter::class)->import();

        $this->assertSame(60, Product::count());
        $this->assertSame(30, Product::where('category', 'obst')->count());
        $this->assertSame(30, Product::where('category', 'gemuese')->count());
        $this->assertSame($first, $second);
        $this->assertSame(60, Product::whereNotNull('family')->count());
    }

    public function test_missing_data_stays_null_never_invented(): void
    {
        app(StammdatenImporter::class)->import();

        $holunder = Product::where('key', 'holunder')->first();
        $this->assertNull($holunder->hs_code);
        $this->assertNull($holunder->region_import_id);
        $this->assertNull(Product::where('key', 'rhabarber')->value('hs_code'));
        $this->assertNull(Product::where('key', 'banane')->value('region_at_id'));
        $this->assertSame([], Product::where('key', 'banane')->value('season_months'));
    }

    public function test_group_positions_and_codes(): void
    {
        app(StammdatenImporter::class)->import();

        $this->assertTrue(Product::where('key', 'kohlrabi')->first()->is_group_position);
        $this->assertSame('07099310', Product::where('key', 'zucchini')->value('hs_code'));
        $this->assertSame('Spanien', Product::where('key', 'paradeiser')->first()->regionImport->country_iso2 === 'ES' ? 'Spanien' : '?');
        $this->assertCount(2, Product::where('key', 'paradeiser')->first()->alternatives);
    }

    public function test_countries_keep_gaps_for_currency_and_warnings(): void
    {
        app(StammdatenImporter::class)->import();

        $this->assertNull(Country::find('EG')->currency);        // keine Währungszuordnung vorhanden
        $this->assertNull(Country::find('EG')->meteoalarm_slug);  // nicht abgedeckt
        $this->assertSame('TRY', Country::find('TR')->currency);
        $this->assertSame('austria', Country::find('AT')->meteoalarm_slug);
    }
}
