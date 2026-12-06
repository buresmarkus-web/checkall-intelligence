<?php

namespace App\Modules\FreshRadar\Ai;

/**
 * Belegprüfung im Code (nicht dem Modell überlassen):
 *  - Achtung/Ausblick: jede Aussage nennt Fakt-Nummern mit wörtlichem Zitat; beides muss in den gesendeten Fakten stehen.
 *  - Nachrichten: die Adresse muss unter den tatsächlichen Suchtreffern des Laufs gewesen sein.
 * Was nicht belegt ist, wird verworfen und mit Grund festgehalten.
 */
class Verifier
{
    /**
     * @param  list<array<string,mixed>>  $items
     * @param  array<string,array{product:?string,text:string}>  $facts
     * @return array{0:list<array<string,mixed>>,1:list<array{reason:string,item:mixed}>}
     */
    public function byFacts(array $items, array $facts, array $productKeys, int $max): array
    {
        $ok = [];
        $dropped = [];
        foreach ($items as $it) {
            if (! is_array($it) || trim((string) ($it['text'] ?? '')) === '') {
                $dropped[] = ['reason' => 'Aussage ohne Text', 'item' => $it];

                continue;
            }
            $product = $it['product'] ?? 'gruppe';
            if ($product !== 'gruppe' && ! in_array($product, $productKeys, true)) {
                $dropped[] = ['reason' => "Unbekannte Sorte „{$product}“", 'item' => $it];

                continue;
            }
            $evidence = $it['evidence'] ?? [];
            if (! is_array($evidence) || $evidence === []) {
                $dropped[] = ['reason' => 'Kein Beleg angegeben', 'item' => $it];

                continue;
            }
            $bad = null;
            foreach ($evidence as $e) {
                $id = (string) ($e['fact_id'] ?? '');
                $quote = $this->norm((string) ($e['quote'] ?? ''));
                if (! isset($facts[$id])) {
                    $bad = "Fakt $id existiert nicht";
                    break;
                }
                if (mb_strlen($quote) < 3 || ! str_contains($this->norm($facts[$id]['text']), $quote)) {
                    $bad = "Zitat nicht in Fakt $id gefunden";
                    break;
                }
            }
            if ($bad !== null) {
                $dropped[] = ['reason' => $bad, 'item' => $it];

                continue;
            }
            $ok[] = $it;
        }

        return [array_slice($ok, 0, $max), $dropped];
    }

    /**
     * @param  list<array<string,mixed>>  $items
     * @param  array<string,array{title:?string,age:?string}>  $found  Suchtreffer: normalisierte Adresse => Angaben
     * @return array{0:list<array<string,mixed>>,1:list<array{reason:string,item:mixed}>}
     */
    public function byUrls(array $items, array $found, int $max): array
    {
        $ok = [];
        $dropped = [];
        foreach ($items as $it) {
            $url = $this->url((string) ($it['url'] ?? ''));
            if (! is_array($it) || trim((string) ($it['title'] ?? '')) === '' || trim((string) ($it['summary'] ?? '')) === '') {
                $dropped[] = ['reason' => 'Meldung ohne Titel oder Zusammenfassung', 'item' => $it];

                continue;
            }
            if ($url === '' || ! isset($found[$url])) {
                $dropped[] = ['reason' => 'Adresse nicht unter den Suchtreffern dieses Laufs', 'item' => $it];

                continue;
            }
            // Datum nur aus dem Suchtreffer, nie vom Modell
            $it['url'] = $found[$url]['raw'];
            $it['published'] = $found[$url]['age'];
            $ok[] = $it;
        }

        return [array_slice($ok, 0, $max), $dropped];
    }

    public function url(string $u): string
    {
        $u = trim($u);
        $u = preg_replace('/#.*$/', '', $u);

        return rtrim(mb_strtolower($u), '/');
    }

    private function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $s)));
    }
}
