<?php

namespace App\Support;

use ZipArchive;

/**
 * Ergänzt eine fertige .xlsx-Datei um Dropdown-Listen und Zahlenprüfung (Datenüberprüfung) in einem Tabellenblatt.
 * Der Excel-Schreiber (OpenSpout) kann das nicht; wir fügen den Abschnitt <dataValidations> in das Blatt-XML ein.
 * Regel: ['sqref' => 'B2:B501', 'type' => 'list'|'decimal'|'whole', 'formula1' => '…', 'formula2' => null, 'error' => 'Text', 'prompt' => 'Hilfetext'].
 */
class XlsxValidation
{
    /** @param list<array<string,mixed>> $rules */
    public static function apply(string $path, int $sheetNo, array $rules): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return false;
        }
        $name = 'xl/worksheets/sheet'.$sheetNo.'.xml';
        $xml = $zip->getFromName($name);
        if ($xml === false || str_contains($xml, '<dataValidations')) {
            $zip->close();

            return false;
        }
        $e = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $items = '';
        foreach ($rules as $r) {
            $type = $r['type'] ?? 'list';
            $items .= '<dataValidation type="'.$type.'"'.($type !== 'list' ? ' operator="between"' : '').' allowBlank="1" showInputMessage="'.(! empty($r['prompt']) ? 1 : 0).'" showErrorMessage="1" errorStyle="stop"'
                .' errorTitle="Bitte prüfen" error="'.$e($r['error'] ?? 'Dieser Wert ist nicht zulässig.').'"'
                .(! empty($r['prompt']) ? ' promptTitle="Hinweis" prompt="'.$e($r['prompt']).'"' : '')
                .' sqref="'.$e($r['sqref']).'"><formula1>'.$e($r['formula1']).'</formula1>'.(isset($r['formula2']) ? '<formula2>'.$e((string) $r['formula2']).'</formula2>' : '').'</dataValidation>';
        }
        $block = '<dataValidations count="'.count($rules).'">'.$items.'</dataValidations>';
        // Reihenfolge laut Excel-Schema: nach sheetData (und evtl. mergeCells/conditionalFormatting), vor Hyperlinks/Seiteneinrichtung/Zeichnung.
        $pos = null;
        foreach (['<hyperlinks', '<printOptions', '<pageMargins', '<pageSetup', '<headerFooter', '<drawing', '<legacyDrawing', '<tableParts', '<extLst', '</worksheet>'] as $tag) {
            $p = strpos($xml, $tag);
            if ($p !== false && ($pos === null || $p < $pos)) {
                $pos = $p;
            }
        }
        if ($pos === null) {
            $zip->close();

            return false;
        }
        $zip->addFromString($name, substr($xml, 0, $pos).$block.substr($xml, $pos));
        $ok = $zip->close();

        return $ok;
    }
}
