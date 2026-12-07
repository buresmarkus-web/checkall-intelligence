<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Country;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * RASFF Window (EU-Schnellwarnsystem): Meldungen der letzten 30 Tage je Herkunftsland, Kategorien
 * „fruits and vegetables“ und „nuts, nut products and seeds“. Die Zuordnung erfolgt nur über das Land:
 * eine Meldung heißt NICHT, dass genau diese Sorte oder Charge betroffen ist.
 * Je Land eine Beobachtung (Anzahl). Länder ohne Meldung erhalten eine echte 0, weil die Quelle erreichbar war.
 */
class RasffCollector implements Collector
{
    private const CATEGORIES = [18448 => 'fruits and vegetables', 18427 => 'nuts, nut products and seeds'];

    private const DAYS = 30;

    public function collect(): array
    {
        $since = now('UTC')->subDays(self::DAYS);
        $byCountry = [];
        $seen = [];
        $okCategories = 0;

        foreach (self::CATEGORIES as $id => $name) {
            try {
                foreach ($this->recent($id, $since) as $n) {
                    $ref = $n['notifId'] ?? ($n['reference'] ?? null);
                    if ($ref === null || isset($seen[$ref])) {
                        continue;
                    }
                    $seen[$ref] = true;
                    foreach ($n['originCountries'] ?? [] as $o) {
                        $iso = strtoupper((string) ($o['isoCode'] ?? ''));
                        if (strlen($iso) !== 2) {
                            continue;
                        }
                        $byCountry[$iso][] = [
                            'reference' => $n['reference'] ?? null,
                            'date' => $n['ecValidationDate'] ?? null,
                            'subject' => mb_substr(trim((string) ($n['subject'] ?? '')), 0, 160),
                            'category' => $name,
                        ];
                    }
                }
                $okCategories++;
            } catch (Throwable $e) {
                if ($okCategories === 0 && $id === array_key_last(self::CATEGORIES)) {
                    throw new RuntimeException('RASFF: keine Kategorie abrufbar ('.$e->getMessage().')');
                }
            }
        }
        if ($okCategories < count(self::CATEGORIES)) {
            throw new RuntimeException('RASFF: nicht alle Kategorien abrufbar – Daten werden nicht teilweise übernommen');
        }

        $rows = [];
        $iso2 = Country::pluck('iso2')->all() ?: array_keys($byCountry);
        foreach (array_unique(array_merge($iso2, array_keys($byCountry))) as $iso) {
            $list = $byCountry[$iso] ?? [];
            $rows[] = [
                'subject_type' => 'country', 'subject_key' => $iso, 'metric' => 'rasff_30d_count', 'period' => 'rolling30',
                'value' => count($list), 'payload' => ['latest' => array_slice($list, 0, 5), 'items' => array_slice($list, 0, 150)],
            ];
        }

        return $rows;
    }

    /** @return list<array> Meldungen seit $since (API liefert absteigend nach Datum) */
    private function recent(int $category, Carbon $since): array
    {
        $out = [];
        for ($page = 1; $page <= 20; $page++) {
            $r = Http::timeout(30)->retry(2, 2000, throw: false)->asJson()->post(config('freshradar.sources.rasff.url'), [
                'parameters' => ['pageNumber' => $page, 'itemsPerPage' => 25],
                'productCategory' => [$category],
            ]);
            if (! $r->successful()) {
                throw new RuntimeException("Kategorie $category: HTTP ".$r->status());
            }
            $items = $r->json('notifications');
            if (! is_array($items)) {
                throw new RuntimeException("Kategorie $category: unerwartetes Format");
            }
            if ($items === []) {
                break;
            }
            foreach ($items as $n) {
                $ts = $this->date($n['ecValidationDate'] ?? null);
                if ($ts === null || $ts->lt($since)) {
                    return $out;
                }
                $out[] = $n;
            }
        }

        return $out;
    }

    private function date(?string $s): ?Carbon
    {
        if ($s === null) {
            return null;
        }
        try {
            return Carbon::createFromFormat('d-m-Y H:i:s', $s, 'UTC') ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
