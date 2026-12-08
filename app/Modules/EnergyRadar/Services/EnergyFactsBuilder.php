<?php

namespace App\Modules\EnergyRadar\Services;

use App\Modules\EnergyRadar\Models\EnergyScore;
use App\Modules\FreshRadar\Ai\AiGroups;
use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Services\ReferenceData;

/**
 * Belegbare Fakten für die Energie-KI eines Marktes. Gleiche Regeln wie im FreshRadar: die KI darf nur über diese Fakten sprechen
 * und muss je Aussage Fakt-Nummer und wörtliches Zitat nennen. Keine Quellennamen in den Fakten (Kunden sehen sie nicht).
 */
class EnergyFactsBuilder
{
    public function __construct(private EnergyBoard $board, private EnergyAssessment $assessment, private ReferenceData $reference) {}

    /** @return array{group:string,products:array<string,string>,facts:array<string,array{product:?string,text:string}>,asof:?string} */
    public function forGroup(string $group): array
    {
        $cfg = AiGroups::get($group) ?? throw new \InvalidArgumentException("Unbekannte Gruppe: $group");
        $market = $cfg['market'] ?? 'AT';
        $marketName = config("markets.markets.$market.name");
        $lage = $this->assessment->forMarket($market);
        $power = $this->board->power($market);
        $mix = $this->board->mix($market);
        $outlook = $this->board->outlook($market);
        $brent = $this->board->commodity('brent');
        $gas = $this->board->commodity('gas_eu');
        $coal = $this->board->commodity('coal');
        $uranium = $this->board->commodity('uranium');
        $diesel = $this->board->diesel($market);

        $facts = [];
        $n = 0;
        $add = function (?string $product, string $text) use (&$facts, &$n) {
            $facts['F'.(++$n)] = ['product' => $product, 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 420)];
        };
        $f = fn ($v, $d = 1) => number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
        $chg = fn ($p) => $p === null ? 'ohne Vergleichswert' : ($p > 0 ? '+' : '').$f($p).' %';

        $add(null, 'Heutiges Datum: '.now('Europe/Vienna')->format('d.m.Y').'. Markt: '.$marketName);
        foreach ($lage['carriers'] as $key => $r) {
            $add($key, sprintf('%s (%s): Lage %s, Handlung: %s, Wichtigkeit %s. %s', $r['name'], $marketName, Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']], Labels::IMPACT[$r['impact']] ?? '?', $r['headline']));
            foreach ($r['dimensions'] as $d) {
                $add($key, $d['score'] === null
                    ? sprintf('%s – %s: %s', $r['name'], $d['label'], $d['text'])
                    : sprintf('%s – %s: %d von %d Punkten. %s', $r['name'], $d['label'], $d['score'], $d['max'], $d['text']));
            }
        }
        foreach ($lage['opportunities'] as $o) {
            $add(null, 'Einkaufschance (außerhalb der Lage): '.$o['carrier'].': '.$o['text']);
        }
        if ($power) {
            $add('strom', sprintf('Strompreis Day-Ahead %s, Tagesschnitt heute %s €/MWh (%s zu gestern, %s zum 7-Tage-Schnitt); niedrigster Stundenwert %s, höchster %s €/MWh', $marketName, $f($power['value'], 0), $chg($power['day']), $chg($power['week']),
                $power['min'] !== null ? $f($power['min'], 0) : 'unbekannt', $power['max'] !== null ? $f($power['max'], 0) : 'unbekannt'));
        } else {
            $add('strom', "Strompreis Day-Ahead $marketName: Datenlücke (kein aktueller Wert)");
        }
        if ($mix) {
            $parts = collect($mix['rows'])->take(5)->map(fn ($r) => $r['label'].' '.$f($r['share'], 0).' %')->implode(', ');
            $add('strom', sprintf('Erzeugungsmix %s aktuell: %s%s%s', $marketName, $parts,
                $mix['renewable'] !== null ? '; Erneuerbaren-Anteil am Verbrauch '.$f($mix['renewable'], 0).' %' : '',
                $mix['net_import_mw'] !== null ? '; Austausch mit dem Ausland '.($mix['net_import_mw'] >= 0 ? 'Import ' : 'Export ').$f(abs($mix['net_import_mw']) / 1000, 1).' GW' : ''));
        }
        if ($outlook) {
            $add('strom', sprintf('Ausblick Wind und Sonne %s: in den nächsten %d Stunden decken sie %s %% des Verbrauchs (letzte 7 Tage zur gleichen Tageszeit: %s); schwächstes 6-Stunden-Fenster %s %%',
                $marketName, $outlook['hours'], $f($outlook['coverage_pct'], 0), $outlook['ref_pct'] !== null ? $f($outlook['ref_pct'], 0).' %' : 'Datenlücke', $outlook['lowest_pct'] !== null ? $f($outlook['lowest_pct'], 0) : 'unbekannt'));
        } else {
            $add('strom', "Ausblick Wind und Sonne $marketName: Datenlücke (keine vollständige Prognose)");
        }
        foreach ([['oel', 'Rohöl Brent', $brent, '$/Fass'], ['gas', 'Erdgas (EU)', $gas, '$/MMBtu'], ['gas', 'Kohle (Welt)', $coal, '$/t'], ['strom', 'Uran (Welt)', $uranium, '$/lb']] as [$key, $label, $c, $unit]) {
            $add($key, $c
                ? sprintf('%s: %s %s (%s, %s; %s zum Vorjahr; Stand %s)', $label, $f($c['value']), $unit, $chg($c['prev']), $c['prev_label'], $chg($c['year']), $c['period']->format('d.m.Y'))
                : "$label: Datenlücke");
        }
        $add('oel', $diesel
            ? sprintf('Diesel %s: %s €/1.000 l (%s zur Vorwoche; Stand %s)', $marketName, $f($diesel['value'], 0), $chg($diesel['prev']), $diesel['period']->format('d.m.Y'))
            : "Diesel $marketName: Datenlücke");
        $add('gas', 'Gasspeicher-Füllstand: Datenlücke (noch nicht angebunden)');
        $add(null, 'CO₂-Preis (EU-Zertifikat) und Terminpreise Strom: Datenlücke (keine freie Quelle)');
        foreach ($this->reference->climate()['chokepoints'] as $c) {
            if ($c['flag']) {
                $add('oel', sprintf('Seeweg %s: %s Durchfahrten/Tag, %s %% zum Vorjahr, %s %% zu den 28 Tagen davor', $c['label'], $f($c['avg7']), $c['dev_year'] ?? 'Datenlücke', $c['dev28'] ?? 'Datenlücke'));
            }
        }

        $asof = EnergyScore::where('market', $market)->max('calculated_at');
        $has = $power || $brent || $mix;

        return [
            'group' => $cfg['name'], 'products' => collect(config('energyradar_methodik.carriers'))->map(fn ($c) => $c['name'])->all(),
            'facts' => $facts, 'asof' => $has ? ($asof ? \Illuminate\Support\Carbon::parse($asof)->toDateTimeString() : now()->toDateTimeString()) : null,
        ];
    }
}
