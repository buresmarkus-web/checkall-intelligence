<?php

namespace App\Modules\SupplierRadar\Services;

use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Liest eine Lieferantenliste (Excel .xlsx oder CSV) und prüft sie Zeile für Zeile. Schreibt nichts in die Datenbank.
 * Nie eine Ausnahme nach außen: Ist die Datei unbrauchbar, steht ein verständlicher Satz in „fatal“; Zeilenprobleme stehen in „issues“
 * (Zeile, Spalte, Wert, Hinweis, was zu tun ist). Fehlerhafte Zeilen werden nicht übernommen, der Rest schon (der Nutzer bestätigt vorher).
 */
class SupplierImport
{
    /** Spaltenüberschriften (normalisiert) => Feld. */
    private const HEADERS = [
        'name' => ['name', 'lieferant', 'lieferantenname', 'firma', 'firmenname', 'unternehmen', 'supplier', 'suppliername', 'company', 'vendor'],
        'country' => ['land', 'country', 'staat', 'laendercode', 'landcode', 'iso'],
        'place' => ['ort', 'region', 'stadt', 'standort', 'place', 'city', 'location', 'ortregion'],
        'goods' => ['ware', 'waren', 'produkt', 'produkte', 'lieferung', 'wasistgeliefert', 'waswirdgeliefert', 'goods', 'product', 'material'],
        'importance' => ['wichtigkeit', 'bedeutung', 'prioritaet', 'wichtig', 'importance', 'priority', 'kritikalitaet'],
        'replacement' => ['ersatz', 'ersatzlieferant', 'ersatzvorhanden', 'alternative', 'backup', 'replacement', 'alternativlieferant'],
        'note' => ['notiz', 'bemerkung', 'anmerkung', 'kommentar', 'note', 'notes', 'comment'],
    ];

    private const LABEL = ['name' => 'Name', 'country' => 'Land', 'place' => 'Ort', 'goods' => 'Ware', 'importance' => 'Wichtigkeit', 'replacement' => 'Ersatz', 'note' => 'Notiz'];

    private const MAX = ['name' => 80, 'place' => 80, 'goods' => 120, 'note' => 500];

    private const IMPORTANCE = ['hoch' => 'high', 'high' => 'high', 'wichtig' => 'high', 'kritisch' => 'high', 'h' => 'high', '3' => 'high',
        'mittel' => 'mid', 'mid' => 'mid', 'medium' => 'mid', 'normal' => 'mid', 'm' => 'mid', '2' => 'mid',
        'niedrig' => 'low', 'low' => 'low', 'gering' => 'low', 'klein' => 'low', 'n' => 'low', '1' => 'low'];

    private const YES = ['ja', 'j', 'yes', 'y', 'true', 'wahr', 'x', '1', 'vorhanden', 'ok'];

    private const NO = ['nein', 'n', 'no', 'false', 'falsch', '0', '-', 'keiner', 'keine', 'nicht'];

    /** @var array<string,string>|null normalisierter Name => ISO2 */
    private ?array $countryMap = null;

    /**
     * @param  list<string>  $existing  bereits vorhandene Lieferanten des Nutzers als „name-normalisiert|ISO“
     * @return array{fatal:?string,rows:list<array>,issues:list<array>,skipped_examples:int,ignored:list<string>,data_rows:int}
     */
    public function parse(string $path, string $extension, array $existing = []): array
    {
        $out = ['fatal' => null, 'rows' => [], 'issues' => [], 'skipped_examples' => 0, 'ignored' => [], 'data_rows' => 0];
        try {
            $raw = $this->read($path, strtolower($extension), $out);
            if ($out['fatal'] !== null) {
                return $out;
            }
            $this->interpret($raw, $existing, $out);
        } catch (Throwable $e) {
            report($e);   // für uns im Protokoll; der Kunde bekommt einen verständlichen Satz
            $out['rows'] = [];
            $out['fatal'] = 'Die Datei konnte nicht gelesen werden. Bitte öffnen Sie sie in Excel, speichern Sie sie als „Excel-Arbeitsmappe (.xlsx)“ und laden Sie sie erneut hoch – oder laden Sie unsere Vorlage herunter.';
        }

        return $out;
    }

    /** @return array<int,list<string>> Zeilennummer (wie in Excel) => Zellen als bereinigte Texte */
    private function read(string $path, string $ext, array &$out): array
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
                if ($this->norm($sheet->getName()) === 'lieferanten') {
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
    private function clean(string $s): string
    {
        if (! mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
        }
        $s = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}\x{00AD}]/u', '', $s) ?? '';
        $s = preg_replace('/[\p{Zs}\t\r\n\x{2028}\x{2029}]+/u', ' ', $s) ?? '';
        $s = preg_replace('/[\p{Cc}\p{Cf}\p{Cs}\p{Co}]/u', '', $s) ?? '';

