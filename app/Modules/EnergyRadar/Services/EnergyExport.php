<?php

namespace App\Modules\EnergyRadar\Services;

use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Services\DecisionExport;
use App\Support\Market;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;

/** Export der EnergyRadar-Lage (CSV für Excel, PDF A4) – ohne Quellennamen, mit Logo, Zusicherung „keine Zahlen erfunden“ und Methodik. */
class EnergyExport
{
    public function __construct(private EnergyBoard $board, private EnergyAssessment $assessment) {}

    /** @return list<string> */
    public function methodLines(): array
    {
        $m = config('energyradar_methodik');
        $lv = fn ($k) => number_format($m['levels'][$k] * 100, 0);

        return [
            'Lage: Anteil der erreichten Punkte an den möglichen Punkten der Dimensionen, für die Daten vorliegen (Preis & Volatilität, Versorgung & Netz, Erzeugungspotenzial, Ereignisse & Seewege). Beobachten ab '.$lv('watch').' %, Erhöht ab '.$lv('elevated').' %, Kritisch ab '.$lv('critical').' %.',
            'Haben weniger als '.$m['min_dimensions'].' Dimensionen Daten, steht „Unklar“ – das ist keine Entwarnung. Dimensionen ohne Daten zählen nicht mit und sind als Datenlücke genannt.',
            'Handlung: ergibt sich aus Lage und Wichtigkeit des Energieträgers für den Markt.',
            'Einkaufschancen: fallende Preise werden getrennt gezeigt und senken die Lage nicht.',
        ];
    }

    /** @return array<string,mixed> */
    public function data(string $market): array
    {
        $lage = $this->assessment->forMarket($market);
        $power = $this->board->power($market);
        $brent = $this->board->commodity('brent');
        $diesel = $this->board->diesel($market);
        $short = config("markets.markets.$market.short");
        $mk = fn (string $name, ?array $c, string $unit, int $dec = 1, ?float $prev = null) => [
            'name' => $name, 'value' => $c ? round($c['value'], $dec) : null, 'unit' => $unit,
            'prev' => $c['prev'] ?? null, 'prev_label' => $c['prev_label'] ?? null, 'year' => $c['year'] ?? null, 'stand' => $c['stand'] ?? null,
        ];
        $figures = [
            ['name' => 'Strom Day-Ahead '.$short, 'value' => $power ? round($power['value'], 0) : null, 'unit' => '€/MWh', 'prev' => $power['day'] ?? null, 'prev_label' => 'Vortag',
                'year' => $power['year'] ?? null, 'stand' => $power ? 'Stand '.Carbon::parse($power['fetched'])->timezone('Europe/Vienna')->format('d.m.Y H:i') : null],
            $mk('Brent (Welt)', $brent, '$/Fass'),
            $mk('Erdgas (EU)', $this->board->commodity('gas_eu'), '$/MMBtu'),
            $mk('Kohle (Welt)', $this->board->commodity('coal'), '$/t'),
            $mk('Uran (Welt)', $this->board->commodity('uranium'), '$/lb'),
            $mk('Diesel '.$short, $diesel, '€/1.000 l', 0),
        ];
        $at = \App\Modules\EnergyRadar\Models\EnergyScore::where('market', $market)->max('calculated_at');

        return [
            'market' => $market, 'marketName' => config("markets.markets.$market.name"), 'lage' => $lage, 'figures' => $figures,
            'at' => $at ? Carbon::parse($at)->timezone('Europe/Vienna') : null, 'version' => $lage['version'],
        ];
    }

    public function csv(string $market): string
    {
        $d = $this->data($market);
        $out = "\xEF\xBB\xBF"
            .$this->row(['✓ CHECKALL Intelligence'])
            .$this->row(['Lage Energie · Markt: '.$d['marketName'].' · Stand '.($d['at'] ? $d['at']->format('d.m.Y H:i') : 'nicht berechnet').' · Methodik '.$d['version']])
            .$this->row([DecisionExport::HONESTY])
            .$this->row(['Methodik: '.implode(' ', $this->methodLines())])
            .$this->row(['Strommarktdaten: Energy-Charts, Fraunhofer ISE; Bundesnetzagentur | SMARD.de (CC BY 4.0).'])
            .$this->row([])
            .$this->row(['Energieträger', 'Lage', 'Handlung', 'Wichtigkeit', 'Begründung', 'Dimensionen', 'Lücken']);
        foreach ($d['lage']['carriers'] as $r) {
            $dims = collect($r['dimensions'])->map(fn ($x) => $x['label'].': '.($x['score'] === null ? 'Datenlücke' : $x['score'].' von '.$x['max']))->implode(' | ');
            $gaps = collect($r['dimensions'])->filter(fn ($x) => $x['score'] === null)->map(fn ($x) => $x['label'].' – '.preg_replace('/^Datenlücke: /', '', $x['text']))->implode(' | ');
            $out .= $this->row([$r['name'], Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']], Labels::IMPACT[$r['impact']] ?? '', $r['headline'], $dims, $gaps]);
        }
        $out .= $this->row([]).$this->row(['Kennzahl', 'Wert', 'Einheit', 'Veränderung zur Vorperiode %', 'Vorperiode', 'Veränderung zum Vorjahr %', 'Bezug']);
        foreach ($d['figures'] as $f) {
            $out .= $this->row($f['value'] === null
                ? [$f['name'], 'Datenlücke', '', '', '', '', '']
                : [$f['name'], $this->num($f['value']), $f['unit'], $this->num($f['prev']), $f['prev'] === null ? '' : $f['prev_label'], $this->num($f['year']), $f['stand']]);
        }
        $out .= $this->row(['CO₂ (EU-Zertifikat)', 'Datenlücke', '', '', '', '', 'keine freie Tagesquelle']);
        if ($d['lage']['opportunities']) {
            $out .= $this->row([]).$this->row(['Einkaufschancen']);
            foreach ($d['lage']['opportunities'] as $o) {
                $out .= $this->row([$o['carrier'], $o['text']]);
            }
        }

        return $out;
    }

    public function pdf(string $market, string $user): string
    {
        $html = view('exports.energy-pdf', $this->data($market) + [
            'user' => $user, 'created' => now('Europe/Vienna'), 'honesty' => DecisionExport::HONESTY, 'methodLines' => $this->methodLines(),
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

    private function num(?float $v): string
    {
        return $v === null ? '' : number_format($v, $v == floor($v) ? 0 : 1, ',', '');
    }

    private function row(array $cells): string
    {
        return implode(';', array_map(function ($v) {
            $v = (string) ($v ?? '');
            if ($v !== '' && str_contains('=+-@', $v[0]) && ! is_numeric($v)) {
                $v = "'".$v;
            }

            return '"'.str_replace('"', '""', $v).'"';
        }, $cells))."\r\n";
    }
}
