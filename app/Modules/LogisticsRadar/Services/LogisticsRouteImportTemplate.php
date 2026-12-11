<?php

namespace App\Modules\LogisticsRadar\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/** Vorlage zum Download: Blatt „Strecken“ (Kopfzeile + Beispielzeilen mit „BEISPIEL“), „Anleitung“ und „Knoten“ (alle wählbaren Knoten je Verkehrsträger). */
class LogisticsRouteImportTemplate
{
    public const HEADER = ['Name', 'Verkehrsträger', 'Knoten', 'Wichtigkeit'];

    public const EXAMPLES = [
        ['BEISPIEL – Hamburg → Wien', 'Straße (Lkw)', 'A7; A9; A3', 'hoch'],
        ['BEISPIEL – Container Asien → Rotterdam', 'See', 'Rotterdam', 'mittel'],
        ['BEISPIEL – Luftfracht Frankfurt', 'Luft', 'Frankfurt', 'niedrig'],
    ];

    public function __construct(private LogisticsNodes $nodes) {}

    /** @return list<string> */
    public static function guide(): array
    {
        return [
            'So füllen Sie die Vorlage aus',
            '1. Löschen Sie die drei Beispielzeilen im Blatt „Strecken“ (oder lassen Sie sie stehen – Zeilen, die mit BEISPIEL beginnen, werden beim Import übersprungen).',
            '2. Tragen Sie je Strecke eine Zeile ein. Pflicht sind „Name“ und „Verkehrsträger“.',
            'Name: z. B. „Hamburg → Wien“, höchstens 80 Zeichen. Umlaute und Sonderzeichen sind erlaubt.',
            'Verkehrsträger: Straße (Lkw), Schiene, See, Binnenschiff oder Luft (auch Lkw, Seefracht, Luftfracht, Bahn werden verstanden).',
            'Knoten (optional): Was die Strecke berührt – Autobahnen, Häfen, Engstellen, Pegel oder Flughäfen. Mehrere Knoten trennen Sie mit Semikolon oder einem Zeilenumbruch (Alt+Enter). Name oder Kürzel genügt; alle gültigen Knoten stehen im Blatt „Knoten“. Knoten müssen zum Verkehrsträger passen (Autobahnen nur bei Straße, Häfen nur bei See …). Höchstens 12 je Strecke.',
            'Wichtigkeit: hoch, mittel oder niedrig (leer = mittel).',
            '3. Speichern Sie die Datei als Excel (.xlsx) und laden Sie sie unter „Meine Routen“ hoch. Sie sehen zuerst eine Vorschau – erst nach Ihrer Bestätigung wird importiert.',
            'Gut zu wissen: Höchstens '.config('logistics.import.max_rows').' Strecken je Datei, Dateigröße bis 2 MB. Fehler nennen Zeile und Spalte; die übrigen Zeilen können Sie trotzdem importieren. Bereits vorhandene Strecken (gleicher Name und Verkehrsträger) werden übersprungen – Sie können die korrigierte Datei also gefahrlos nochmals hochladen.',
            'Ohne Knoten zählt nur die Lage des Verkehrsträgers. Für die Schiene gibt es noch keine Knoten (Datenlücke).',
        ];
    }

    public function xlsx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'vorlage').'.xlsx';
        $opt = new Options;
        $opt->setColumnWidth(40, 1);
        $opt->setColumnWidth(20, 2);
        $opt->setColumnWidth(40, 3);
        $opt->setColumnWidth(16, 4);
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
        $w->addNewSheetAndMakeItCurrent()->setName('Knoten');
        $w->addRow(Row::fromValues(['Verkehrsträger', 'Knoten (Name)', 'Kürzel'], (new Style)->setFontBold()));
        foreach ($this->nodes->catalog() as $mode => $items) {
            foreach ($items as $key => $label) {
                $short = preg_match('/^(road|airport):(.+)$/', $key, $m) ? $m[2] : '';
                $w->addRow(Row::fromValues([config("logisticsradar_methodik.modes.$mode.name"), $label, $short]));
            }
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