        return trim($s);
    }

    /** Vergleichsform: klein, Umlaute/ß aufgelöst, nur Buchstaben und Ziffern. */
    private function norm(string $s): string
    {
        $s = mb_strtolower($this->clean($s));
        $s = strtr($s, ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'ó' => 'o', 'ô' => 'o', 'í' => 'i', 'ç' => 'c', 'ñ' => 'n', 'ú' => 'u', 'ł' => 'l', 'ø' => 'o', 'å' => 'a']);
        $s = preg_replace('/[^a-z0-9]+/', '', $s) ?? '';

        return str_replace(['ae', 'oe', 'ue'], ['a', 'o', 'u'], $s);   // „Oesterreich“, „Österreich“ und „Osterreich“ sind dasselbe
    }

    /** @param array<int,list<string>> $raw */
    private function interpret(array $raw, array $existing, array &$out): void
    {
        // Kopfzeile suchen (Titelzeilen darüber sind erlaubt)
        $map = [];
        $headerRow = null;
        foreach ($raw as $n => $cells) {
            if ($n > 25) {
                break;
            }
            $found = [];
            foreach ($cells as $i => $text) {
                foreach (self::HEADERS as $field => $aliases) {
                    if (! isset($found[$field]) && $text !== '' && in_array($this->norm($text), $aliases, true)) {
                        $found[$field] = $i;
                    }
                }
            }
            if (isset($found['name']) && isset($found['country'])) {
                [$map, $headerRow] = [$found, $n];
                break;
            }
        }
        if ($headerRow === null) {
            $firstWithText = collect($raw)->first(fn ($c) => array_filter($c, fn ($t) => $t !== ''));
            if ($firstWithText === null) {
                $out['fatal'] = 'In der Datei stehen keine Daten.';

                return;
            }
            $hasName = collect($raw)->take(25)->flatten()->contains(fn ($t) => in_array($this->norm((string) $t), self::HEADERS['name'], true));
            $hasCountry = collect($raw)->take(25)->flatten()->contains(fn ($t) => in_array($this->norm((string) $t), self::HEADERS['country'], true));
            $out['fatal'] = ! $hasCountry && $hasName
                ? 'Die Spalte „Land“ fehlt. Jede Zeile braucht den Namen des Lieferanten und sein Land – am einfachsten mit unserer Vorlage.'
                : ($hasCountry && ! $hasName
                    ? 'Die Spalte „Name“ fehlt. Jede Zeile braucht den Namen des Lieferanten und sein Land – am einfachsten mit unserer Vorlage.'
                    : 'Die Kopfzeile wurde nicht gefunden. In einer Zeile müssen die Spaltenüberschriften „Name“ und „Land“ stehen (gefunden: „'.implode('“, „', array_slice(array_filter($firstWithText), 0, 5)).'“). Am einfachsten mit unserer Vorlage.');

            return;
        }
        $known = array_flip($map);
        foreach ($raw[$headerRow] as $i => $text) {
            if ($text !== '' && ! isset($known[$i])) {
                $out['ignored'][] = $text;
            }
        }

        $seen = array_flip($existing);
        $max = (int) config('supplier.import.max_rows');
        foreach ($raw as $n => $cells) {
            if ($n <= $headerRow) {
                continue;
            }
            $val = fn (string $f) => isset($map[$f]) ? ($cells[$map[$f]] ?? '') : '';
            if (implode('', $cells) === '') {
                continue;   // leere Zeile
            }
            if (str_starts_with($this->norm($val('name')), 'beispiel')) {
                $out['skipped_examples']++;

                continue;
            }
            if (++$out['data_rows'] > $max) {
                $out['fatal'] = 'Die Datei hat mehr als '.$max.' Lieferanten. Bitte in mehreren Dateien mit höchstens '.$max.' Lieferanten hochladen.';
                $out['rows'] = [];

                return;
            }
            $row = $this->row($n, $val, $out);
            if ($row === null) {
                continue;
            }
            $key = $this->norm($row['name']).'|'.$row['country'];
            if (isset($seen[$key])) {
                $out['issues'][] = $this->issue($n, 'Name', $row['name'], 'warning', in_array($key, $existing, true)
                    ? '„'.$row['name'].'“ ('.config("supplier.countries.{$row['country']}").') ist bereits in Ihrer Liste und wird übersprungen.'
                    : '„'.$row['name'].'“ ('.config("supplier.countries.{$row['country']}").') steht in der Datei doppelt – die zweite Zeile wird übersprungen.');

                continue;
            }
            $seen[$key] = true;
            $out['rows'][] = $row + ['line' => $n];
        }
        if ($out['rows'] === [] && $out['issues'] === []) {
            $out['fatal'] = $out['skipped_examples'] > 0
                ? null   // nur Beispielzeilen: kein Fehler, die Vorschau erklärt es
                : 'Die Datei enthält keine Lieferanten unterhalb der Kopfzeile.';
        }
    }

    /** @return ?array<string,mixed> */
    private function row(int $n, \Closure $val, array &$out): ?array
    {
        $bad = false;
        $err = function (string $field, string $value, string $msg) use ($n, &$out, &$bad) {
            $bad = true;
            $out['issues'][] = $this->issue($n, self::LABEL[$field], $value, 'error', $msg);
        };
        $name = $val('name');
        if ($name === '') {
            $err('name', '', 'ist leer. Bitte den Namen des Lieferanten eintragen – oder die ganze Zeile löschen.');
        }
        $country = null;
        $c = $val('country');
        if ($c === '') {
            $err('country', '', 'ist leer. Bitte das Land eintragen (z. B. „Italien“ oder „IT“).');
        } else {
            $country = $this->country($c);
            if ($country === null) {
                $hint = $this->suggest($c);
                $err('country', $c, '„'.$c.'“ kennen wir nicht.'.($hint ? ' Meinten Sie „'.$hint.'“?' : '').' Erlaubt sind Ländernamen (deutsch oder englisch) oder das Kürzel (AT, DE …). Alle Länder stehen im Blatt „Länder“ der Vorlage; fehlt Ihr Land dort, ist es noch nicht auswählbar.');
            }
        }
        foreach (['name', 'place', 'goods', 'note'] as $f) {
            $len = mb_strlen($val($f));
            if ($len > self::MAX[$f]) {
                $err($f, mb_substr($val($f), 0, 30).'…', 'ist zu lang ('.$len.' Zeichen, erlaubt sind '.self::MAX[$f].'). Bitte kürzen.');
            }
        }
        $imp = 'mid';
        if ($val('importance') !== '') {
            $imp = self::IMPORTANCE[$this->norm($val('importance'))] ?? null;
            if ($imp === null) {
                $err('importance', $val('importance'), '„'.$val('importance').'“ ist nicht zulässig. Erlaubt: hoch, mittel, niedrig (leer = mittel).');
            }
        }
        $rep = false;
        if ($val('replacement') !== '') {
            $k = $this->norm($val('replacement'));
            if (in_array($k, self::YES, true)) {
                $rep = true;
            } elseif (! in_array($k, self::NO, true)) {
                $err('replacement', $val('replacement'), '„'.$val('replacement').'“ ist nicht zulässig. Bitte ja oder nein eintragen (leer = nein).');
            }
        }

        return $bad ? null : ['name' => $name, 'country' => $country, 'place' => $val('place') ?: null, 'goods' => $val('goods') ?: null, 'importance' => $imp, 'replacement' => $rep, 'note' => $val('note') ?: null];
    }

    private function issue(int $row, string $column, string $value, string $severity, string $message): array
    {
        return ['row' => $row, 'column' => $column, 'value' => $value, 'severity' => $severity, 'message' => $message];
    }

    private function countries(): array
    {
        if ($this->countryMap === null) {
            $m = [];
            foreach (config('supplier.countries') as $iso => $de) {
                $m[$this->norm($de)] = $iso;
                $m[$this->norm($iso)] = $iso;
            }
            foreach (config('supplier.quake_names') as $en => $iso) {
                if (isset(config('supplier.countries')[$iso])) {
                    $m[$this->norm($en)] ??= $iso;
                }
            }
            foreach (config('supplier.import.country_aliases') as $alias => $iso) {
                $m[$alias] ??= $iso;
            }
            $this->countryMap = $m;
        }

        return $this->countryMap;
    }

    private function country(string $text): ?string
    {
        $k = $this->norm($text);

        return $this->countries()[$k] ?? $this->countries()[preg_replace('/^(republik|kingdomof|republicof|the)|(republik)$/', '', $k)] ?? null;
    }

    /** Ähnlichster Ländername (Tippfehler), sonst null. */
    private function suggest(string $text): ?string
    {
        $k = $this->norm($text);
        if (strlen($k) < 3) {
            return null;
        }
        $best = null;
        $dist = 99;
        foreach (config('supplier.countries') as $iso => $de) {
            $d = levenshtein($k, $this->norm($de));
            if ($d < $dist) {
                [$best, $dist] = [$de, $d];
            }
        }

        return $dist <= max(1, (int) floor(strlen($k) / 4)) ? $best : null;
    }

    /** Schlüssel für den Vergleich mit vorhandenen Lieferanten. */
    public function key(string $name, string $iso): string
    {
        return $this->norm($name).'|'.$iso;
    }
}
