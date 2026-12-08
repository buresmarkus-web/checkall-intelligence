<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Risk\Labels;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Export der Entscheidungen: CSV (Excel, Semikolon, UTF-8 mit BOM) und PDF-Bericht (A4). Wird bei Abruf erzeugt, nicht gespeichert. */
class DecisionExport
{
    /** Sätze für alle Exporte: keine Quellennamen, dafür Zusicherung und Methodik. */
    public const HONESTY = 'Es werden keine Zahlen erfunden: Fehlen Daten, ist das als „Datenlücke“ gekennzeichnet (in der CSV leer mit Grund in der Spalte „Lücken“) und fließt nie als 0 oder Schätzwert in die Bewertung ein.';

    public const METHOD = [
        'Lage (0–100): aktuelle Signale aus Wetterwarnungen, globalen Ereignissen sowie Preisen und Kosten.',
        'Anfälligkeit: dauerhafte Struktur der Sorte aus Importabhängigkeit, Logistik und Qualität/Haltbarkeit.',
        'Wichtigkeit: Marktanteil, Herkunftskonzentration, Saison und Ersatzmöglichkeiten.',
        'Handlung: ergibt sich aus Lage und Wichtigkeit. Ist die Datenbasis zu dünn, steht „Unklar“ bzw. „Datenlage prüfen“ – das ist keine Entwarnung.',
    ];

    public const HEAD = ['Sorte', 'Familie', 'Lage', 'Lage-Wert', 'Handlung', 'Wichtigkeit', 'Anfälligkeit', 'Herkunft', 'Land', 'Stärkster Treiber', 'Datenlage', 'Lücken', 'Stand', 'Methodik'];

    public function __construct(private DecisionBoard $board) {}

    /** @return list<array<string,mixed>> eine Zeile je Sorte, Reihenfolge wie im Cockpit */
    public function lines(?string $role): array
    {
        return $this->board->rows($role)->map(function ($x) {
            $r = $x['r'];
            $gaps = collect($r['dimensions'] ?? [])->flatMap(fn ($d) => $d['missing'] ?? [])->map(fn ($g) => Labels::neutral($g))->unique()->values()->all();
            $driver = $r['drivers'][0] ?? null;

            return [
                'name' => $x['product']->name_de, 'family' => $x['product']->family,
                'level' => $r['level'] ?? 'unclear', 'level_label' => Labels::LEVEL[$r['level'] ?? 'unclear'] ?? 'Nicht berechnet',
                'score' => $r['score'] ?? null,
                'urgency' => $r['urgency'] ?? 'data', 'urgency_label' => Labels::URGENCY[$r['urgency'] ?? 'data'] ?? '',
                'impact' => Labels::IMPACT[$r['impact']['level'] ?? ''] ?? null,
                'vulnerability' => $r['vulnerability']['label'] ?? null,
                'region' => $r['region']['label'] ?? null, 'country' => $r['region']['country'] ?? null,
                'driver' => $driver ? $driver['label'].': '.Labels::neutral($driver['text']) : null,
                'coverage' => $r['coverage_label'] ?? null, 'gaps' => $gaps,
                'at' => $x['at'], 'method' => $r['methodology'] ?? null,
            ];
        })->all();
    }

    public function csv(?string $role): string
    {
        $at = \App\Modules\FreshRadar\Models\Score::max('calculated_at');
        $roleLabel = $role ? DecisionBoard::ROLES[$role] : 'Alle';
        $method = config('freshradar_methodik.version');
        $out = "\xEF\xBB\xBF"
            .$this->row(['✓ CHECKALL Intelligence'])
            .$this->row(['Entscheidungen – Obst & Gemüse · Markt: '.\App\Support\Market::profile()['name'].' · Sicht: '.$roleLabel.' · Stand '.($at ? \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna')->format('d.m.Y H:i') : 'nicht berechnet').' · Methodik '.$method])
            .$this->row([self::HONESTY])
            .$this->row(['Methodik: '.implode(' ', self::METHOD)])
            .$this->row([])
            .$this->row(self::HEAD);
        foreach ($this->lines($role) as $l) {
            $out .= $this->row([
                $l['name'], $l['family'], $l['level_label'], $l['score'] === null ? '' : (string) round((float) $l['score']), $l['urgency_label'],
                $l['impact'], $l['vulnerability'], $l['region'], $l['country'], $l['driver'], $l['coverage'], implode(' | ', $l['gaps']),
                $l['at'] ? \Illuminate\Support\Carbon::parse($l['at'])->timezone('Europe/Vienna')->format('d.m.Y H:i') : '', $l['method'],
            ]);
        }

        return $out;
    }

    public function pdf(?string $role, string $user): string
    {
        $lines = $this->lines($role);
        $counts = [];
        foreach ($lines as $l) {
            $counts[$l['urgency']] = ($counts[$l['urgency']] ?? 0) + 1;
        }
        $at = \App\Modules\FreshRadar\Models\Score::max('calculated_at');
        $html = view('exports.decisions-pdf', [
            'lines' => $lines, 'counts' => $counts, 'roleLabel' => $role ? DecisionBoard::ROLES[$role] : 'Alle',
            'at' => $at ? \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna') : null,
            'method' => $lines[0]['method'] ?? config('freshradar_methodik.version'), 'user' => $user, 'marketName' => \App\Support\Market::profile()['name'],
            'created' => now('Europe/Vienna'), 'honesty' => self::HONESTY, 'methodLines' => self::METHOD,
        ])->render();

        $opt = new Options;
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(\App\Support\Translator::page($html), 'UTF-8');   // bei Englisch übersetzt
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }

    /** Eine CSV-Zeile; Zellen, die in Excel als Formel gelten würden (= + - @), werden entschärft. */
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
