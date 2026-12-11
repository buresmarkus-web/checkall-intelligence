<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\SupplierRadar\Models\SupplierDocument;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Sorgfaltspflichten-Hilfe (Lieferkettengesetz, EUDR u. ä.) „light“: Länderrisiko aus unseren Daten + die eigenen Nachweise des Nutzers je Lieferant.
 * Dokumentationshilfe, keine Rechtsberatung. Bewertet werden Länder, nicht Firmen.
 */
class SupplierDiligence
{
    public const DISCLAIMER = 'Hilfe für Ihre eigene Dokumentation. Keine Rechtsberatung. Ob und wie Ihr Unternehmen von Sorgfaltspflichten in der Lieferkette (z. B. Lieferkettensorgfaltspflichtengesetz, EU-Entwaldungsverordnung) betroffen ist, klären Sie bitte mit Ihrer Rechtsabteilung.';

    public const LIMITS = 'Bewertet werden Länder, nicht Firmen: Ein unauffälliges Land ist kein Beleg, dass ein Lieferant seine Pflichten erfüllt. Die Nachweise sind Ihre eigenen Angaben, nicht geprüft.';

    private const LEVEL_RANK = ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'unclear' => 3, 'stable' => 4];

    private const STATUS_RANK = ['valid' => 0, 'soon' => 1, 'expired' => 2, 'none' => 3];

    public function __construct(private SupplierAssessment $assessment) {}

    /** @return list<array<string,mixed>> Lieferanten des Nutzers, wichtigste Prüfung zuerst */
    public function rows(int $userId): array
    {
        $today = now('Europe/Vienna')->startOfDay();
        $types = config('supplier.documents.diligence');
        $docs = SupplierDocument::where('user_id', $userId)->whereIn('type', $types)->get()->groupBy('supplier_id');
        $out = [];
        foreach ($this->assessment->forUser($userId) as $r) {
            $cells = [];
            foreach ($types as $t) {
                $best = ['key' => 'none', 'until' => null];
                foreach (($docs[$r['id']] ?? collect())->where('type', $t) as $d) {
                    $s = SupplierDocs::status($d->valid_until, $today)['key'];
                    if (self::STATUS_RANK[$s] < self::STATUS_RANK[$best['key']]) {
                        $best = ['key' => $s, 'until' => $d->valid_until->format('d.m.Y')];
                    }
                }
                $cells[$t] = $best;
            }
            $out[] = $r + ['cells' => $cells, 'missing' => count(array_filter($cells, fn ($c) => in_array($c['key'], ['none', 'expired'], true)))];
        }
        usort($out, fn ($a, $b) => [self::LEVEL_RANK[$a['level']] ?? 9, -$a['missing'], $a['name']] <=> [self::LEVEL_RANK[$b['level']] ?? 9, -$b['missing'], $b['name']]);

        return $out;
    }

    public static function cellLabel(array $c): string
    {
        return match ($c['key']) {
            'valid' => 'vorhanden bis '.$c['until'], 'soon' => 'läuft ab '.$c['until'], 'expired' => 'abgelaufen '.$c['until'], default => 'fehlt',
        };
    }

    public static function levelText(array $r): string
    {
        return $r['level'] === 'unclear' ? 'Datenlücke – Länderrisiko nicht bewertbar, bitte selbst prüfen' : (implode(' · ', array_slice($r['reasons'], 0, 2)) ?: 'Keine Auffälligkeit in den Länderdaten');
    }

    public function csv(int $userId): string
    {
        $q = fn (array $r) => implode(';', array_map(function ($v) {
            $v = (string) ($v ?? '');
            if ($v !== '' && str_contains('=+-@', $v[0]) && ! is_numeric($v)) {
                $v = "'".$v;
            }

            return '"'.str_replace('"', '""', $v).'"';
        }, $r))."\r\n";
        $types = config('supplier.documents.diligence');
        $labels = array_map(fn ($t) => config("supplier.documents.types.$t"), $types);
        $out = "\xEF\xBB\xBF".$q(['✓ CHECKALL Intelligence – Sorgfaltspflichten: Länderrisiko und Nachweise'])
            .$q(['Erstellt am '.now('Europe/Vienna')->format('d.m.Y H:i').' · Länderdaten: siehe Quellen der Lieferanten-Lage · Methodik '.config('supplierradar_methodik.version')])
            .$q([self::DISCLAIMER]).$q([self::LIMITS]).$q([])
            .$q(array_merge(['Lieferant', 'Land', 'Länderrisiko', 'Hinweise zum Land'], $labels, ['Fehlend/abgelaufen']));
        foreach ($this->rows($userId) as $r) {
            $out .= $q(array_merge([$r['name'], $r['country_name'], \App\Modules\FreshRadar\Risk\Labels::LEVEL[$r['level']], self::levelText($r)], array_map(fn ($t) => self::cellLabel($r['cells'][$t]), $types), [$r['missing'].' von '.count($types)]));
        }

        return $out;
    }

    public function pdf(int $userId, string $user): string
    {
        $html = view('exports.supplier-diligence-pdf', ['rows' => $this->rows($userId), 'types' => config('supplier.documents.diligence'), 'labels' => config('supplier.documents.types'), 'user' => $user,
            'created' => now('Europe/Vienna'), 'version' => config('supplierradar_methodik.version'), 'disclaimer' => self::DISCLAIMER, 'limits' => self::LIMITS])->render();
        $opt = new Options;
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opt);
        $pdf->loadHtml(\App\Support\Translator::page($html), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }
}
