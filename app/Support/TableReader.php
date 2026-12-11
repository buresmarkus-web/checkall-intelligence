<?php

namespace App\Support;

use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Liest eine hochgeladene Tabelle (Excel .xlsx oder CSV) zeilenweise als bereinigte Texte – gemeinsame Grundlage der Importe (Lieferanten, Strecken).
 * Prüft Dateityp und Inhalt (nicht nur die Endung), erkennt CSV-Kodierung und Trennzeichen, entfernt unsichtbare Zeichen. Schreibt nichts.
 */
class TableReader
{
    /** @param  string  $breakAs  Ersatz für Zeilenumbrüche innerhalb einer Zelle (Leerzeichen, oder ein Trennzeichen wie „|“) */
    public function __construct(private string $breakAs = ' ', private string $sheetName = 'lieferanten') {}

    /** @return array<int,list<string>> Zeilennummer (wie in Excel) => Zellen als bereinigte Texte */
    public function read(string $path, string $ext, array &$out): array
    {
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            $out['fatal'] = match ($ext) {
                'xls', 'ods', 'numbers' => 'Dieses Dateiformat (.'.$ext.') können wir nicht lesen. Bitte in Excel „Speichern unter“ → „Excel-Arbeitsmappe (.xlsx)“ wählen und diese Datei hochladen.',
                default => 'Dieses Dateiformat (.'.$ext.') wird nicht unterstützt. Bitte eine Excel-Datei (.xlsx) oder eine CSV-Datei hochladen – am einfachsten mit unserer Vorlage.',
            };

            return [];
        }
        if (! is_file($path) || filesize($path) === 0) {
            $out['fatal'] = 'Die Datei ist leer.';

            return [];
        }
        $head = (string) file_get_contents($path, false, null, 0, 4096);
        $isZip = str_starts_with($head, "PK\x03\x04");
        if ($ext === 'xlsx' && ! $isZip) {
            $out['fatal'] = str_starts_with($head, "\xD0\xCF\x11\xE0") ? 'Das ist das alte Excel-Format (.xls) mit falscher Endung. Bitte in Excel als „Excel-Arbeitsmappe (.xlsx)“ speichern.' : 'Das ist keine gültige Excel-Datei (.xlsx). Bitte die Datei in Excel öffnen und als „Excel-Arbeitsmappe (.xlsx)“ speichern oder unsere Vorlage verwenden.';

            return [];
        }
        if ($ext !== 'xlsx' && $isZip) {
            $out['fatal'] = 'Das ist eine Excel-Datei, aber mit der Endung .'.$ext.'. Bitte als „Excel-Arbeitsmappe (.xlsx)“ speichern und die Endung .xlsx lassen.';

            return [];
        }
        if ($ext !== 'xlsx' && str_contains($head, "\0") && ! str_starts_with($head, "\xFF\xFE") && ! str_starts_with($head, "\xFE\xFF")) {
            $out['fatal'] = 'Das ist keine Textdatei (CSV). Bitte als „CSV (Trennzeichen-getrennt)“ speichern oder besser unsere Excel-Vorlage verwenden.';

            return [];
        }

