<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\CommodityRadar\Models\CommodityScore;
use App\Modules\FreshRadar\Ai\AiGroups;
use App\Modules\FreshRadar\Risk\Labels;

/**
 * Belegbare Fakten für die Rohstoff-KI. Weltmarktpreise gelten für alle Märkte, deshalb EINE Faktenbasis in US-Dollar (Lage aus Sicht Österreichs/Euro).
 * Die KI darf nur über diese Fakten sprechen und muss je Aussage Fakt-Nummer und wörtliches Zitat nennen. Keine Quellennamen.
 */
class CommodityFactsBuilder
{
    public function __construct(private CommodityBoard $board, private CommodityAssessment $assessment) {}

    /** @return array{group:string,products:array<string,string>,facts:array<string,array{product:?string,text:string}>,asof:?string} */
    public function forGroup(string $group): array
    {
        $cfg = AiGroups::get($group) ?? throw new \InvalidArgumentException("Unbekannte Gruppe: $group");
        $lage = $this->assessment->forMarket('AT');
        $items = $this->board->items('USD');
        $groups = config('commodities.groups');

        $facts = [];
        $n = 0;
        $add = function (?string $product, string $text) use (&$facts, &$n) {
            $facts['F'.(++$n)] = ['product' => $product, 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 420)];
        };
        $f = fn ($v, $d = 1) => number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
        $chg = fn ($p) => $p === null ? 'ohne Vergleichswert' : ($p > 0 ? '+' : '').$f($p).' %';

        $add(null, 'Heutiges Datum: '.now('Europe/Vienna')->format('d.m.Y').'. Alle Preise sind Monatsdurchschnitte in US-Dollar mit etwa einem Monat Verzug, kein Tageshandel');
        foreach ($lage['groups'] as $gk => $g) {
            $add(null, sprintf('Gruppe %s: Lage %s (%d von %d Rohstoffen bewertet)%s', $groups[$gk], Labels::LEVEL[$g['level']], $g['rated'], $g['total'],
                $g['noteworthy'] ? '; auffällig: '.implode(', ', array_slice($g['noteworthy'], 0, 4)) : ''));
        }
        foreach ($this->board->indices() as $k => $x) {
            $add(null, $x['value'] !== null
                ? sprintf('Index %s (2010 = 100): %s (%s zum Vormonat, %s zum Vorjahr)', $x['label'], $f($x['value'], 0), $chg($x['m1']), $chg($x['y1']))
                : "Index {$x['label']}: Datenlücke");
        }
        foreach ($items as $key => $i) {
            if ($i['gap']) {
                $add($key, sprintf('%s: Datenlücke (%s)', $i['name'], $i['reason']));

                continue;
            }
            $l = $lage['items'][$key];
            $unit = ['t' => 'je Tonne', 'kg' => 'je Kilogramm', 'oz' => 'je Feinunze', 'm3' => 'je Kubikmeter', 'dmtu' => 'je dmtu', 'platte' => 'US-Cent je Platte'][$i['per']];
            $add($key, sprintf('%s: %s US-Dollar %s (Monat %s, 3 Monate %s, Vorjahr %s). Lage %s', $i['name'], $f($i['value'], $i['value'] >= 100 ? 0 : 2), $unit, $chg($i['m1']), $chg($i['m3']), $chg($i['y1']), Labels::LEVEL[$l['level']]));
            if ($l['level'] !== 'stable' && $l['level'] !== 'unclear') {   // Begründung nur, wo etwas auffällt – spart Eingabe-Token
                foreach ($l['dimensions'] as $d) {
                    if ($d['score'] !== null && $d['score'] > 0) {
                        $add($key, sprintf('%s – %s: %d von %d Punkten. %s', $i['name'], $d['label'], $d['score'], $d['max'], $d['text']));
                    }
                }
            }
        }
        foreach ($lage['items'] as $key => $l) {
            $v = $l['vulnerability'];
            if ($v['level'] === 'high' || $v['level'] === 'mid') {   // nur wo es auffällt (spart Eingabe-Token)
                $add($key, $l['name'].' – '.preg_replace('/^Abhängigkeit /', 'Anfälligkeit Herkunft (Österreich, Lieferland laut Zoll, kein Wert der Lage): ', $v['text']));
            }
        }
        foreach ($lage['opportunities'] as $o) {
            $add($o['key'], 'Einkaufschance (außerhalb der Lage): '.$o['name'].': '.$o['text']);
        }
        $fx = $this->board->fxPerEur()['USD'] ?? [];
        if ($fx) {
            ksort($fx);
            $now = array_key_last($fx);
            $then = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $now.'-01')->subMonths(3)->format('Y-m');
            $add(null, sprintf('Wechselkurs: 1 Euro = %s US-Dollar (Monatsmittel %s)%s', number_format($fx[$now], 3, ',', '.'), $now, isset($fx[$then]) ? '; vor 3 Monaten '.number_format($fx[$then], 3, ',', '.') : ''));
        } else {
            $add(null, 'Wechselkurs Euro/US-Dollar: Datenlücke');
        }
        $add(null, 'Ereignisse und Wetter, Stahl-, Zellstoff- und Schrottpreise, Tages- und Terminpreise sowie die Herkunft für die Schweiz: Datenlücke (nicht angebunden)');

        $has = collect($items)->contains(fn ($i) => ! $i['gap']);
        $asof = CommodityScore::where('market', 'AT')->max('calculated_at');

        return [
            'group' => $cfg['name'], 'products' => collect(config('commodities.items'))->map(fn ($i) => $i['name'])->all(),
            'facts' => $facts, 'asof' => $has ? ($asof ? \Illuminate\Support\Carbon::parse($asof)->toDateTimeString() : now()->toDateTimeString()) : null,
        ];
    }
}
