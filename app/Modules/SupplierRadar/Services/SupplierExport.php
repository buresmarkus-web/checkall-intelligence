<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Services\DecisionExport;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Export der Lieferanten-Lage (CSV für Excel, PDF A4): nur die Lieferanten des Kontos, mit Quellenhinweis, Zusicherung „keine Zahlen erfunden“ und Methodik. */
class SupplierExport
{
    public const SOURCES = 'Reisehinweise: Auswärtiges Amt; politische Stabilität: Weltbank (CC BY 4.0); Sanktionsprogramme: Europäische Union (nur Länderebene); Naturereignisse: GDACS, Erdbeben: USGS; Wetterwarnungen: nationale Wetterdienste (MeteoAlarm).';

    public function __construct(private SupplierAssessment $assessment, private SupplierBoard $board) {}

    /** @return list<string> */
    public function methodLines(): array
    {
        $m = config('supplierradar_methodik');

        return [
            'Bewertet werden Orte und Länder, nicht Firmen. Lage: Anteil der erreichten Punkte an den möglichen Punkten der Dimensionen mit Daten (Naturereignisse und Wetter, Reisehinweise, politische Stabilität, Sanktionsprogramme). Beobachten ab '.($m['levels']['watch'] * 100).' %, Erhöht ab '.($m['levels']['elevated'] * 100).' %, Kritisch ab '.($m['levels']['critical'] * 100).' %.',
            'Haben weniger als '.$m['min_dimensions'].' Dimensionen Daten, steht „Unklar“ – das ist keine Entwarnung. Dimensionen ohne Daten sind als Datenlücke genannt.',
            'Handlung: aus Lage und Wichtigkeit; ein vorhandener Ersatzlieferant oder eine Lagerreichweite ab '.$m['stock_ok_days'].' Tagen senkt die Dringlichkeit um höchstens eine Stufe, eine Lagerreichweite unter '.$m['stock_low_days'].' Tagen hebt sie um eine Stufe, ein Einkaufsanteil ab '.$m['share_high'].' % hebt die Wichtigkeit um eine Stufe – jeweils nur bei Ihrer Angabe und mit Hinweis dabei. Sanktionen nur auf Länderebene – kein Compliance-Screening.',
        ];
    }

    public function csv(int $userId): string
    {
        $rows = $this->assessment->forUser($userId);
        $asof = $this->board->fetchedAt();
        $out = "\xEF\xBB\xBF".$this->row(['✓ CHECKALL Intelligence'])
            .$this->row(['Lage Lieferanten (Beta) · Stand der Daten '.($asof ? $asof->timezone('Europe/Vienna')->format('d.m.Y H:i') : 'nicht abgerufen').' · Methodik '.config('supplierradar_methodik.version')])
            .$this->row([DecisionExport::HONESTY]).$this->row(['Methodik: '.implode(' ', $this->methodLines())]).$this->row([self::SOURCES]).$this->row([])
            .$this->row(['Lieferant', 'Land', 'Ort', 'Warengruppe', 'Produkt', 'Wichtigkeit', 'Ersatz vorhanden', 'Einkaufsanteil %', 'Lagerreichweite Tage', 'Jahreseinkauf EUR', 'Lage', 'Handlung', 'Warum', 'Lücken']);
        foreach ($rows as $r) {
            $out .= $this->row([$r['name'], $r['country_name'], $r['place'], \App\Modules\SupplierRadar\Services\SupplierCategories::label($r['category']), $r['goods'], Labels::IMPACT[$r['importance_key']] ?? '', $r['replacement'] ? 'ja' : 'nein', $r['share_pct'], $r['stock_days'], $r['annual_spend'] ?? '', Labels::LEVEL[$r['level']], Labels::URGENCY[$r['urgency']].($r['adjustments'] ? ' ('.implode('; ', $r['adjustments']).')' : ''), implode(' | ', $r['reasons']), implode(' | ', $r['gaps'])]);
        }

        return $out;
    }

    public function pdf(int $userId, string $user): string
    {
        $html = view('exports.supplier-pdf', ['rows' => $this->assessment->forUser($userId), 'asof' => $this->board->fetchedAt(), 'version' => config('supplierradar_methodik.version'), 'user' => $user,
            'created' => now('Europe/Vienna'), 'honesty' => DecisionExport::HONESTY, 'methodLines' => $this->methodLines(), 'sources' => self::SOURCES])->render();
        $opt = new Options;
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(\App\Support\Translator::page($html), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }

    /** Scorecard-PDF eines Lieferanten (Lage + eigene Nachweise, jeweils mit Quelle und Stand). */
    public function cardPdf(int $userId, \App\Modules\SupplierRadar\Models\Supplier $supplier, string $user): string
    {
        $today = now('Europe/Vienna')->startOfDay();
        $docs = \App\Modules\SupplierRadar\Models\SupplierDocument::where('user_id', $userId)->where('supplier_id', $supplier->id)->orderBy('valid_until')->get()
            ->map(fn ($d) => ['model' => $d, 'status' => SupplierDocs::status($d->valid_until, $today)]);
        $html = view('exports.supplier-card-pdf', ['supplier' => $supplier, 'row' => collect($this->assessment->forUser($userId))->firstWhere('id', $supplier->id), 'docs' => $docs,
            'summary' => SupplierDocs::summary($docs->pluck('status')->all()), 'asof' => $this->board->fetchedAt(), 'version' => config('supplierradar_methodik.version'), 'user' => $user,
            'created' => now('Europe/Vienna'), 'honesty' => DecisionExport::HONESTY, 'methodLines' => $this->methodLines(), 'sources' => self::SOURCES])->render();
        $opt = new Options;
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(\App\Support\Translator::page($html), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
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
