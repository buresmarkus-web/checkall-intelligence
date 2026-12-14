<?php

namespace App\Modules\SupplierRadar\Services;

use App\Support\XlsxValidation;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/** Vorlage zum Download: Blatt „Lieferanten“ (Kopfzeile + Beispielzeilen mit „BEISPIEL“), Blatt „Anleitung“, Blatt „Länder“. Beispielzeilen werden beim Import übersprungen. */
class SupplierImportTemplate
{
    public const HEADER = ['Name', 'Land', 'Ort', 'Warengruppe', 'Produkt', 'Wichtigkeit', 'Ersatz', 'Einkaufsanteil', 'Lagerreichweite', 'Jahreseinkauf', 'Notiz'];

    public const EXAMPLES = [
        ['BEISPIEL – Metallwerk Mustermann GmbH', 'Italien', 'Mailand', 'Metalle (Stahl, Nichteisen)', 'Stahlteile', 'hoch', 'ja', 40, 14, 480000, 'Rahmenvertrag bis 2027'],
        ['BEISPIEL – Textil Beispiel Ltd.', 'Bangladesch', 'Dhaka', 'Textilien und Bekleidung', 'Stoffe', 'mittel', 'nein', 10, 60, 120000, ''],
        ['BEISPIEL – Verpackung Muster AG', 'Österreich', 'Graz', 'Verpackung', 'Kartonagen', 'niedrig', '', '', '', '', ''],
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
            'Land: Ländername auf Deutsch oder Englisch (z. B. Italien, Italy) oder das Kürzel (z. B. IT). Im Excel per Dropdown wählbar; alle Länder stehen im Blatt „Listen“.',
            'Ort: Stadt oder Region des Standorts (optional, höchstens 80 Zeichen).',
            'Warengruppe (optional): im Excel per Dropdown wählen – die Liste steht im Blatt „Listen“. Das erleichtert Auswertungen nach Warengruppe.',
            'Produkt (optional): was genau geliefert wird, z. B. Stahlteile (höchstens 120 Zeichen).',
            'Wichtigkeit: per Dropdown hoch, mittel oder niedrig (leer = mittel).',
            'Ersatz: per Dropdown ja oder nein – ist ein Ersatzlieferant vorhanden? (leer = nein)',
            'Einkaufsanteil (optional): Anteil dieses Lieferanten an Ihrem Einkauf in Prozent, 0 bis 100. Ab '.config('supplierradar_methodik.share_high').' % rechnen wir die Wichtigkeit eine Stufe höher (steht dann dabei).',
            'Jahreseinkauf (optional): was Sie im Jahr bei diesem Lieferanten einkaufen, in Euro als ganze Zahl (z. B. 250000). Daraus zeigen wir, wie viel Einkaufsvolumen auf Lieferanten mit erhöhter Lage entfällt. Nur für Sie sichtbar.',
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
        $opt->setColumnWidth(16, 3, 6, 7, 8, 9);
        $opt->setColumnWidth(30, 4);
        $opt->setColumnWidth(24, 5);
        $opt->setColumnWidth(30, 10);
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
        $w->addNewSheetAndMakeItCurrent()->setName('Listen');
        $w->addRow(Row::fromValues(['Land (deutsch)', 'Kürzel', 'Land (englisch)', 'Warengruppe'], (new Style)->setFontBold()));
        $en = array_flip(config('supplier.quake_names'));
        $countries = config('supplier.countries');
        $cats = array_values(SupplierCategories::all());
        $isos = array_keys($countries);
        $n = max(count($countries), count($cats));
        for ($i = 0; $i < $n; $i++) {
            $iso = $isos[$i] ?? null;
            $w->addRow(Row::fromValues([$iso ? $countries[$iso] : '', $iso ?? '', $iso ? ($en[$iso] ?? '') : '', $cats[$i] ?? '']));
        }
        $w->close();

        // Dropdowns und Zahlenprüfung im Blatt „Lieferanten“ (Blatt 1), damit keine Tippfehler entstehen.
        $last = (int) config('supplier.import.max_rows') + 1;
        XlsxValidation::apply($path, 1, [
            ['sqref' => "B2:B$last", 'type' => 'list', 'formula1' => 'Listen!$A$2:$A$'.(count($countries) + 1), 'error' => 'Bitte ein Land aus der Liste wählen.', 'prompt' => 'Land aus der Liste wählen'],
            ['sqref' => "D2:D$last", 'type' => 'list', 'formula1' => 'Listen!$D$2:$D$'.(count($cats) + 1), 'error' => 'Bitte eine Warengruppe aus der Liste wählen – oder die Zelle leer lassen.', 'prompt' => 'Warengruppe aus der Liste wählen (optional)'],
            ['sqref' => "F2:F$last", 'type' => 'list', 'formula1' => '"hoch,mittel,niedrig"', 'error' => 'Bitte hoch, mittel oder niedrig wählen.', 'prompt' => 'hoch, mittel oder niedrig (leer = mittel)'],
            ['sqref' => "G2:G$last", 'type' => 'list', 'formula1' => '"ja,nein"', 'error' => 'Bitte ja oder nein wählen.', 'prompt' => 'Ersatzlieferant vorhanden? (leer = nein)'],
            ['sqref' => "H2:H$last", 'type' => 'decimal', 'formula1' => '0', 'formula2' => '100', 'error' => 'Bitte eine Zahl von 0 bis 100 eintragen (Prozent).', 'prompt' => 'Anteil am Einkauf in Prozent (optional)'],
            ['sqref' => "I2:I$last", 'type' => 'whole', 'formula1' => '0', 'formula2' => '3650', 'error' => 'Bitte ganze Tage von 0 bis 3650 eintragen.', 'prompt' => 'Lager reicht so viele Tage (optional)'],
        ]);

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
