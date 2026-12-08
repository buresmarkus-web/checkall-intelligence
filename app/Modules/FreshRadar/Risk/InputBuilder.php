<?php

namespace App\Modules\FreshRadar\Risk;

use Illuminate\Support\Carbon;
use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\SourceStatus;
use Carbon\CarbonInterface;

/**
 * Stellt je Sorte die Eingangswerte der Risk Engine aus Stammdaten und Beobachtungen zusammen.
 * Was fehlt oder veraltet ist, wird als ['gap' => Grund] übergeben – nie als 0.
 */
class InputBuilder
{
    private CarbonInterface $now;

    private string $market;

    /** @var array<string,mixed> */
    private array $profile;

    public function __construct(private array $cfg, ?CarbonInterface $now = null, ?string $market = null)
    {
        $this->now = $now ?? now('Europe/Vienna');
        $this->market = $market ?? \App\Support\Market::current();
        $this->profile = \App\Support\Market::profile($this->market);
    }

    /** @return array<string,array> Sorten-Schlüssel => Eingang */
    public function build(): array
    {
        $products = Product::with(['regionAt', 'regionImport', 'alternatives'])->where('active', true)->orderBy('id')->get();
        $domesticRegions = \App\Modules\FreshRadar\Models\Region::whereIn('type', ['anbau_de', 'anbau_ch'])->get()->keyBy('id');
        $countries = Country::all()->keyBy('iso2');

        $meteo = $this->bySubject('meteoalarm', 'warning_max_severity');
        $gdacs = Observation::where('source_key', 'gdacs')->where('status', 'ok')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $this->now))->get()->groupBy('subject_key');
        $fx = $this->bySubject('fx', 'fx_rate_eur');
        $fx30 = $this->bySubject('fx', 'fx_rate_eur_30d');
        $ps = $this->profile['power'];
        $power = $this->latest($ps['source'], 'power_ahead_avg', $ps['subject'], true);
        $power7 = $this->latest($ps['source'], 'power_7d_avg', $ps['subject'], true);
        $diesel = $this->dieselInput();
        $imports = Observation::where('source_key', $this->profile['imports_source'])->where('market', $this->market)->where('metric', 'import_value_eur')->where('status', 'ok')->orderByDesc('period')->get()->groupBy('subject_key');
        $importGaps = Observation::where('source_key', $this->profile['imports_source'])->where('market', $this->market)->where('metric', 'import_value_eur')->where('status', 'gap')->get()->keyBy('subject_key');
        $crops = Observation::where('source_key', 'apro_crops')->where('market', $this->market)->get()->groupBy('subject_key');
        $met = Observation::where('source_key', 'met_norway')->get()->keyBy('subject_key');
        $rasff = Observation::where('source_key', 'rasff')->where('status', 'ok')->get()->keyBy('subject_key');
        $eppo = Observation::where('source_key', 'eppo')->orderByDesc('period')->get()->groupBy('subject_key');

        $market = $this->marketWeights($products, $imports, $crops);
        $out = [];

        foreach ($products as $p) {
            // Heimische Saison/Ernte gibt es nur für Märkte mit hinterlegtem Anbau (heute Österreich); sonst gilt die Sorte als Importware.
            // Heimische Anbauregion des Marktes: Österreich = region_at, Deutschland/Schweiz = Stammdaten „anbau_markt“ (Entwurf; Saison vorerst wie Österreich).
            $home = $this->market === config('markets.default', 'AT') ? $p->regionAt : ($domesticRegions[($p->domestic ?? [])[$this->market] ?? 0] ?? null);
            $domestic = $home !== null;
            $status = $domestic ? $this->seasonStatus($p->season_months ?? [], $p->storable) : 'import';
            $inSeason = in_array($status, ['ernte', 'lager', 'saison'], true);
            [$harvest, $harvestAsof] = $this->harvest($p->culture_code, $crops);

            $useAt = $domestic && $inSeason && ($harvest === null || $harvest > 0);
            $regionNote = null;
            if (! $domestic && $p->regionAt) {
                $regionNote = 'Heimischer Anbau für '.$this->profile['name'].' ist für diese Sorte nicht hinterlegt – bewertet nach Importherkunft';
            }
            if ($inSeason && $domestic && $harvest !== null && $harvest <= 0) {
                $regionNote = 'Eurostat meldet 0 t Ernte in '.$this->profile['name'].' – bewertet nach Importherkunft';
            } elseif ($useAt && $harvest === null) {
                $regionNote = 'Heimischer Anbau ('.$this->profile['name'].') nicht amtlich bestätigt (keine Erntemenge abrufbar)';
            }
            $region = $useAt ? $home : $p->regionImport;

            $in = [
                'market' => $this->market, 'origin' => $this->profile['origin'], 'brenner' => (bool) $this->profile['brenner'],
                'key' => $p->key, 'name' => $p->name_de, 'category' => $p->category, 'durability' => $p->durability,
                'storable' => $p->storable, 'season_status' => $status, 'group_position' => $p->is_group_position,
                'region_note' => $regionNote, 'alternatives' => $p->alternatives->count(),
                'market_weight' => $p->weight_override ?? ($market[$p->key]['weight'] ?? null),
                'market_note' => $p->weight_override ? "Sortenwert {$p->weight_override} von 5 vom Administrator festgelegt (statt automatischer Herleitung)" : ($market[$p->key]['note'] ?? null),
            ];

            if ($region === null) {
                $in['active'] = null;
                $gap = ['gap' => 'keine Herkunftsregion hinterlegt'];
                $in += ['weather' => $gap, 'events' => $gap, 'fx' => $gap];
                $in['active'] = ['type' => 'import', 'label' => '—', 'country' => null, 'country_name' => 'unbekannt', 'lat' => 0, 'lon' => 0, 'eu' => true];
            } else {
                $c = $countries[$region->country_iso2] ?? null;
                $iso = $region->country_iso2;
                $in['active'] = [
                    'type' => $useAt ? 'at' : 'import', 'label' => $region->label, 'country' => $iso,
                    'country_name' => $c?->name_de ?? $iso, 'lat' => $region->lat, 'lon' => $region->lon, 'eu' => $region->eu,
                ];
                $in['weather'] = $this->weatherInput($c, $meteo, $region->label, $met);
                $in['events'] = $this->eventsInput($iso, $gdacs);
                $in['fx'] = $this->fxInput($useAt, $c, $fx, $fx30);
            }

            $in['eppo'] = $this->eppoInput($p->family, $eppo);
            $in['rasff'] = $this->rasffInput($region?->country_iso2, $rasff);
            $in['hhi'] = $this->hhiInput($p->hs_code, $imports, $importGaps);
            $in['hicp'] = $this->hicpInput($p->category);
            $in['power'] = $this->powerInput($power, $power7);
            $in['diesel'] = $diesel;
            $out[$p->key] = $in;
        }

        return $out;
    }

    // ------------------------------------------------------------ Einzelne Eingänge

    private function weatherInput(?Country $c, $meteo, string $regionLabel, $met): array
    {
        if ($c === null || $c->meteoalarm_slug === null) {
            return $this->forecastInput($regionLabel, $met);
        }
        $o = $meteo[$c->iso2] ?? null;
        $gap = null;
        if ($o === null) {
            $gap = 'noch kein Abruf für '.$c->name_de;
        } elseif ($o->status === 'gap') {
            $gap = $o->gap_reason ?? 'Abruf fehlgeschlagen';
        } elseif (! $this->fresh('meteoalarm', $o->fetched_at)) {
            $gap = 'Warnungen veraltet (letzter Abruf '.$o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i').')';
        }
        if ($gap === null) {
            return ['severity' => (int) $o->value, 'active_count' => (int) ($o->payload['active_count'] ?? 0), 'asof' => $o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i')];
        }

        // Amtliche Warnungen nicht verfügbar: aktuelle Vorhersage als gekennzeichneter, gedeckelter Ersatz – sonst Lücke.
        $fc = $this->forecastInput($regionLabel, $met);
        if (isset($fc['forecast'])) {
            // Ein Satz statt Verschachtelung: „Warnungen veraltet (letzter Abruf …)“ → „Amtliche Warnungen veraltet (letzter Abruf …)“
            $fc['forecast']['fallback_reason'] = str_starts_with($gap, 'Warnungen veraltet') ? 'Amtliche Warnungen veraltet'.substr($gap, strlen('Warnungen veraltet')) : "Amtliche Warnungen nicht verfügbar ($gap)";

            return $fc;
        }

        return ['gap' => $gap];
    }

    /** Ersatz bei Ländern ohne amtliche Warnquelle: Vorhersage von MET Norway (nicht amtlich). */
    private function forecastInput(string $label, $met): array
    {
        $o = $met[$label] ?? null;
        if ($o === null) {
            return ['gap' => 'Land nicht bei MeteoAlarm abgedeckt, Wettervorhersage noch nicht abgerufen'];
        }
        if ($o->status === 'gap') {
            return ['gap' => 'Land nicht bei MeteoAlarm abgedeckt; '.($o->gap_reason ?? 'Vorhersage nicht abrufbar')];
        }
        if (! $this->fresh('met_norway', $o->fetched_at)) {
            return ['gap' => 'Wettervorhersage veraltet (letzter Abruf '.$o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i').')'];
        }
        $p = $o->payload;

        return ['forecast' => [
            'frost_days' => (int) $p['frost_days'], 'heat_days' => (int) $p['heat_days'], 'max_wind_ms' => (float) $p['max_wind_ms'],
            'tmin' => $p['tmin'], 'tmax' => $p['tmax'], 'asof' => $o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i'),
        ]];
    }

    private function eventsInput(string $iso, $gdacs): array
    {
        $s = SourceStatus::find('gdacs');
        if ($s === null || $s->last_ok_at === null || ! $this->fresh('gdacs', $s->last_ok_at)) {
            return ['gap' => 'GDACS nicht aktuell abgerufen'];
        }
        $list = $gdacs[$iso] ?? collect();

        return [
            'red' => $list->filter(fn ($o) => $o->value >= 2)->count(),
            'orange' => $list->filter(fn ($o) => $o->value >= 1 && $o->value < 2)->count(),
            'names' => $list->map(fn ($o) => $o->payload['name'] ?? $o->period)->unique()->values()->all(),
            'asof' => $s->last_ok_at->timezone('Europe/Vienna')->format('d.m.Y H:i'),
        ];
    }

    /**
     * Kostenänderung der Herkunftswährung für den Käufer des Marktes: Einheiten der Herkunftswährung je Marktwährung.
     * Marktwährung EUR (AT, DE): wie bisher. Marktwährung CHF: Kreuzkurs aus den EZB-Kursen. Gleiche Währung = kein Kursrisiko.
     */
    private function fxInput(bool $domestic, ?Country $c, $fx, $fx30): array
    {
        $mc = $this->profile['currency'];
        if ($domestic || ($c !== null && $c->currency === $mc)) {
            return ['na' => true];
        }
        $cur = $c?->currency;
        if ($cur === null) {
            return ['gap' => 'keine Währungszuordnung für '.($c?->name_de ?? 'das Herkunftsland')];
        }
        $rate = fn ($set, string $code) => $code === 'EUR' ? 1.0 : (isset($set[$code]) && $set[$code]->value ? (float) $set[$code]->value : null);
        $ro = [$rate($fx, $cur), $rate($fx30, $cur)];
        $rm = [$rate($fx, $mc), $rate($fx30, $mc)];
        if (in_array(null, [...$ro, ...$rm], true)) {
            return ['gap' => 'keine EZB-Kurse für '.(($ro[0] === null || $ro[1] === null) ? $cur : $mc)];
        }
        foreach ([$cur, $mc] as $code) {
            if ($code !== 'EUR' && ! $this->fresh('fx', $fx[$code]->fetched_at)) {
                return ['gap' => 'Wechselkurse veraltet'];
            }
        }
        $now = $ro[0] / $rm[0];
        $past = $ro[1] / $rm[1];

        return ['currency' => $cur, 'change_pct' => ($now - $past) / $past * 100];
    }

    private function hhiInput(?string $hs, $imports, $gaps): array
    {
        if ($hs === null) {
            return ['gap' => 'kein HS-Code hinterlegt'];
        }
        $months = $imports[$hs] ?? null;
        if ($months === null || $months->isEmpty()) {
            return ['gap' => $gaps[$hs]->gap_reason ?? ($this->profile['imports_source'] === null ? 'keine Importstatistik für diesen Markt' : 'keine Importdaten abgerufen')];
        }
        $c = $this->cfg['import'];
        $counts = $months->take(12)->map(fn ($o) => (int) ($o->payload['partner_count'] ?? 0))->sort()->values();
        $median = $counts->isEmpty() ? 0 : $counts[intdiv($counts->count(), 2)];
        $need = max($c['min_partners'], (int) ceil($median * $c['complete_share']));
        $complete = $months->filter(fn ($o) => ($o->payload['partner_count'] ?? 0) >= $need)->values(); // neueste zuerst
        if ($complete->isEmpty()) {
            return ['gap' => "kein vollständig gemeldeter Monat (mindestens $need Partnerländer)"];
        }
        if ($this->monthsAgo($complete->first()->period) > $c['max_age_months']) {
            return ['gap' => "Importdaten veraltet (jüngster vollständiger Monat {$complete->first()->period})"];
        }

        $window = $complete->take($c['window_months']);
        $partners = [];
        foreach ($window as $o) {
            foreach ($o->payload['partners'] as $country => $v) {
                $partners[$country] = ($partners[$country] ?? 0) + $v;
            }
        }
        $total = array_sum($partners);
        if ($total <= 0) {
            return ['gap' => 'Importwert im Zeitraum ist 0'];
        }
        $shares = array_map(fn ($v) => $v / $total, $partners);
        arsort($shares);
        $periods = $window->pluck('period')->sort()->values();

        return [
            'value' => array_sum(array_map(fn ($s) => $s * $s, $shares)),
            'period' => $periods->first() === $periods->last() ? $periods->first() : $periods->first().' bis '.$periods->last(),
            'partners' => count($shares), 'top' => array_slice($shares, 0, 3, true),
        ];
    }

    private function rasffInput(?string $iso, $rasff): array
    {
        if ($iso === null) {
            return ['gap' => 'kein Herkunftsland'];
        }
        $o = $rasff[$iso] ?? null;
        if ($o === null) {
            return ['gap' => 'noch nicht abgerufen'];
        }
        if (! $this->fresh('rasff', $o->fetched_at)) {
            return ['gap' => 'RASFF-Daten veraltet (letzter Abruf '.$o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y').')'];
        }

        return ['count' => (int) $o->value, 'asof' => $o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i')];
    }

    private function eppoInput(?string $family, $eppo): array
    {
        if ($family === null || ! isset($eppo[$family])) {
            return ['gap' => in_array($family, array_keys(json_decode((string) @file_get_contents(database_path('data/freshradar/eppo_hostcodes.json')), true) ?: []), true)
                ? 'EPPO noch nicht abgerufen' : 'Pflanzenfamilie nicht in der EPPO-Leitpflanzenliste'];
        }
        $o = $eppo[$family]->first();
        if ($o->status === 'gap') {
            return ['gap' => $o->gap_reason ?? 'Abruf fehlgeschlagen'];
        }
        if (! $this->fresh('eppo', $o->fetched_at)) {
            return ['gap' => 'EPPO-Daten veraltet (letzter Abruf '.$o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y').')'];
        }

        return [
            'count' => (int) $o->value, 'names' => $o->payload['new'] ?? [], 'emergency' => $o->payload['emergency'] ?? [],
            'asof' => $o->fetched_at->timezone('Europe/Vienna')->format('d.m.Y'),
        ];
    }

    private function hicpInput(string $category): array
    {
        $o = Observation::where('source_key', 'hicp')->where('market', $this->market)->where('subject_key', $category)->where('status', 'ok')->orderByDesc('period')->first();
        if ($o === null) {
            return ['gap' => 'kein Preisindex abgerufen'];
        }
        if ($this->monthsAgo($o->period) > $this->cfg['prices']['hicp_max_age_months']) {
            return ['gap' => "Preisindex veraltet (letzte Periode {$o->period})"];
        }

        return ['value' => $o->value, 'period' => $o->period];
    }

    /** Dieselpreis AT: Veränderung der neuesten Woche gegenüber der Woche N davor; Lücke bei fehlenden oder zu alten Daten. */
    private function dieselInput(): array
    {
        if ($this->profile['diesel_column'] === null) {
            return ['gap' => $this->profile['unavailable']['diesel'] ?? 'kein Dieselpreis für diesen Markt'];
        }
        $weeks = (int) $this->cfg['prices']['diesel_weeks'];
        $rows = Observation::where('source_key', 'oil_bulletin')->where('market', $this->market)->where('metric', 'diesel_eur_per_1000l')->where('status', 'ok')
            ->orderByDesc('period')->limit($weeks + 1)->get();
        if ($rows->count() < $weeks + 1) {
            return ['gap' => 'kein Dieselpreis abgerufen'];
        }
        $latest = $rows->first();
        $old = $rows->last();
        if (Carbon::parse($latest->period)->lt($this->now->copy()->subDays((int) $this->cfg['prices']['diesel_max_age_days']))) {
            return ['gap' => "Dieselpreis veraltet (letzte Woche {$latest->period})"];
        }
        if (! $old->value) {
            return ['gap' => 'Dieselpreis nicht vergleichbar'];
        }

        return ['change_pct' => ($latest->value - $old->value) / $old->value * 100, 'weeks' => $weeks, 'period' => $latest->period, 'value' => (float) $latest->value];
    }

    private function powerInput(?Observation $now, ?Observation $past): array
    {
        $source = $this->profile['power']['source'];
        if ($now === null || $past === null || ! $past->value) {
            return ['gap' => 'keine Strompreise abgerufen'];
        }
        if (! $this->fresh($source, $now->fetched_at)) {
            return ['gap' => 'Strompreise veraltet'];
        }

        return ['change_pct' => ($now->value - $past->value) / $past->value * 100];
    }

    // ------------------------------------------------------------ Hilfen

    /** AT-Saisonstatus nach Methodik: erstes Drittel der Saisonliste = Ernte, danach Lager/Saison. */
    public function seasonStatus(array $months, bool $storable): string
    {
        if ($months === []) {
            return 'import';
        }
        $m = (int) $this->now->format('n');
        $i = array_search($m, $months, true);
        if ($i === false) {
            return 'zwischensaison';
        }

        return ($i / count($months)) < 0.35 ? 'ernte' : ($storable ? 'lager' : 'saison');
    }

    /** @return array{0:?float,1:?string} Erntemenge in 1.000 t des jüngsten Jahres, sonst null (unbekannt) */
    private function harvest(?string $code, $crops): array
    {
        if ($code === null || ! isset($crops[$code])) {
            return [null, null];
        }
        $o = $crops[$code]->where('status', 'ok')->sortByDesc('period')->first();

        return $o ? [(float) $o->value, $o->period] : [null, null];
    }

    /** Geschäftsgewicht 1–5 aus dem Perzentil von Importwert (12 Monate) und AT-Ernte, wie in Methodik v2. */
    private function marketWeights($products, $imports, $crops): array
    {
        $minMonths = $this->cfg['impact']['min_months_for_market'];
        $imp = [];
        $har = [];
        foreach ($products as $p) {
            $m = $p->hs_code ? ($imports[$p->hs_code] ?? collect()) : collect();
            if ($m->count() >= $minMonths) {
                $imp[$p->key] = $m->take(12)->sum('value');
            }
            [$h] = $this->harvest($p->culture_code, $crops);
            if ($h !== null && $h > 0) {
                $har[$p->key] = $h;
            }
        }
        $rank = function (array $set, string $key): ?float {
            if (! isset($set[$key]) || count($set) < 2) {
                return null;
            }
            $v = $set[$key];

            return count(array_filter($set, fn ($x) => $x < $v)) / (count($set) - 1);
        };

        $out = [];
        foreach ($products as $p) {
            $parts = array_filter([$rank($imp, $p->key), $rank($har, $p->key)], fn ($x) => $x !== null);
            if ($parts === []) {
                $out[$p->key] = ['weight' => null, 'note' => 'Weder Importwert noch '.$this->market.'-Erntemenge verfügbar – Marktgröße neutral gewertet'];

                continue;
            }
            $pct = array_sum($parts) / count($parts);
            $w = $pct >= 0.8 ? 5 : ($pct >= 0.6 ? 4 : ($pct >= 0.4 ? 3 : ($pct >= 0.2 ? 2 : 1)));
            $out[$p->key] = ['weight' => $w, 'note' => 'Automatisch hergeleitet aus '.(isset($imp[$p->key]) ? 'Importwert' : '').(isset($imp[$p->key], $har[$p->key]) ? ' und ' : '').(isset($har[$p->key]) ? $this->market.'-Erntemenge' : '').' (Startwert, keine Umsatzmessung)'];
        }

        return $out;
    }

    private function bySubject(string $source, string $metric)
    {
        return Observation::where('source_key', $source)->where('metric', $metric)->orderBy('period')->get()->keyBy('subject_key');
    }

    private function latest(string $source, string $metric, string $subject, bool $byMarket = false): ?Observation
    {
        return Observation::where('source_key', $source)->when($byMarket, fn ($q) => $q->where('market', $this->market))->where('metric', $metric)->where('subject_key', $subject)->where('status', 'ok')->orderByDesc('period')->first();
    }

    private function fresh(string $source, CarbonInterface $at): bool
    {
        return $at->gte($this->now->copy()->subMinutes(\App\Modules\FreshRadar\Models\SourceStatus::maxAgeMinutes($source)));
    }

    private function monthsAgo(string $period): int
    {
        [$y, $m] = array_map('intval', explode('-', $period));

        return ($this->now->year - $y) * 12 + ($this->now->month - $m);
    }
}
