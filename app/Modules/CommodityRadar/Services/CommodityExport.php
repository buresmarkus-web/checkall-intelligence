<?php

namespace App\Modules\CommodityRadar\Services;

use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Services\DecisionExport;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;

/** Export der Rohstoff-Lage je Markt (CSV für Excel, PDF A4) – ohne Quellennamen, mit Logo, „keine Zahlen erfunden“, Methodik und den „Meinen Rohstoffen“ des Benutzers. */
class CommodityExport
{
    public function __construct(private CommodityBoard $board, private CommodityAssessment $assessment) {}

    /** @return list<string> */
    public function methodLines(): array
    {
        $m = config('commodityradar_methodik');
        $lv = fn ($k) => number_format($m['levels'][$k] * 100, 0);

        return [
            'Lage: Anteil der erreichten Punkte an den möglichen Punkten der Dimensionen, für die Daten vorliegen (Preis gemessen an der üblichen Schwankung des Rohstoffs, Schwankung, Währung). Beobachten ab '.$lv('watch').' %, Erhöht ab '.$lv('elevated').' %, Kritisch ab '.$lv('critical').' %.',
            'Haben weniger als '.$m['min_dimensions'].' Dimensionen Daten, steht „Unklar“ – das ist keine Entwarnung. Ereignisse & Wetter (Seewege, El Niño/La Niña) zählen nur bei Rohstoffen mit Bezug dazu; sonst steht dort eine Datenlücke. Die Abhängigkeit von Lieferländern (Herkunft der Importe) wird getrennt von der Lage gezeigt.',
            'Die Preise sind Monatsdurchschnitte mit etwa einem Monat Verzug, kein Tageshandel. Einkaufschancen (ungewöhnlich starke Preisrückgänge) senken die Lage nicht.',
            'Wirkung auf Ihre Materialkosten = Ihr Kostenanteil × Preisänderung zum Vormonat; eine einfache Rechnung mit Ihren Angaben, keine Prognose.',
        ];
    }

    /** @return array<string,mixed> */
    public function data(string $market, int $userId, bool $usd): array
    {
        $cur = $this->board->currencyFor($market, $usd);
        $items = $this->board->items($cur);
        $lage = $this->assessment->forMarket($market);
        $at = \App\Modules\CommodityRadar\Models\CommodityScore::where('market', $market)->max('calculated_at');

        return [
            'market' => $market, 'marketName' => config("markets.markets.$market.name"), 'cur' => $cur, 'items' => $items, 'lage' => $lage,
            'mine' => $this->assessment->mine($userId, $lage['items'], $items), 'groups' => config('commodities.groups'),
            'at' => $at ? Carbon::parse($at)->timezone('Europe/Vienna') : null, 'version' => $lage['version'],
            'latest' => collect($items)->where('gap', false)->max('period'),
        ];
    }

