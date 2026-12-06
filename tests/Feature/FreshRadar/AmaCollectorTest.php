<?php

namespace Tests\Feature\FreshRadar;

use App\Modules\FreshRadar\Collectors\AmaCollector;
use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\AmaNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AmaCollectorTest extends TestCase
{
    use RefreshDatabase;

    /** Auszug in der Form, wie die PDF-Bibliothek den echten Bericht liefert (Ausgabe vom 30. November 2026, KW 41–44). */
    private const TEXT = <<<'TXT'
Inhalt ... Ausgabe vom 30. November 2026
Auswahl Großhandelspreise Großgrünmarkt Wien in EUR/kg, exkl. USt.,
bei Abholung
Produkt Einheit Ursprung
KW 41 KW 42 KW 43 KW 44
von bis von bis von bis von bis
Apfel kg Italien 1,00 2,80 1,00 2,80 1,00 2,80 1,00 3,20
Apfel kg Österreich 1,20 2,50 1,20 2,50 1,20 2,50 1,20 2,20
Bananen kg Südamerika 1,33 2,00 1,33 2,00 1,33 2,00 1,39 2,00
Birnen kg Niederlande - - - - - - 2,80 -
Erdbeeren kg Belgien 6,98 - 3,98 6,98 6,98 7,50 8,73 -
Zwiebel kg Costa Rica 1,00 2,00 1,00 2,00 1,00
Spargel Stk Peru - - - - - - - -
GRAFIKEN ÖSTERREICH
TXT;

    public function test_latest_link_is_the_first_report_after_the_marker_not_an_older_one_before_it(): void
    {
        $html = '<a href="/media/aaaa/marktbericht_alt.pdf">alt</a> ... Aktueller Marktbericht <a href="/media/oy5krqxv/marktbericht_oktober_obst_.pdf">neu</a> <a href="/media/unsel/marktbericht_jaenner.pdf">x</a>';

        $this->assertSame('https://www.ama.at/media/oy5krqxv/marktbericht_oktober_obst_.pdf', (new AmaCollector)->latestLink($html, 'https://www.ama.at'));
        $this->assertNull((new AmaCollector)->latestLink('<html>Seite ohne Marker</html>', 'https://www.ama.at'));
    }

    public function test_parses_products_origins_and_weeks_and_discards_misaligned_rows(): void
    {
        $p = (new AmaCollector)->parse(self::TEXT);

        $this->assertSame('30. November 2026', $p['issue']);
        $this->assertSame(6, count($p['items']));                        // Zwiebel-Zeile mit 5 statt 8 Zahlen verworfen
        $this->assertSame(1, $p['discarded']);
        $apfelAt = collect($p['items'])->first(fn ($i) => $i['product'] === 'Apfel' && $i['origin'] === 'Österreich');
        $this->assertSame(['from' => 1.2, 'to' => 2.2], $apfelAt['weeks'][44]);
        $south = collect($p['items'])->first(fn ($i) => $i['origin'] === 'Südamerika');
        $this->assertSame('Bananen', $south['product']);
        $this->assertSame(2026, $p['year_of'][41]);
    }

    public function test_weeks_without_report_are_not_stored_as_zero(): void
    {
        Http::fake([
            '*marktbericht' => Http::response('Aktueller Marktbericht <a href="/media/x1/b.pdf">x</a>'),
            '*b.pdf' => Http::response('%PDF-1.4 kaputt'),
        ]);

        $run = app(CollectorRunner::class)->run('ama');

        $this->assertSame('error', $run->status);                          // nicht lesbares PDF = sichtbarer Fehler, keine Daten
        $this->assertSame(0, Observation::where('source_key', 'ama')->count());
    }

    public function test_year_rolls_back_for_late_weeks_in_a_january_issue(): void
    {
        $text = "Ausgabe vom 15. Januar 2027\nAuswahl Großhandelspreise Großgrünmarkt Wien\nKW 51 KW 52 KW 1 KW 2\nvon bis von bis von bis von bis\nApfel kg Italien 1,00 2,00 1,00 2,00 1,00 2,00 1,00 2,00\nGRAFIKEN ÖSTERREICH";

        $p = (new AmaCollector)->parse($text);

        $this->assertSame(2026, $p['year_of'][51]);
        $this->assertSame(2027, $p['year_of'][1]);
    }

    public function test_report_names_are_matched_with_umlauts_plural_and_synonyms(): void
    {
        $this->assertTrue(AmaNames::matches('apfel', 'Apfel'));          // Bericht „Apfel“, Katalog „Äpfel“
        $this->assertTrue(AmaNames::matches('paradeiser', 'Tomaten'));
        $this->assertTrue(AmaNames::matches('zwetschke', 'Pflaumen'));
        $this->assertTrue(AmaNames::matches('honigmelone', 'Zuckermelone'));
        $this->assertFalse(AmaNames::matches('apfel', 'Birnen'));
        $this->assertFalse(AmaNames::matches('kohlrabi', 'Kohl'));      // nicht raten: „Kohl“ ist eine andere Ware
    }
}
