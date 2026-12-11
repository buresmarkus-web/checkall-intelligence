<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Support\XlsxValidation;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Vorlage zum Download: Blatt „Strecken“ (Kopfzeile, Beispielzeilen mit „BEISPIEL“, Dropdowns), „Anleitung“ und „Listen“ (Länder, Verkehrsträger, alle wählbaren Knoten).
 * Spalten: Name (optional), Verkehrsträger, Von Land, Von Ort, Nach Land, Nach Ort, Station 1–6, Wichtigkeit.
 */
class LogisticsRouteImportTemplate
{
    public const HEADER = ['Name', 'Verkehrsträger', 'Von Land', 'Von Ort', 'Nach Land', 'Nach Ort', 'Station 1', 'Station 2', 'Station 3', 'Station 4', 'Station 5', 'Station 6', 'Wichtigkeit'];

    public const EXAMPLES = [
        ['BEISPIEL – Hamburg → Wien', 'Straße (Lkw)', 'Deutschland', 'Hamburg', 'Österreich', 'Wien', 'Straße: A7', 'Straße: A9', 'Straße: A3', '', '', '', 'hoch'],
        ['BEISPIEL – Container Asien → Rotterdam', 'See', 'China', 'Shanghai', 'Niederlande', 'Rotterdam', 'See: Rotterdam', '', '', '', '', '', 'mittel'],
        ['BEISPIEL – Luftfracht Frankfurt', 'Luft', 'USA', 'Chicago', 'Deutschland', 'Frankfurt', 'Luft: Frankfurt', '', '', '', '', '', 'niedrig'],
    ];

    public function __construct(private LogisticsNodes $nodes) {}

    /** @return list<string> */
    public static function guide(): array
    {
        return [
            'So füllen Sie die Vorlage aus',
            '1. Löschen Sie die drei Beispielzeilen im Blatt „Strecken“ (oder lassen Sie sie stehen – Zeilen, die mit BEISPIEL beginnen, werden beim Import übersprungen).',
            '2. Tragen Sie je Strecke eine Zeile ein. Pflicht sind „Verkehrsträger“, „Von Land“ und „Nach Land“. Fast alle Felder sind Dropdowns: einfach in die Zelle klicken und aus der Liste wählen – dann sind Tippfehler ausgeschlossen.',
            'Name (optional): z. B. „Hamburg → Wien“. Bleibt er leer, bilden wir ihn aus Von und Nach.',
            'Verkehrsträger: Straße (Lkw), Schiene, See, Binnenschiff oder Luft.',
            'Von Land / Nach Land: Start und Ziel der Strecke (Dropdown, Länderliste im Blatt „Listen“). Von Ort / Nach Ort (optional): Stadt oder Region, frei einzutragen.',
            'Station 1–6 (optional): Was die Strecke berührt – Autobahnen, Häfen, Engstellen, Pegel oder Flughäfen. Je Zelle eine Station aus dem Dropdown (davor steht der Verkehrsträger, z. B. „Straße: A7“). Stationen müssen zum Verkehrsträger passen. Für die Schiene gibt es noch keine Stationen (Datenlücke).',
            'Wichtigkeit: hoch, mittel oder niedrig (leer = mittel).',
            '3. Speichern Sie die Datei als Excel (.xlsx) und laden Sie sie unter „Meine Routen“ hoch. Sie sehen zuerst eine Vorschau – erst nach Ihrer Bestätigung wird importiert.',
            'Gut zu wissen: Höchstens '.config('logistics.import.max_rows').' Strecken je Datei, Dateigröße bis 2 MB. Fehler nennen Zeile und Spalte; die übrigen Zeilen können Sie trotzdem importieren. Bereits vorhandene Strecken (gleicher Name und Verkehrsträger) werden übersprungen – Sie können die korrigierte Datei also gefahrlos nochmals hochladen.',
            'Ohne Stationen zählt die Lage des Verkehrsträgers und die Lage in den Ländern von Start und Ziel.',
        ];
    }

    /** @return list<string> alle Stationen als „Verkehrsträger: Name“ */
    private function nodeList(): array
    {
        $out = [];
        foreach ($this->nodes->catalog() as $mode => $items) {
            foreach ($items as $label) {
                $out[] = LogisticsRouteImport::MODE_SHORT[$mode].': '.$label;
            }
        }

        return $out;
    }

    public function xlsx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'vorlage').'.xlsx';
        $opt = new Options;
        $opt->setColumnWidth(36, 1);
        $opt->setColumnWidth(18, 2);
        $opt->setColumnWidth(18, 3, 5);
        $opt->setColumnWidth(16, 4, 6);
        $opt->setColumnWidth(20, 7, 8, 9, 10, 11, 12);
        $opt->setColumnWidth(14, 13);
        $w = new Writer($opt);
        $w->openToFile($path);
        $w->getCurrentSheet()->setName('Strecken');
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
        $w->addRow(Row::fromValues(['Land (deutsch)', 'Kürzel', 'Land (englisch)', 'Verkehrsträger', 'Stationen'], (new Style)->setFontBold()));
        $en = array_flip(config('supplier.quake_names'));
        $countries = config('supplier.countries');
        $isos = array_keys($countries);
        $modes = array_values(array_map(fn ($m) => $m['name'], config('logisticsradar_methodik.modes')));
        $nodes = $this->nodeList();
        $n = max(count($countries), count($nodes), count($modes));
        for ($i = 0; $i < $n; $i++) {
            $iso = $isos[$i] ?? null;
            $w->addRow(Row::fromValues([$iso ? $countries[$iso] : '', $iso ?? '', $iso ? ($en[$iso] ?? '') : '', $modes[$i] ?? '', $nodes[$i] ?? '']));
        }
        $w->close();

        $last = (int) config('logistics.import.max_rows') + 1;
        $land = 'Listen!$A$2:$A$'.(count($countries) + 1);
        $knoten = 'Listen!$E$2:$E$'.max(2, count($nodes) + 1);
        $rules = [
            ['sqref' => "B2:B$last", 'type' => 'list', 'formula1' => 'Listen!$D$2:$D$'.(count($modes) + 1), 'error' => 'Bitte einen Verkehrsträger aus der Liste wählen.', 'prompt' => 'Verkehrsträger aus der Liste wählen'],
            ['sqref' => "C2:C$last", 'type' => 'list', 'formula1' => $land, 'error' => 'Bitte ein Land aus der Liste wählen.', 'prompt' => 'Startland aus der Liste wählen'],
            ['sqref' => "E2:E$last", 'type' => 'list', 'formula1' => $land, 'error' => 'Bitte ein Land aus der Liste wählen.', 'prompt' => 'Zielland aus der Liste wählen'],
            ['sqref' => "G2:L$last", 'type' => 'list', 'formula1' => $knoten, 'error' => 'Bitte eine Station aus der Liste wählen – oder die Zelle leer lassen.', 'prompt' => 'Station aus der Liste wählen (optional)'],
            ['sqref' => "M2:M$last", 'type' => 'list', 'formula1' => '"hoch,mittel,niedrig"', 'error' => 'Bitte hoch, mittel oder niedrig wählen.', 'prompt' => 'hoch, mittel oder niedrig (leer = mittel)'],
        ];
        XlsxValidation::apply($path, 1, $rules);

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
