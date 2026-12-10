<?php

namespace App\Modules\EconomyRadar\Collectors;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Kleiner Leser für die Eurostat-Statistik-Schnittstelle (JSON-stat): liefert je Land (und Dimension) die Monatsreihe. */
class Eurostat
{
    private const BASE = 'https://ec.europa.eu/eurostat/api/dissemination/statistics/1.0/data/';

    /**
     * @param  array<string,string|list<string>>  $filters  Dimension => Wert(e); wiederholte Parameter, wie es die Schnittstelle verlangt
     * @return array<string,array<string,float>> Schlüssel „GEO|DIM“ (DIM = Wert der mehrwertigen Dimension oder leer) => [Monat => Wert]
     */
    public function series(string $dataset, array $filters, string $multi = ''): array
    {
        $q = ['format=JSON', 'lang=EN', 'sinceTimePeriod='.now()->subMonths(60)->format('Y-m')];
        foreach ($filters as $k => $vals) {
            foreach ((array) $vals as $v) {
                $q[] = $k.'='.rawurlencode($v);
            }
        }
        $r = Http::timeout(90)->retry(2, 3000, throw: false)->withHeaders(['User-Agent' => 'CHECKALL-Intelligence'])->get(self::BASE.$dataset.'?'.implode('&', $q));
        if (! $r->successful() || ! is_array($r->json('dimension')) || ! is_array($r->json('id'))) {
            throw new RuntimeException("Eurostat $dataset: ".($r->successful() ? 'unerwartetes Format' : 'HTTP '.$r->status()));
        }
        $d = $r->json();
        $ids = $d['id'];
        $sizes = $d['size'];
        $idx = [];
        foreach ($d['dimension'] as $dim => $x) {
            $idx[$dim] = array_keys($x['category']['index']);
        }
        $out = [];
        foreach ((array) ($d['value'] ?? []) as $flat => $value) {
            $n = (int) $flat;
            $pos = [];
            foreach (array_reverse($sizes) as $s) {
                $pos[] = $n % $s;
                $n = intdiv($n, $s);
            }
            $pos = array_reverse($pos);
            $key = [];
            foreach ($ids as $i => $dim) {
                $key[$dim] = $idx[$dim][$pos[$i]] ?? null;
            }
            if (! is_numeric($value) || ! isset($key['geo'], $key['time'])) {
                continue;
            }
            $out[$key['geo'].'|'.($multi !== '' ? ($key[$multi] ?? '') : '')][$key['time']] = (float) $value;
        }
        foreach ($out as &$m) {
            ksort($m);
        }

        return $out;
    }
}