    public function csv(string $market, int $userId, bool $usd = false): string
    {
        $d = $this->data($market, $userId, $usd);
        $out = "\xEF\xBB\xBF"
            .$this->row(['✓ CHECKALL Intelligence'])
            .$this->row(['Lage Rohstoffe · Markt: '.$d['marketName'].' · Preise in '.$d['cur'].' · Monatswerte '.($d['latest'] ?? 'nicht verfügbar').' · Methodik '.$d['version']])
            .$this->row([DecisionExport::HONESTY])
            .$this->row(['Methodik: '.implode(' ', $this->methodLines())])
            .$this->row(['Rohstoffpreise: Weltbank, Commodity Price Data (The Pink Sheet); Wechselkurse: EZB.'])
            .$this->row([])
            .$this->row(['Gruppe', 'Lage', 'Bewertet', 'Auffällig']);
        foreach ($d['lage']['groups'] as $gk => $g) {
            $out .= $this->row([$g['name'], Labels::LEVEL[$g['level']], $g['rated'].' von '.$g['total'], implode(' | ', $g['noteworthy'])]);
        }
        if ($d['mine']['rows']) {
            $out .= $this->row([]).$this->row(['Meine Rohstoffe', 'Lage', 'Handlung', 'Preis zum Vormonat %', 'Kostenanteil %', 'Wirkung auf Materialkosten %-Punkte']);
            foreach ($d['mine']['rows'] as $r) {
                $out .= $this->row([$r['name'], Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']], $this->num($r['m1']), $this->num($r['share']), $this->num($r['effect'])]);
            }
            if ($d['mine']['effect_sum'] !== null) {
                $out .= $this->row(['Zusammen', '', '', '', $this->num($d['mine']['share_sum']), $this->num($d['mine']['effect_sum'])]);
            }
        }
        $out .= $this->row([]).$this->row(['Die Spalte „Lücken“ nennt Dimensionen ohne Daten (z. B. Ereignisse & Wetter bei Edelmetallen). Abhängigkeit = Konzentration der Lieferländer laut Zoll (getrennt von der Lage).']).$this->row(['Rohstoff', 'Gruppe', 'Preis', 'Einheit', 'Monat %', '3 Monate %', 'Jahr %', 'Monatswert', 'Lage', 'Abhängigkeit', 'Lücken']);
        foreach ($d['items'] as $key => $i) {
            $l = $d['lage']['items'][$key];
            $gaps = collect($l['dimensions'])->filter(fn ($x) => $x['score'] === null && ! in_array($x['key'], ['events'], true))->map(fn ($x) => $x['label'].' – '.preg_replace('/^Datenlücke: /', '', $x['text']))->implode(' | ');
            $out .= $this->row($i['gap']
                ? [$i['name'], $d['groups'][$i['group']], 'Datenlücke', '', '', '', '', '', '', '', $i['reason']]
                : [$i['name'], $d['groups'][$i['group']], $this->num($i['value'], $i['value'] >= 100 ? 0 : 2), $this->unit($i), $this->num($i['m1']), $this->num($i['m3']), $this->num($i['y1']), $i['period'], Labels::LEVEL[$l['level']], $l['vulnerability']['level'] ? $l['vulnerability']['label'] : '', $gaps]);
        }
        if ($d['lage']['opportunities']) {
            $out .= $this->row([]).$this->row(['Einkaufschancen']);
            foreach ($d['lage']['opportunities'] as $o) {
                $out .= $this->row([$o['name'], $o['text']]);
            }
        }

        return $out;
    }

    public function pdf(string $market, int $userId, string $user, bool $usd = false): string
    {
        $html = view('exports.commodity-pdf', $this->data($market, $userId, $usd) + [
            'user' => $user, 'created' => now('Europe/Vienna'), 'honesty' => DecisionExport::HONESTY, 'methodLines' => $this->methodLines(), 'unit' => fn ($i) => $this->unit($i),
        ])->render();
        $opt = new Options;
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(\App\Support\Translator::page($html), 'UTF-8');   // bei Englisch übersetzt
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    public function unit(array $i): string
    {
        $sym = ['EUR' => '€', 'CHF' => 'CHF', 'USD' => '$'][$i['currency']] ?? $i['currency'];

        return $i['per'] === 'platte' ? ['EUR' => '€-Cent', 'CHF' => 'Rappen', 'USD' => 'US-Cent'][$i['currency']].'/Platte' : $sym.config('commodities.units')[$i['per']];
    }

    private function num(?float $v, int $d = 1): string
    {
        return $v === null ? '' : number_format($v, $v == floor($v) ? 0 : $d, ',', '');
    }

    private function row(array $cells): string
    {
        return implode(';', array_map(function ($v) {
            $v = (string) ($v ?? '');
            if ($v !== '' && str_contains('=+-@', $v[0]) && ! is_numeric($v) && ! preg_match('/^[+-]?\d+(,\d+)?$/', $v)) {
                $v = "'".$v;
            }

            return '"'.str_replace('"', '""', $v).'"';
        }, $cells))."\r\n";
    }
}
