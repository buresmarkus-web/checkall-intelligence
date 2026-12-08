<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Support\Carbon;

/**
 * Lesesicht des CommodityRadar (Schritt 1: Kennzahlen, noch keine Lagebewertung).
 * Weltmarktpreise sind für alle Märkte gleich (in US-Dollar notiert); je Markt unterscheidet sich die Währung (€ bzw. CHF).
 * Datenlücke = null bzw. 'gap' => true. Nie 0, nie Ersatzwert; fehlt der Wechselkurs, wird in US-Dollar gezeigt und das gesagt.
 */
class CommodityBoard
{
    private ?array $fx = null;

    /** @var array<string,\Illuminate\Support\Collection> */
    private array $originRows = [];

    /** Währung des Marktes: AT/DE = EUR, CH = CHF, oder USD. */
    public function currencyFor(string $market, bool $usd): string
    {
        return $usd ? 'USD' : (string) config("markets.markets.$market.currency", 'EUR');
    }

    /** @return array<string,array<string,float>> Währung => (Monat => Einheiten je Euro) */
    private function fx(): array
    {
        if ($this->fx !== null) {
            return $this->fx;
        }
        $this->fx = [];
        foreach ($this->current('fx') as $o) {
            if ($o->status !== 'ok') {
                continue;
            }
            $this->fx[$o->subject_key] = collect($o->payload['points'] ?? [])->mapWithKeys(fn ($p) => [$p[0] => (float) $p[1]])->all();
        }

        return $this->fx;
    }

    /**
     * Herkunft der Importe eines Rohstoffs in einem Markt (Summe der letzten 12 Monate nach Lieferland laut Zoll).
     * Rückgabe: ['gap' => Grund] oder ['months','hhi','top_share','top' => [ISO => Anteil 0–1],'total_eur','from','to'].
     */
    public function origin(string $market, string $key): array
    {
        $codes = (array) config("commodities.items.$key.hs", []);
        if (! isset(config('commodities.origin.markets')[$market])) {
            return ['gap' => 'die Importstatistik für '.config("markets.markets.$market.name").' ist für Rohstoffe noch nicht angebunden'];
        }
        if ($codes === []) {
            return ['gap' => 'kein Warencode für diesen Rohstoff hinterlegt'];
        }
        $this->originRows[$market] ??= Observation::where('source_key', 'comext_commodities')->where('market', $market)->where('subject_type', 'hs_commodity')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->get()->sortByDesc('fetched_at')->unique('subject_key')->keyBy('subject_key');
        $rows = collect($codes)->map(fn ($c) => $this->originRows[$market]->get($c))->filter();
        $ok = $rows->filter(fn ($o) => $o->status === 'ok' && $o->value > 0);
        if ($ok->isEmpty()) {
            return ['gap' => $rows->first()?->gap_reason ?? 'noch nicht abgerufen'];
        }
        $partners = [];
        foreach ($ok as $o) {
            foreach ((array) ($o->payload['partners'] ?? []) as $p => $v) {
                $partners[$p] = ($partners[$p] ?? 0) + $v;
            }
        }
        arsort($partners);
        $total = array_sum($partners);
        $shares = array_map(fn ($v) => $v / $total, $partners);

        return [
            'months' => (int) $ok->max(fn ($o) => $o->payload['months'] ?? 0), 'hhi' => array_sum(array_map(fn ($x) => $x * $x, $shares)),
            'top_share' => (float) reset($shares), 'top' => array_slice($shares, 0, 6, true),
            'eu_share' => array_sum(array_intersect_key($shares, array_flip((array) config('commodities.origin.eu')))), 'total_eur' => $total, 'from' => $ok->min(fn ($o) => $o->payload['from'] ?? null), 'to' => $ok->max('period'),
        ];
    }

    /** Deutscher Ländername zu einem ISO-Code (Stammdaten, sonst Systemliste, sonst der Code selbst). */
    public static function countryName(string $iso): string
    {
        static $names = null;
        $names ??= \App\Modules\FreshRadar\Models\Country::pluck('name_de', 'iso2')->all();
        if (! empty($names[$iso])) {
            return $names[$iso];
        }
        if (class_exists(\Locale::class)) {
            $n = \Locale::getDisplayRegion('-'.$iso, 'de');
            if ($n && $n !== $iso && ! str_starts_with($n, 'Unbekannt')) {
                return $n;
            }
        }

        return $iso;
    }

    /** @return array<string,float> Monat => Preis in US-Dollar (leer bei Datenlücke) */
    public function rawUsd(string $key): array
    {
        $o = $this->current('commodity')->get($key);
        if (! $o || $o->status !== 'ok') {
            return [];
        }

        return collect($o->payload['points'] ?? [])->mapWithKeys(fn ($p) => [$p[0] => (float) $p[1]])->all();
    }

    /** @return array<string,array<string,float>> Währung => (Monat => Einheiten je Euro) */
    public function fxPerEur(): array
    {
        return $this->fx();
    }

    /** Preis eines Monats in der Zielwährung; null, wenn der Wechselkurs des Monats fehlt. */
    private function convert(float $usd, string $ym, string $currency): ?float
    {
        if ($currency === 'USD') {
            return $usd;
        }
        $usdPerEur = $this->fx()['USD'][$ym] ?? null;
        if (! $usdPerEur) {
            return null;
        }
        $eur = $usd / $usdPerEur;
        if ($currency === 'EUR') {
            return $eur;
        }
        $perEur = $this->fx()[$currency][$ym] ?? null;

        return $perEur ? $eur * $perEur : null;
    }

