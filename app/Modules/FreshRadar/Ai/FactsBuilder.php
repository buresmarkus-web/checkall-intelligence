<?php

namespace App\Modules\FreshRadar\Ai;

use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Services\ReferenceData;

/**
 * Stellt die belegbaren Fakten für eine Warengruppe zusammen (aus Berechnung und Referenzdaten).
 * Die KI darf nur über diese Fakten sprechen; jede Aussage nennt Fakt-Nummer und ein wörtliches Zitat daraus.
 */
class FactsBuilder
{
    /** @return array{group:string,products:array<string,string>,facts:array<string,array{product:?string,text:string}>,asof:?string} */
    public function forGroup(string $group): array
    {
        $cfg = config("freshradar_ki.groups.$group") ?? throw new \InvalidArgumentException("Unbekannte Warengruppe: $group");
        $products = Product::with('latestScore')->where('active', true)->whereIn('family', $cfg['families'])->orderBy('id')->get();

        $facts = [];
        $n = 0;
        $add = function (?string $product, string $text) use (&$facts, &$n) {
            $facts['F'.(++$n)] = ['product' => $product, 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 420)];
        };

        $ref = app(ReferenceData::class);
        $asof = null;
        foreach ($products as $p) {
            $s = $p->latestScore;
            if ($s === null) {
                continue;
            }
            $r = $s->result;
            $asof = max($asof ?? '', $s->calculated_at->toDateTimeString());
            $name = $p->name_de;
            $add($p->key, sprintf('%s: Lage %s (Lage-Wert %d von 100), Anfälligkeit %s, Wichtigkeit %s (%d von 100), Handlung: %s. %s',
                $name, Labels::LEVEL[$r['level']] ?? $r['level'], (int) $r['score'], $r['vulnerability']['label'] ?? '?',
                Labels::IMPACT[$r['impact']['level']] ?? '?', $r['impact']['score'], Labels::URGENCY[$r['urgency']] ?? '?', $r['headline'] ?? ''));
            if (! empty($r['region'])) {
                $add($p->key, sprintf('%s: aktuelle Herkunft %s (%s)%s', $name, $r['region']['label'], $r['region']['country'] ?? '?',
                    ! empty($r['region_note']) ? '. '.$r['region_note'] : ''));
            }
            foreach ($r['dimensions'] as $d) {
                $add($p->key, $d['score'] === null
                    ? sprintf('%s – %s: Datenlücke (%s)', $name, $d['label'], $d['missing'][0] ?? 'keine Daten')
                    : sprintf('%s – %s: %s von %s Punkten. %s [Quelle: %s%s]', $name, $d['label'], $d['score'], $d['max'], $d['text'], $d['source'], ! empty($d['asof']) ? ', Stand '.$d['asof'] : ''));
            }
            $months = $p->season_months ?: [];
            $add($p->key, sprintf('%s: Österreichische Saison %s; Status aktuell: %s', $name, $months ? 'Monate '.implode(', ', $months) : 'keine (reine Importware)', $s->input['season_status'] ?? '?'));
            foreach ($ref->forProduct($p, $r) as $item) {
                $add($p->key, sprintf('%s – %s: %s [Quelle: %s]', $name, $item['title'], $item['text'], $item['source']));
            }
        }

        $add(null, 'Heutiges Datum: '.now('Europe/Vienna')->format('d.m.Y'));
        $clim = $ref->climate();
        if ($clim['enso']) {
            $e = $clim['enso'];
            $add(null, sprintf('Klima (NOAA): %s%s, Index %s, %s %s', $e['phase'], $e['level'] ? ' '.$e['level'] : '', number_format($e['value'], 2, ',', '.'), $e['season'], $e['year']));
        }
        foreach ($clim['chokepoints'] as $c) {
            if ($c['flag']) {
                $add(null, sprintf('Seeweg %s (IMF PortWatch): %s Durchfahrten/Tag, %s %% zum Vorjahr, %s %% zu den 28 Tagen davor', $c['label'],
                    number_format($c['avg7'], 1, ',', '.'), $c['dev_year'] ?? 'Datenlücke', $c['dev28'] ?? 'Datenlücke'));
            }
        }
        foreach (['regulatorik_referenz', 'transit_referenz'] as $file) {
            foreach ((array) json_decode((string) @file_get_contents(database_path("data/freshradar/$file.json")), true) as $x) {
                $add(null, ($x['titel'] ?? '').(isset($x['datum']) ? ' ('.$x['datum'].')' : '').': '.($x['beschreibung'] ?? '').' [Quelle: '.($x['quelle'] ?? 'kuratierte Referenz').']');
            }
        }

        return ['group' => $cfg['name'], 'products' => $products->pluck('name_de', 'key')->all(), 'facts' => $facts, 'asof' => $asof];
    }
}
