<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\EnergyRadar\Services\EnergyBoard;
use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Services\DecisionExport;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;

/** Export der Logistik-Lage (CSV für Excel, PDF A4) inkl. eigener Strecken – ohne Quellennamen im Kundentext, mit Zusicherung „keine Zahlen erfunden“ und Methodik. */
class LogisticsExport
{
    public const SOURCES = 'Häfen: IMF PortWatch / UN Global Platform; Wasserstände: WSV (PEGELONLINE), via donau; Verkehr: Die Autobahn GmbH des Bundes.';

    public function __construct(private LogisticsAssessment $assessment, private LogisticsRouteAssessor $routes, private EnergyBoard $energy) {}

    /** @return list<string> */
    public function methodLines(): array
    {
        $m = config('logisticsradar_methodik');
        $lv = fn ($k) => number_format($m['levels'][$k] * 100, 0);

        return [
            'Lage je Verkehrsträger: Anteil der erreichten Punkte an den möglichen Punkten der Dimensionen, für die Daten vorliegen. Beobachten ab '.$lv('watch').' %, Erhöht ab '.$lv('elevated').' %, Kritisch ab '.$lv('critical').' %.',
            'Haben zu wenige Dimensionen Daten, steht „Unklar“ – das ist keine Entwarnung. Dimensionen ohne Daten zählen nicht mit und sind als Datenlücke genannt.',
            'Eigene Strecken: schlechteste Stufe aus Lage des Verkehrsträgers und Status der gewählten Stationen; Stationen ohne Daten sind Datenlücken, nie „in Ordnung“. Handlung aus Lage × Wichtigkeit.',
        ];
    }

    /** @return array<string,mixed> */
    public function data(string $market, ?int $userId): array
    {
        $lage = $this->assessment->forMarket($market);
        $diesel = $this->energy->diesel($market);
        $brent = $this->energy->commodity('brent');
        $at = \App\Modules\LogisticsRadar\Models\LogisticsScore::where('market', $market)->max('calculated_at');
        $short = config("markets.markets.$market.short");

        return [
            'market' => $market, 'marketName' => config("markets.markets.$market.name"), 'lage' => $lage, 'version' => $lage['version'],
            'routes' => $userId ? $this->routes->forUser($userId, $market, $lage) : [],
            'figures' => [
                ['name' => 'Diesel '.$short, 'value' => $diesel ? round($diesel['value'], 0) : null, 'unit' => '€/1.000 l', 'prev' => $diesel['prev'] ?? null, 'prev_label' => 'Vorwoche'],
                ['name' => 'Rohöl Brent', 'value' => $brent ? round($brent['value'], 1) : null, 'unit' => '$/Fass', 'prev' => $brent['m30'] ?? null, 'prev_label' => '30 Tage'],
            ],
            'at' => $at ? Carbon::parse($at)->timezone('Europe/Vienna') : null,
        ];
    }

    public function csv(string $market, ?int $userId): string
    {
        $d = $this->data($market, $userId);
        $out = "\xEF\xBB\xBF"
            .$this->row(['✓ CHECKALL Intelligence'])
            .$this->row(['Lage Logistik (Beta) · Markt: '.$d['marketName'].' · Stand '.($d['at'] ? $d['at']->format('d.m.Y H:i') : 'nicht berechnet').' · Methodik '.$d['version']])
            .$this->row([DecisionExport::HONESTY])
            .$this->row(['Methodik: '.implode(' ', $this->methodLines())])
            .$this->row([self::SOURCES])
            .$this->row([])
            .$this->row(['Verkehrsträger', 'Lage', 'Handlung', 'Begründung', 'Dimensionen', 'Lücken']);
        foreach ($d['lage']['modes'] as $r) {
            $dims = collect($r['dimensions'])->map(fn ($x) => $x['label'].': '.($x['score'] === null ? 'Datenlücke' : $x['score'].' von '.$x['max']))->implode(' | ');
            $gaps = collect($r['dimensions'])->filter(fn ($x) => $x['score'] === null)->map(fn ($x) => $x['label'].' – '.preg_replace('/^Datenlücke: /', '', $x['text']))->implode(' | ');
            $out .= $this->row([$r['name'], Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']], $r['headline'], $dims, $gaps]);
        }
        if ($d['routes']) {
            $out .= $this->row([]).$this->row(['Meine Strecken', 'Verkehrsträger', 'Lage', 'Handlung', 'Wichtigkeit', 'Warum', 'Ohne Daten']);
            foreach ($d['routes'] as $r) {
                $out .= $this->row([$r['name'], $r['mode_name'], Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']], Labels::IMPACT[$r['importance']] ?? '', implode(' | ', $r['reasons']), implode(', ', $r['gaps'])]);
            }
        }
        $out .= $this->row([]).$this->row(['Treibstoff', 'Wert', 'Einheit', 'Veränderung %', 'Bezug']);
        foreach ($d['figures'] as $f) {
            $out .= $this->row($f['value'] === null ? [$f['name'], 'Datenlücke', '', '', ''] : [$f['name'], $this->num($f['value']), $f['unit'], $this->num($f['prev']), $f['prev'] === null ? '' : $f['prev_label']]);
        }

        return $out;
    }

    public function pdf(string $market, ?int $userId, string $user): string
    {
        $html = view('exports.logistics-pdf', $this->data($market, $userId) + [
            'user' => $user, 'created' => now('Europe/Vienna'), 'honesty' => DecisionExport::HONESTY, 'methodLines' => $this->methodLines(), 'sources' => self::SOURCES,
        ])->render();
        $opt = new Options;
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(\App\Support\Translator::page($html), 'UTF-8');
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