    /** @return array<string,array<string,mixed>> Rohstoff => Kennzahlen (siehe item()) */
    public function items(string $currency): array
    {
        $out = [];
        $obs = $this->current('commodity');
        foreach (config('commodities.items') as $key => $def) {
            $out[$key] = $this->item($key, $def, $obs->get($key), $currency);
        }

        return $out;
    }

    public function one(string $key, string $currency): ?array
    {
        $def = config("commodities.items.$key");
        if (! $def) {
            return null;
        }

        return $this->item($key, $def, $this->current('commodity')->get($key), $currency);
    }

    /** Kennzahlen: Preis, Veränderung zu Vormonat/3 Monaten/Vorjahr, Verlauf; 'gap' wenn kein aktueller Wert. */
    private function item(string $key, array $def, ?Observation $o, string $currency): array
    {
        $base = ['key' => $key, 'name' => $def['name'], 'group' => $def['group'], 'per' => $def['per'], 'gap' => true, 'reason' => 'Datenlücke', 'currency' => $currency];
        if (! $o || $o->status !== 'ok' || $o->value === null) {
            return ['reason' => $o?->gap_reason ?? 'noch nicht abgerufen'] + $base;
        }
        $points = (array) ($o->payload['points'] ?? []);
        $series = [];
        foreach ($points as [$ym, $v]) {
            $c = $this->convert((float) $v, $ym, $currency);
            if ($c !== null) {
                $series[$ym] = $c;
            }
        }
        $ym = $o->period;
        $value = $series[$ym] ?? null;
        $shownCur = $currency;
        if ($value === null) {   // Wechselkurs des letzten Monats fehlt → ehrlich in US-Dollar zeigen
            $shownCur = 'USD';
            $series = collect($points)->mapWithKeys(fn ($p) => [$p[0] => (float) $p[1]])->all();
            $value = (float) $o->value;
        }
        $pct = function (int $months) use ($series, $ym, $value) {
            $ref = $series[Carbon::createFromFormat('Y-m-d', $ym.'-01')->subMonths($months)->format('Y-m')] ?? null;

            return $ref !== null && $ref > 0 ? round(($value / $ref - 1) * 100, 1) : null;
        };

        return [
            'key' => $key, 'name' => $def['name'], 'group' => $def['group'], 'per' => $def['per'], 'gap' => false, 'reason' => null,
            'value' => $value, 'currency' => $shownCur, 'asked' => $currency, 'period' => $ym, 'fetched' => $o->fetched_at,
            'm1' => $pct(1), 'm3' => $pct(3), 'y1' => $pct(12),
            'series' => $series,
        ];
    }

    /** @return array<string,array{label:string,value:?float,m1:?float,y1:?float,period:?string}> Indizes (2010 = 100) je Gruppe */
    public function indices(): array
    {
        $obs = $this->current('index');
        $out = [];
        foreach (config('commodities.indices') as $key => $def) {
            $o = $obs->get($key);
            if (! $o || $o->status !== 'ok' || $o->value === null) {
                $out[$key] = ['label' => $def['label'], 'value' => null, 'm1' => null, 'y1' => null, 'period' => null];

                continue;
            }
            $pts = collect($o->payload['points'] ?? [])->mapWithKeys(fn ($p) => [$p[0] => (float) $p[1]]);
            $at = fn (int $m) => $pts->get(Carbon::createFromFormat('Y-m-d', $o->period.'-01')->subMonths($m)->format('Y-m'));
            $pct = fn ($ref) => $ref ? round(((float) $o->value / $ref - 1) * 100, 1) : null;
            $out[$key] = ['label' => $def['label'], 'value' => (float) $o->value, 'm1' => $pct($at(1)), 'y1' => $pct($at(12)), 'period' => $o->period];
        }

        return $out;
    }

    /** Stärkste Veränderungen zum Vormonat. @return array{up:list<array>,down:list<array>} */
    public function movers(array $items, int $n = 5): array
    {
        $with = collect($items)->filter(fn ($i) => ! $i['gap'] && $i['m1'] !== null);

        return [
            'up' => $with->sortByDesc('m1')->filter(fn ($i) => $i['m1'] > 0)->take($n)->values()->all(),
            'down' => $with->sortBy('m1')->filter(fn ($i) => $i['m1'] < 0)->take($n)->values()->all(),
        ];
    }

    /** Stand der Daten (letzter Abruf) – für Admin-Anzeige. */
    public function fetchedAt(): ?Carbon
    {
        $t = $this->valid('commodity')->max('fetched_at');

        return $t ? Carbon::parse($t) : null;
    }

    /** Je Rohstoff/Index/Kurs der neueste Eintrag (auch eine Datenlücke von heute schlägt einen älteren Wert nicht – es zählt der jüngste Abruf). @return \Illuminate\Support\Collection<string,Observation> */
    private function current(string $type)
    {
        return $this->valid($type)->get()->sortByDesc('fetched_at')->unique('subject_key')->keyBy('subject_key');
    }

    private function valid(string $type)
    {
        return Observation::where('source_key', 'wb_pinksheet')->where('subject_type', $type)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()));
    }
}
