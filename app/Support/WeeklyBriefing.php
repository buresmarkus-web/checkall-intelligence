<?php

namespace App\Support;

use App\Models\User;
use App\Modules\CommodityRadar\Models\CommodityScore;
use App\Modules\CommodityRadar\Services\CommodityAssessment;
use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Modules\EnergyRadar\Services\EnergyAssessment;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\Labels;

/**
 * Wochenbriefing: kurz und kompakt, aber mit allem Wesentlichen aus jedem Radar, das das Konto sehen darf.
 * Je Radar: Überblick (Anzahl je Stufe), das Wichtigste (höchstens 3), Veränderungen seit etwa einer Woche, Einkaufschancen, Datenlücken.
 * Nur gemessene Werte und die Bewertung der Plattform – keine Prognose, keine Ersatzwerte.
 */
class WeeklyBriefing
{
    private const URG = ['now' => 0, 'high' => 1, 'watch' => 2, 'normal' => 3, 'data' => 4];

    private const LEVEL = ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'stable' => 3, 'unclear' => 4];

    /** @return array{user:string,market:string,marketName:string,week:int,year:int,sections:list<array<string,mixed>>,sample:bool} */
    public function forUser(User $u, ?array $radars = null, ?string $market = null): array
    {
        $radars = $radars === null ? null : array_values(array_filter($radars, fn ($r) => $u->canSeeRadar($r)));
        $market = $market && in_array($market, $u->marketKeys(), true) ? $market : ($u->marketKeys()[0] ?? config('markets.default', 'AT'));
        Market::set($market);
        $sections = [];
        foreach ($radars ?? $u->briefingRadars() as $radar) {   // nur die Bereiche, die der Kunde gewählt hat (und sehen darf)
            $sections[] = $this->section($radar, $market, $u);
        }

        return ['user' => $u->name, 'weather' => $this->weather($market), 'market' => $market, 'marketName' => config("markets.markets.$market.name", $market), 'week' => (int) now()->isoWeek, 'year' => (int) now()->isoWeekYear,
            'ai' => $this->aiHighlights($u, array_column($sections, 'radar'), $market), 'sections' => $sections, 'sample' => false, 'multi' => count($u->briefingMarkets()) > 1];
    }

    /**
     * Das Wichtigste aus der KI-Einschätzung: nur Aussagen mit hoher Priorität aus „Achtung“, die den Belegcheck im Code bestanden haben
     * (gespeichert sind nur geprüfte Aussagen), aus Läufen der letzten 3 Tage, höchstens 4. Die KI ändert nie Lage oder Score.
     *
     * @param  list<string>  $radars
     * @return list<array{radar:string,title:string,text:string,asof:\Illuminate\Support\Carbon}>
     */
    private function aiHighlights(User $u, array $radars, string $market): array
    {
        $out = [];
        foreach (\App\Modules\FreshRadar\Ai\AiGroups::all() as $key => $g) {
            $radar = $g['radar'] ?? 'fresh';
            if (! in_array($radar, $radars, true) || (isset($g['market']) && $g['market'] !== $market) || ! \App\Modules\FreshRadar\Models\AiSwitch::enabled($radar)
                || ! in_array('achtung', \App\Modules\FreshRadar\Ai\AiGroups::functions($key), true)) {
                continue;
            }
            $run = \App\Modules\FreshRadar\Models\AiRun::where('group', $key)->where('function', 'achtung')->where('status', 'ok')->where('started_at', '>=', now()->subDays(3))->latest('started_at')->first();
            foreach ($run?->items ?? [] as $it) {
                if (($it['priority'] ?? '') === 'hoch' && ! empty($it['title']) && ! empty($it['text'])) {
                    $out[] = ['radar' => $radar, 'title' => (string) $it['title'], 'text' => (string) $it['text'], 'asof' => $run->started_at];
                }
            }
        }

        return array_slice($out, 0, 4);
    }

    /**
     * Gesamtlage für die Startseite: je freigeschaltetem Radar der Abschnitt des Briefings (ohne Wetterkarte), 10 Minuten zwischengespeichert.
     *
     * @return list<array<string,mixed>>
     */
    public function overview(User $u): array
    {
        $radars = Radars::of($u);
        $market = $u->marketKeys()[0] ?? config('markets.default', 'AT');

        return \Illuminate\Support\Facades\Cache::remember('overview:'.$u->id.':'.$market.':'.implode(',', $radars), 600, function () use ($u, $radars, $market) {
            Market::set($market);

            // nur einfache Werte zwischenspeichern (Objekte wie Carbon lässt der Cache nicht zurückholen)
            return array_map(function ($r) use ($market, $u) {
                $s = $this->section($r, $market, $u);
                $s['asof'] = $s['asof']?->toIso8601String();

                return $s;
            }, $radars);
        });
    }

    /**
     * Wetter der Woche: Zusammenfassung für den Markt (Open-Meteo, nächste 7 Tage; Datenlücke, wenn nicht vorhanden) und die markierten Meldungen der Karte (höchstens 5).
     *
     * @return array{summary:?string,gap:?string,pins:list<array<string,mixed>>,asof:?\Illuminate\Support\Carbon}
     */
    public function weather(string $market): array
    {
        $places = collect(config('wetter_europa.places'))->filter(fn ($p) => $p[1] === $market)->keys();
        $obs = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'open_meteo_europe')->where('metric', 'forecast14d')->where('status', 'ok')->whereIn('subject_key', $places->all())->get();
        $summary = null;
        $gap = null;
        $asof = null;
        if ($obs->isEmpty()) {
            $gap = 'Datenlücke: Wetterdaten für '.config("markets.markets.$market.name", $market).' liegen gerade nicht vor.';
        } else {
            $tmax = $obs->map(fn ($o) => max(array_slice($o->payload['tmax'], 0, 7)))->max();
            $tmin = $obs->map(fn ($o) => min(array_slice($o->payload['tmin'], 0, 7)))->min();
            $rain = round($obs->avg(fn ($o) => array_sum(array_slice($o->payload['precip'], 0, 7))), 0);
            $summary = 'Nächste 7 Tage in '.config("markets.markets.$market.name", $market).': '.number_format($tmin, 0, ',', '.').' bis '.number_format($tmax, 0, ',', '.').' °C, Niederschlag etwa '.number_format($rain, 0, ',', '.').' mm (Vorhersage).';
            $asof = $obs->max('fetched_at');
        }
        $pins = array_slice(app(\App\Modules\FreshRadar\Services\EuropeWeatherMap::class)->pins(\App\Modules\FreshRadar\Services\MapProjection::load('europe')), 0, 5);

        return ['summary' => $summary, 'gap' => $gap, 'pins' => $pins, 'asof' => $asof];
    }

    private function section(string $radar, string $market, User $u): array
    {
        $items = match ($radar) {
            'fresh' => $this->fresh($market),
            'energy' => $this->energy($market),
            'logistics' => $this->logistics($market, $u),
            'supplier' => $this->supplier($u),
            default => $this->commodity($market, $u),
        };
        $rows = $items['rows'];
        usort($rows, fn ($a, $b) => [self::URG[$a['urgency']] ?? 9, self::LEVEL[$a['level']] ?? 9] <=> [self::URG[$b['urgency']] ?? 9, self::LEVEL[$b['level']] ?? 9]);
        $counts = collect($rows)->countBy('level')->all();
        $top = array_values(array_filter($rows, fn ($r) => in_array($r['urgency'], ['now', 'high'], true) || in_array($r['level'], ['critical', 'elevated'], true)));

        return ['radar' => $radar, 'label' => Radars::label($radar), 'asof' => $items['asof'], 'counts' => $counts, 'total' => count($rows),
            'top' => array_slice($top, 0, 3), 'more' => max(0, count($top) - 3), 'changes' => array_slice($items['changes'], 0, 3), 'chances' => array_slice($items['chances'] ?? [], 0, 2),
            'docs' => $items['docs'] ?? [], 'gaps' => $counts['unclear'] ?? 0, 'home' => ['fresh' => 'app.today', 'energy' => 'energy.today', 'commodity' => 'commodity.today', 'logistics' => 'logistics.today', 'supplier' => 'supplier.today'][$radar]];
    }

    private function fresh(string $market): array
    {
        $latest = Score::withoutGlobalScopes()->where('market', $market)->max('calculated_at');
        if (! $latest) {
            return ['rows' => [], 'changes' => [], 'asof' => null];
        }
        $names = Product::displayNames()->all();
        $keys = Product::pluck('key', 'id')->all();
        $now = Score::withoutGlobalScopes()->where('market', $market)->where('calculated_at', $latest)->get();
        $ref = Score::withoutGlobalScopes()->where('market', $market)->where('calculated_at', '<=', \Illuminate\Support\Carbon::parse($latest)->subDays(6))->max('calculated_at');
        $before = $ref ? Score::withoutGlobalScopes()->where('market', $market)->where('calculated_at', $ref)->pluck('level', 'product_id') : collect();
        $rows = [];
        $changes = [];
        foreach ($now as $s) {
            $name = $names[$keys[$s->product_id] ?? ''] ?? ($keys[$s->product_id] ?? '–');
            $rows[] = ['name' => $name, 'level' => $s->level, 'urgency' => $s->urgency, 'text' => (string) ($s->result['headline'] ?? '')];
            $b = $before[$s->product_id] ?? null;
            if ($b !== null && $b !== $s->level && $b !== 'unclear' && $s->level !== 'unclear') {
                $changes[] = ['name' => $name, 'from' => $b, 'to' => $s->level];
            }
        }

        return ['rows' => $rows, 'changes' => $this->sortChanges($changes), 'asof' => \Illuminate\Support\Carbon::parse($latest)];
    }

    private function energy(string $market): array
    {
        $a = app(EnergyAssessment::class)->forMarket($market);
        $latest = EnergyScore::where('market', $market)->max('calculated_at');
        $ref = $latest ? EnergyScore::where('market', $market)->where('calculated_at', '<=', \Illuminate\Support\Carbon::parse($latest)->subDays(6))->max('calculated_at') : null;
        $before = $ref ? EnergyScore::where('market', $market)->where('calculated_at', $ref)->pluck('level', 'carrier') : collect();
        $rows = [];
        $changes = [];
        foreach ($a['carriers'] as $key => $c) {
            $rows[] = ['name' => $c['name'], 'level' => $c['level'], 'urgency' => $c['urgency'], 'text' => $c['headline']];
            $b = $before[$key] ?? null;
            if ($b !== null && $b !== $c['level'] && $b !== 'unclear' && $c['level'] !== 'unclear') {
                $changes[] = ['name' => $c['name'], 'from' => $b, 'to' => $c['level']];
            }
        }

        return ['rows' => $rows, 'changes' => $this->sortChanges($changes), 'chances' => array_map(fn ($o) => $o['carrier'].': '.$o['text'], $a['opportunities']),
            'asof' => $latest ? \Illuminate\Support\Carbon::parse($latest) : null];
    }

    private function supplier(User $u): array
    {
        $rows = [];
        foreach (app(\App\Modules\SupplierRadar\Services\SupplierAssessment::class)->forUser($u->id) as $r) {
            $rows[] = ['name' => $r['name'].' ('.$r['country_name'].($r['what'] ? ', '.$r['what'] : '').')', 'level' => $r['level'], 'urgency' => $r['urgency'], 'text' => $r['reasons'][0] ?? ($r['gaps'] ? 'Datenlücke: '.explode(' – ', $r['gaps'][0])[0] : ''), 'mine' => true];
        }
        $asof = app(\App\Modules\SupplierRadar\Services\SupplierBoard::class)->fetchedAt();

        return ['rows' => $rows, 'changes' => [], 'asof' => $asof, 'docs' => array_map([\App\Modules\SupplierRadar\Services\SupplierDocs::class, 'sentence'], \App\Modules\SupplierRadar\Services\SupplierDocs::expiringFor($u->id))];
    }

    private function logistics(string $market, User $u): array
    {
        $a = app(\App\Modules\LogisticsRadar\Services\LogisticsAssessment::class)->forMarket($market);
        $latest = \App\Modules\LogisticsRadar\Models\LogisticsScore::where('market', $market)->max('calculated_at');
        $rows = [];
        $changes = [];
        foreach ($a['modes'] as $key => $m) {
            $rows[] = ['name' => $m['name'], 'level' => $m['level'], 'urgency' => $m['urgency'], 'text' => $m['headline']];
            $b = \App\Modules\LogisticsRadar\Models\LogisticsScore::where('market', $market)->where('mode', $key)->where('calculated_at', '<=', now()->subDays(6))->orderByDesc('calculated_at')->value('level');
            if ($b !== null && $b !== $m['level'] && $b !== 'unclear' && $m['level'] !== 'unclear') {
                $changes[] = ['name' => $m['name'], 'from' => $b, 'to' => $m['level']];
            }
        }
        foreach (app(\App\Modules\LogisticsRadar\Services\LogisticsRouteAssessor::class)->forUser($u->id, $market, $a) as $r) {
            $rows[] = ['name' => 'Strecke: '.$r['name'], 'level' => $r['level'], 'urgency' => $r['urgency'], 'text' => $r['reasons'][0] ?? ($r['gaps'] ? 'Datenlücke bei: '.implode(', ', $r['gaps']) : ''), 'mine' => true];
        }

        return ['rows' => $rows, 'changes' => $this->sortChanges($changes),
            'asof' => $latest ? \Illuminate\Support\Carbon::parse($latest) : null];
    }

    private function commodity(string $market, User $u): array
    {
        $assess = app(CommodityAssessment::class);
        $a = $assess->forMarket($market);
        $mine = collect($assess->mine($u->id, $a['items'], (new \App\Modules\CommodityRadar\Services\CommodityBoard)->items('EUR'))['rows'])->keyBy('key');
        $latest = CommodityScore::where('market', $market)->max('calculated_at');
        $rows = [];
        $changes = [];
        foreach ($a['items'] as $key => $i) {
            $rows[] = ['name' => $i['name'], 'level' => $i['level'], 'urgency' => $mine->has($key) ? $mine[$key]['urgency'] : $i['urgency'], 'text' => $i['headline'], 'mine' => $mine->has($key)];
            $b = CommodityScore::where('market', $market)->where('commodity', $key)->where('calculated_at', '<=', now()->subDays(6))->orderByDesc('calculated_at')->value('level');
            if ($b !== null && $b !== $i['level'] && $b !== 'unclear' && $i['level'] !== 'unclear') {
                $changes[] = ['name' => $i['name'], 'from' => $b, 'to' => $i['level']];
            }
        }

        return ['rows' => $rows, 'changes' => $this->sortChanges($changes), 'chances' => array_map(fn ($o) => $o['name'].': '.$o['text'], $a['opportunities']),
            'asof' => $latest ? \Illuminate\Support\Carbon::parse($latest) : null];
    }

    /** Verschlechterungen zuerst. */
    private function sortChanges(array $c): array
    {
        usort($c, fn ($x, $y) => (self::LEVEL[$x['to']] ?? 9) <=> (self::LEVEL[$y['to']] ?? 9));

        return $c;
    }

    /** Beispieldarstellung mit erfundenen Beispielwerten (klar gekennzeichnet) – nur zur Freigabe der Gestaltung, nie für den Versand. */
    public static function sample(): array
    {
        $now = now();

        return ['user' => 'Beispiel Kunde', 'weather' => ['summary' => 'Nächste 7 Tage in Österreich: 2 bis 11 °C, Niederschlag etwa 14 mm (Vorhersage) – Beispielwerte.', 'gap' => null, 'asof' => $now,
            'pins' => [['n' => 1, 'level' => 'orange', 'kind' => 'Wetterwarnung', 'text' => 'Beispiel: Amtliche Starkregen-Warnung in Frankreich', 'source' => 'MeteoAlarm', 'asof' => $now, 'url' => null]]], 'market' => 'AT', 'marketName' => 'Österreich', 'week' => (int) $now->isoWeek, 'year' => (int) $now->isoWeekYear, 'ai' => [['radar' => 'fresh', 'title' => 'Beispiel: Frost im Hauptanbaugebiet', 'text' => 'Beispieltext: Eine kurze, belegte Aussage mit Prüfhinweis.', 'asof' => $now]], 'sample' => true, 'sections' => [
            ['radar' => 'fresh', 'label' => 'Obst & Gemüse', 'asof' => $now, 'total' => 24, 'counts' => ['stable' => 18, 'watch' => 4, 'elevated' => 2], 'more' => 0, 'gaps' => 0, 'home' => 'app.today', 'chances' => [],
                'top' => [['name' => 'Beispiel-Sorte A', 'level' => 'elevated', 'urgency' => 'high', 'text' => 'Beispieltext: Wetterwarnung im Hauptanbaugebiet'], ['name' => 'Beispiel-Sorte B', 'level' => 'elevated', 'urgency' => 'high', 'text' => 'Beispieltext: Preisanstieg und Importabhängigkeit']],
                'changes' => [['name' => 'Beispiel-Sorte B', 'from' => 'watch', 'to' => 'elevated']]],
            ['radar' => 'energy', 'label' => 'Energie', 'asof' => $now, 'total' => 3, 'counts' => ['stable' => 2, 'watch' => 1], 'top' => [], 'more' => 0, 'gaps' => 0, 'home' => 'energy.today',
                'chances' => ['Beispiel: Strom – Preis deutlich unter dem 7-Tage-Schnitt'], 'changes' => []],
            ['radar' => 'commodity', 'label' => 'Rohstoffe', 'asof' => $now, 'total' => 42, 'counts' => ['stable' => 35, 'watch' => 5, 'elevated' => 1, 'unclear' => 1], 'more' => 0, 'gaps' => 1, 'home' => 'commodity.today',
                'chances' => ['Beispiel: Rohstoff X – Preis fällt seit drei Monaten'],
                'top' => [['name' => 'Beispiel-Rohstoff Y', 'level' => 'elevated', 'urgency' => 'high', 'text' => 'Beispieltext: Preis +8 % zum Vormonat; Seeweg auffällig', 'mine' => true]],
                'changes' => [['name' => 'Beispiel-Rohstoff Y', 'from' => 'stable', 'to' => 'elevated']]],
        ]];
    }
}