        $max = (int) config('supplier.import.max_rows');
        $hardStop = $max + 30;   // Platz für Titel- und Leerzeilen über der Kopfzeile
        $rows = [];
        if ($ext === 'xlsx') {
            $o = new XlsxOptions;
            $o->SHOULD_PRESERVE_EMPTY_ROWS = true;
            $reader = new XlsxReader($o);
        } else {
            $o = new CsvOptions;
            $o->SHOULD_PRESERVE_EMPTY_ROWS = true;
            [$o->FIELD_DELIMITER, $o->ENCODING] = $this->csvFormat($path, $head);
            $reader = new CsvReader($o);
        }
        $reader->open($path);
        try {
            $chosen = null;
            foreach ($reader->getSheetIterator() as $sheet) {
                if ($ext !== 'xlsx') {
                    $chosen = $sheet;
                    break;
                }
                if ($chosen === null && $sheet->isVisible()) {
                    $chosen = $sheet;   // Rückfall: erstes sichtbares Blatt
                }
                if ($this->norm($sheet->getName()) === $this->sheetName) {
                    $chosen = $sheet;
                    break;
                }
            }
            if ($chosen === null) {
                $out['fatal'] = 'Die Excel-Datei enthält kein sichtbares Tabellenblatt.';

                return [];
            }
            foreach ($chosen->getRowIterator() as $n => $row) {
                $cells = [];
                foreach ($row->getCells() as $c) {
                    $cells[] = $this->cell($c->getValue());
                }
                $rows[(int) $n] = $cells;
                if (count($rows) > $hardStop) {
                    $out['fatal'] = 'Die Datei hat mehr als '.$max.' Zeilen. Bitte in mehreren Dateien mit höchstens '.$max.' Lieferanten hochladen.';

                    return [];
                }
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /** @return array{0:string,1:string} Trennzeichen, Zeichensatz */
    private function csvFormat(string $path, string $head): array
    {
        $enc = 'UTF-8';
        if (str_starts_with($head, "\xFF\xFE")) {
            $enc = 'UTF-16LE';
        } elseif (str_starts_with($head, "\xFE\xFF")) {
            $enc = 'UTF-16BE';
        } elseif (! mb_check_encoding(substr($head, 0, 4096), 'UTF-8') && ! $this->cutUtf8($head)) {
            $enc = 'CP1252';   // Excel-Standard unter Windows
        }
        $first = strtok(str_replace("\r", "\n", $enc === 'UTF-8' ? $head : (string) @iconv($enc, 'UTF-8//IGNORE', $head)), "\n") ?: '';
        $best = ',';
        $count = -1;
        foreach ([';', ',', "\t", '|'] as $d) {
            $c = substr_count($first, $d);
            if ($c > $count) {
                [$best, $count] = [$d, $c];
            }
        }

        return [$best, $enc];
    }

    /** Ist nur das Ende des Ausschnitts mitten in einem UTF-8-Zeichen abgeschnitten? */
    private function cutUtf8(string $s): bool
    {
        return mb_check_encoding(substr($s, 0, -3), 'UTF-8');
    }

    private function cell(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('d.m.Y');
        }
        if (is_bool($v)) {
            return $v ? 'ja' : 'nein';
        }
        if (is_float($v) && $v == floor($v) && abs($v) < 1e15) {
            return (string) (int) $v;
        }

        return $this->clean((string) $v);
    }

    /** Unsichtbare Zeichen, Steuerzeichen und kaputte Kodierung entfernen; Zeilenumbrüche/Tabs zu Leerzeichen. */
    public function clean(string $s): string
    {
        if (! mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
        }
        $s = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}\x{00AD}]/u', '', $s) ?? '';
        $s = preg_replace('/[\r\n\x{2028}\x{2029}]+/u', "\x01", $s) ?? '';
        $s = preg_replace('/[\p{Zs}\t]+/u', ' ', $s) ?? '';
        $s = trim(preg_replace('/ ?\x01 ?/', $this->breakAs === ' ' ? ' ' : ' '.$this->breakAs.' ', $s) ?? '', ' ');
        $s = preg_replace('/[\p{Cc}\p{Cf}\p{Cs}\p{Co}]/u', '', $s) ?? '';

        return trim($s);
    }

    /** Vergleichsform: klein, Umlaute/ß aufgelöst, nur Buchstaben und Ziffern. */
    public function norm(string $s): string
    {
        $s = mb_strtolower($this->clean($s));
        $s = strtr($s, ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'ó' => 'o', 'ô' => 'o', 'í' => 'i', 'ç' => 'c', 'ñ' => 'n', 'ú' => 'u', 'ł' => 'l', 'ø' => 'o', 'å' => 'a']);
        $s = preg_replace('/[^a-z0-9]+/', '', $s) ?? '';

        return str_replace(['ae', 'oe', 'ue'], ['a', 'o', 'u'], $s);   // „Oesterreich“, „Österreich“ und „Osterreich“ sind dasselbe
    }
}
