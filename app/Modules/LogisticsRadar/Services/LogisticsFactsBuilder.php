<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\EnergyRadar\Services\EnergyBoard;
use App\Modules\FreshRadar\Ai\AiGroups;
use App\Modules\FreshRadar\Risk\Labels;
use Illuminate\Support\Carbon;

/**
 * Belegbare Fakten für die Logistik-KI. Wie bei den anderen Bereichen: Die KI darf nur über diese Fakten sprechen und muss je Aussage
 * Fakt-Nummer und wörtliches Zitat nennen. Keine Quellennamen in den Fakten (Kunden sehen sie nicht). Lücken stehen ausdrücklich als „Datenlücke“ drin.
 */
class LogisticsFactsBuilder
{
    public function __construct(private LogisticsAssessment $assessment, private EnergyBoard $energy) {}

    /** @return array{group:string,products:array<string,string>,facts:array<string,array{product:?string,text:string}>,asof:?string} */
    public function forGroup(string $group): array
    {
        $cfg = AiGroups::get($group) ?? throw new \InvalidArgumentException("Unbekannte Gruppe: $group");
        $market = $cfg['market'] ?? 'AT';
        $marketName = config("markets.markets.$market.name");
        $lage = $this->assessment->forMarket($market);

        $facts = [];
        $n = 0;
        $add = function (?string $product, string $text) use (&$facts, &$n) {
            $text = preg_replace('/\s*\((?:IMF PortWatch|PEGELONLINE|NOAA|Autobahn[^)]*|via donau|Eurostat|MeteoAlarm|FRED|EU Oil Bulletin)\)/', '', $text);   // Kunden sehen keine Quellennamen
            $facts['F'.(++$n)] = ['product' => $product, 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 420)];
        };
        $f = fn ($v, $d = 1) => number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
        $chg = fn ($p) => $p === null ? 'ohne Vergleichswert' : ($p > 0 ? '+' : '').$f($p).' %';

        $add(null, 'Heutiges Datum: '.now('Europe/Vienna')->format('d.m.Y').'. Markt: '.$marketName.'. Die Abdeckung ist lückenhaft: Schiene und Straße außerhalb Deutschlands sind nicht angebunden');
        $has = false;
        foreach ($lage['modes'] as $key => $r) {
            $r['level'] !== 'unclear' && $has = true;
            $add($key, sprintf('%s: Lage %s, Handlung: %s. %s', $r['name'], Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']], $r['headline']));
            foreach ($r['dimensions'] as $d) {
                $add($key, $d['score'] === null
                    ? sprintf('%s – %s: %s', $r['name'], $d['label'], $d['text'])
                    : sprintf('%s – %s: %d von %d Punkten. %s', $r['name'], $d['label'], $d['score'], $d['max'], $d['text']));
            }
        }
        $diesel = $this->energy->diesel($market);
        $brent = $this->energy->commodity('brent');
        $add('strasse', $diesel
            ? sprintf('Diesel %s: %s €/1.000 l (%s zur Vorwoche; Stand %s)', $marketName, $f($diesel['value'], 0), $chg($diesel['prev']), $diesel['period']->format('d.m.Y'))
            : "Diesel $marketName: Datenlücke");
        $add('see', $brent
            ? sprintf('Rohöl Brent: %s $/Fass (%s zu 30 Tagen; Stand %s) – Schiffstreibstoff folgt dem Rohölpreis', $f($brent['value']), $chg($brent['m30'] ?? null), $brent['period']->format('d.m.Y'))
            : 'Rohöl Brent: Datenlücke');
        $add('schiene', 'Schiene: Datenlücke (keine belastbare Quelle angebunden)');

        $asof = \App\Modules\LogisticsRadar\Models\LogisticsScore::where('market', $market)->max('calculated_at');

        return [
            'group' => $cfg['name'], 'products' => collect(config('logisticsradar_methodik.modes'))->map(fn ($m) => $m['name'])->all(),
            'facts' => $facts, 'asof' => $has ? ($asof ? Carbon::parse($asof)->toDateTimeString() : now()->toDateTimeString()) : null,
        ];
    }
}
