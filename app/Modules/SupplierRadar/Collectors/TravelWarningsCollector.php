<?php

namespace App\Modules\SupplierRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Auswärtiges Amt, Reise- und Sicherheitshinweise (Open-Data-Schnittstelle): je Land die Warnstufe.
 * Wert: 3 = Reisewarnung · 2 = Teilreisewarnung oder situationsbedingte Warnung · 1 = teilweise situationsbedingte Warnung · 0 = keine Warnung.
 * Inhalte werden nicht verändert; Herkunft (Auswärtiges Amt) wird in der Anzeige genannt.
 */
class TravelWarningsCollector implements Collector
{
    public function collect(): array
    {
        $r = Http::timeout(60)->retry(2, 3000, throw: false)->withHeaders(['User-Agent' => 'CHECKALL-Intelligence'])->get(config('freshradar.sources.travel_warnings.url'));
        if (! $r->successful()) {
            throw new RuntimeException('Auswärtiges Amt: HTTP '.$r->status());
        }
        $items = $r->json('response');
        if (! is_array($items)) {
            throw new RuntimeException('Auswärtiges Amt: unerwartetes Format (Feld "response" fehlt)');
        }
        $rows = [];
        foreach ($items as $item) {
            if (! is_array($item) || empty($item['countryCode']) || strlen((string) $item['countryCode']) !== 2) {
                continue;
            }
            $flag = fn (string $k) => filter_var($item[$k] ?? false, FILTER_VALIDATE_BOOLEAN);
            $value = $flag('warning') ? 3 : (($flag('partialWarning') || $flag('situationWarning')) ? 2 : ($flag('situationPartWarning') ? 1 : 0));
            $rows[] = ['subject_type' => 'country', 'subject_key' => strtoupper($item['countryCode']), 'metric' => 'travel_warning', 'period' => 'current', 'value' => (float) $value, 'payload' => [
                'name' => (string) ($item['countryName'] ?? ''), 'warning' => $flag('warning'), 'partial' => $flag('partialWarning'), 'situation' => $flag('situationWarning'), 'situation_part' => $flag('situationPartWarning'),
                'effective' => ! empty($item['effective']) ? date('c', (int) $item['effective']) : null,
            ]];
        }
        if (count($rows) < 100) {
            throw new RuntimeException('Auswärtiges Amt: nur '.count($rows).' Länder geliefert – Quelle unvollständig');
        }

        return $rows;
    }
}
