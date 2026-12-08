<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kundenseiten müssen zum gewählten Land passen und ohne Insiderwissen lesbar sein. */
class CustomerClarityTest extends TestCase
{
    use RefreshDatabase;

    private function setUpUser(): void
    {
        app(StammdatenImporter::class)->import();
        app(ScoreRunner::class)->run();
        $this->actingAs(User::factory()->member()->create(['markets' => ['AT', 'DE', 'CH'], 'default_market' => 'AT']));
    }

    public function test_explanation_page_shows_levels_matrix_rules_and_markets_without_naming_sources(): void
    {
        $this->setUpUser();
        $body = $this->get('/app/obst-gemuese/erklaerung')->assertOk()
            ->assertSee('So wird bewertet')->assertSee('Lage (0–100)')->assertSee('Anfälligkeit')->assertSee('Wichtigkeit')->assertSee('Handlung')
            ->assertSee('Datenlücke statt Ersatzwert')->assertSee('Fallende Preise verändern die Lage nicht')->assertSee('KI rechnet nicht mit')
            ->assertSee('Frankfurt am Main')->assertSee('Zürich')->assertSee('Wien')
            ->assertSee('Methodik '.config('freshradar_methodik.version'))->getContent();

        $this->assertStringContainsString('ab 20 %', strip_tags($body));       // Stufen kommen live aus der Konfiguration
        foreach (['MeteoAlarm', 'GDACS', 'Eurostat', 'EPPO', 'RASFF', 'aWATTar', 'Open-Meteo', 'MET Norway'] as $name) {
            $this->assertStringNotContainsString($name, $body);
        }
    }

    public function test_explanation_is_linked_from_footer_and_start_page(): void
    {
        $this->setUpUser();

        $this->get('/app/obst-gemuese/sorten')->assertSee(route('app.explain'), false);
        $this->get('/app/obst-gemuese')->assertSee(route('app.explain'), false);
    }

    public function test_german_market_uses_german_names_everywhere_including_pickers(): void
    {
        $this->setUpUser();
        \App\Modules\FreshRadar\Models\AiRun::create(['group' => 'beeren', 'function' => 'achtung', 'model' => 'm', 'status' => 'ok', 'started_at' => now(),
            'items' => [['title' => 'Hinweis', 'text' => 'Test', 'product' => 'paradeiser']]]);

        foreach (['/app/obst-gemuese/massnahmen', '/app/obst-gemuese/ki'] as $url) {
            $body = $this->get($url.'?markt=DE')->assertOk()->getContent();
            $this->assertStringContainsString('Tomate (Paradeiser)', $body, $url);
            $this->assertStringNotContainsString('Karfiol (Blumenkohl)', $body, $url);        // keine österreichische Form
        }
        $body = $this->get('/app/obst-gemuese/massnahmen?markt=AT')->getContent();
        $this->assertStringContainsString('Paradeiser (Tomate)', $body);                      // Österreich unverändert
    }

    public function test_market_and_season_pages_do_not_talk_about_austria_in_other_markets(): void
    {
        $this->setUpUser();

        $de = $this->get('/app/obst-gemuese/markt?markt=DE')->assertOk()->getContent();
        $this->assertStringContainsString('Deutschlands', $de);
        $this->assertStringNotContainsString('Österreichs Einfuhren', $de);
        $this->assertStringNotContainsString('RollAMA', $de);

        $ch = $this->get('/app/obst-gemuese/markt?markt=CH')->getContent();
        $this->assertStringContainsString('der Schweiz', $ch);
        $this->assertStringContainsString('Schweizer Zollverwaltung', $ch);

        $season = $this->get('/app/obst-gemuese/saison?markt=DE')->assertOk()->getContent();
        $this->assertStringContainsString('heimische Saison in Deutschland', $season);
        $this->assertStringContainsString('vorerst wie in Österreich angenommen', $season);

        $this->get('/app/obst-gemuese/sorte/apfel?markt=CH&rolle=einkauf')->assertOk()->assertSee('Saison in Schweiz')->assertSee('vorerst wie in Österreich angenommen');
    }

    public function test_season_is_only_shown_where_the_market_has_domestic_growing(): void
    {
        app(StammdatenImporter::class)->import();
        $traube = \App\Modules\FreshRadar\Models\Product::where('key', 'weintraube')->first();   // in AT mit Anbau, in DE/CH nicht hinterlegt
        $this->assertNotEmpty($traube->seasonMonths('AT'));
        $this->assertSame([], $traube->seasonMonths('DE'));
        $this->assertNotEmpty(\App\Modules\FreshRadar\Models\Product::where('key', 'apfel')->first()->seasonMonths('DE'));
    }

    public function test_weather_map_lists_only_regions_relevant_for_the_market(): void
    {
        $this->setUpUser();
        $map = app(\App\Modules\FreshRadar\Services\WeatherMap::class);

        $labels = fn (string $market) => \App\Support\Market::with($market, fn () => collect($map->build('europa', '7', 'regen')['points'])->pluck('label')->all());
        $de = $labels('DE');
        $at = $labels('AT');

        $this->assertContains('Altes Land (Niedersachsen/Hamburg)', $de);
        $this->assertNotContains('Steirisches Vulkanland', $de);                              // österreichische Anbauregion gehört nicht in die deutsche Karte
        $this->assertContains('Steirisches Vulkanland', $at);
        $this->assertNotContains('Altes Land (Niedersachsen/Hamburg)', $at);
    }

    public function test_weather_fallback_reason_is_one_readable_sentence(): void
    {
        app(StammdatenImporter::class)->import();
        \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'meteoalarm', 'market' => 'AT', 'subject_type' => 'country', 'subject_key' => 'ES', 'metric' => 'warning_max_severity',
            'period' => 'x', 'value' => 0, 'status' => 'ok', 'fetched_at' => now()->subDays(2)]);   // veraltet
        \App\Modules\FreshRadar\Models\Observation::create(['source_key' => 'met_norway', 'market' => 'AT', 'subject_type' => 'region', 'subject_key' => 'Almería (ES)', 'metric' => 'forecast7d',
            'period' => 'x', 'value' => 0, 'status' => 'ok', 'fetched_at' => now(),
            'payload' => ['frost_days' => 0, 'heat_days' => 0, 'max_wind_ms' => 3, 'tmin' => 5, 'tmax' => 15]]);

        $w = (new \App\Modules\FreshRadar\Risk\InputBuilder(config('freshradar_methodik')))->build()['paradeiser']['weather'];
        $reason = $w['forecast']['fallback_reason'] ?? '';

        $this->assertStringStartsWith('Amtliche Warnungen veraltet (letzter Abruf', $reason);
        $this->assertSame(1, substr_count($reason, '('));                         // keine verschachtelten Klammern
    }
}
