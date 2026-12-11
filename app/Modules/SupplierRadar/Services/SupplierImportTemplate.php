<?php

namespace App\Modules\SupplierRadar\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/** Vorlage zum Download: Blatt „Lieferanten“ (Kopfzeile + Beispielzeilen mit „BEISPIEL“), Blatt „Anleitung“, Blatt „Länder“. Beispielzeilen werden beim Import übersprungen. */
class SupplierImportTemplate
{
    public const HEADER = ['Name', 'Land', 'Ort', 'Ware', 'Wichtigkeit', 'Ersatz', 'Einkaufsanteil', 'Lagerreichweite', 'Notiz'];

    public const EXAMPLES = [
        ['BEISPIEL – Metallwerk Mustermann GmbH', 'Italien', 'Mailand', 'Stahlteile', 'hoch', 'ja', 40, 14, 'Rahmenvertrag bis 2027'],
        ['BEISPIEL – Textil Beispiel Ltd.', 'Bangladesch', 'Dhaka', 'Stoffe', 'mittel', 'nein', 10, 60, ''],
        ['BEISPIEL – Verpackung Muster AG', 'Österreich', 'Graz', 'Kartonagen', 'niedrig', '', '', '', ''],
    ];

    /** @return list<string> Zeilen der Anleitung */
    public static function guide(): array
    {
        $max = (int) config('supplier.import.max_rows');

        return [
            'So füllen Sie die Vorlage aus',
            '1. Löschen Sie die drei Beispielzeilen im Blatt „Lieferanten“ (oder lassen Sie sie stehen – Zeilen, die mit BEISPIEL beginnen, werden beim Import übersprungen).',
            '2. Tragen Sie je Lieferant eine Zeile ein. Pflicht sind nur „Name“ und „Land“.',
            'Name: Name des Lieferanten, höchstens 80 Zeichen. Umlaute, Sonderzeichen und fremde Schriften sind erlaubt.',
            'Land: Ländername auf Deutsch oder Englisch (z. B. Italien, Italy) oder das Kürzel (z. B. IT). Alle Länder stehen im Blatt „Länder“.',
            'Ort: Stadt oder Region des Standorts (optional, höchstens 80 Zeichen).',
            'Ware: was geliefert wird (optional, höchstens 120 Zeichen).',
            'Wichtigkeit: hoch, mittel oder niedrig (leer = mittel).',
            'Ersatz: ja oder nein – ist ein Ersatzlieferant vorhanden? (leer = nein)',
            'Einkaufsanteil (optional): Anteil dieses Lieferanten an Ihrem Einkauf in Prozent, 0 bis 100. Ab '.config('supplierradar_methodik.share_high').' % rechnen wir die Wichtigkeit eine Stufe höher (steht dann dabei).',
            'Lagerreichweite (optional): wie viele Tage Ihr Lager ohne diesen Lieferanten reicht. Ab '.config('supplierradar_methodik.stock_ok_days').' Tagen sinkt die Dringlichkeit eine Stufe, unter '.config('supplierradar_methodik.stock_low_days').' Tagen steigt sie (steht dann dabei).',
            'Notiz: Ihre eigene Anmerkung, nur für Sie sichtbar (optional, höchstens 500 Zeichen).',
            '3. Speichern Sie die Datei als Excel (.xlsx) und laden Sie sie unter „Meine Lieferanten“ hoch. Sie sehen zuerst eine Vorschau – erst nach Ihrer Bestätigung wird importiert.',
            'Gut zu wissen: Höchstens '.$max.' Lieferanten je Datei, Dateigröße bis 2 MB. Enthält eine Zeile einen Fehler, sagen wir Ihnen Zeile und Spalte – die übrigen Zeilen können Sie trotzdem importieren. Bereits vorhandene Lieferanten (gleicher Name und gleiches Land) werden übersprungen, Sie können die korrigierte Datei also gefahrlos nochmals hochladen.',
            'Auch CSV-Dateien (aus Excel: „CSV (Trennzeichen-getrennt)“) werden gelesen, Umlaute und Trennzeichen erkennen wir selbst.',
        ];
    }

    /** @return string Pfad einer temporären .xlsx-Datei (der Aufrufer löscht sie nach dem Senden) */
    public function xlsx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'vorlage').'.xlsx';
        $opt = new Options;
        $opt->setColumnWidth(38, 1);
        $opt->setColumnWidth(18, 2);
        $opt->setColumnWidth(16, 3, 5, 6, 7, 8);
        $opt->setColumnWidth(26, 4);
        $opt->setColumnWidth(30, 9);
        $w = new Writer($opt);
        $w->openToFile($path);
        $w->getCurrentSheet()->setName('Lieferanten');
        $w->addRow(Row::fromValues(self::HEADER, (new Style)->setFontBold()->setBackgroundColor('E8F1FD')));
        $grey = (new Style)->setFontColor('6E6E73');
        foreach (self::EXAMPLES as $e) {
            $w->addRow(Row::fromValues($e, $grey));
        }
        $w->addNewSheetAndMakeItCurrent()->setName('Anleitung');
        foreach (self::guide() as $i => $line) {
            $w->addRow(Row::fromValues([$line], $i === 0 ? (new Style)->setFontBold() : null));
        }
        $w->addNewSheetAndMakeItCurrent()->setName('Länder');
        $w->addRow(Row::fromValues(['Land (deutsch)', 'Kürzel', 'Land (englisch)'], (new Style)->setFontBold()));
        $en = array_flip(config('supplier.quake_names'));
        foreach (config('supplier.countries') as $iso => $de) {
            $w->addRow(Row::fromValues([$de, $iso, $en[$iso] ?? '']));
        }
        $w->close();

        return $path;
    }

    public function csv(): string
    {
        $q = fn (array $r) => implode(';', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $r))."\r\n";
        $out = "\xEF\xBB\xBF".$q(self::HEADER);
        foreach (self::EXAMPLES as $e) {
            $out .= $q($e);
        }

        return $out;
    }
}
