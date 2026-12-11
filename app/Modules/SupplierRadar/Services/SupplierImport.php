<?php

namespace App\Modules\SupplierRadar\Services;

use App\Support\TableReader;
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
        'category' => ['warengruppe', 'kategorie', 'gruppe', 'category', 'materialgruppe', 'warenkategorie'],
        'goods' => ['ware', 'waren', 'produkt', 'produkte', 'lieferung', 'wasistgeliefert', 'waswirdgeliefert', 'goods', 'product', 'material'],
        'importance' => ['wichtigkeit', 'bedeutung', 'prioritaet', 'wichtig', 'importance', 'priority', 'kritikalitaet'],
        'replacement' => ['ersatz', 'ersatzlieferant', 'ersatzvorhanden', 'alternative', 'backup', 'replacement', 'alternativlieferant'],
        'share' => ['einkaufsanteil', 'anteil', 'anteilameinkauf', 'anteilprozent', 'anteilinprozent', 'share', 'einkaufsvolumenanteil'],
        'stock' => ['lagerreichweite', 'reichweite', 'lagertage', 'lagerbestand', 'lager', 'stockdays', 'reichweitetage', 'lagerreichweitetage'],
        'note' => ['notiz', 'bemerkung', 'anmerkung', 'kommentar', 'note', 'notes', 'comment'],
    ];

    private const LABEL = ['name' => 'Name', 'country' => 'Land', 'place' => 'Ort', 'goods' => 'Produkt', 'category' => 'Warengruppe', 'importance' => 'Wichtigkeit', 'replacement' => 'Ersatz', 'share' => 'Einkaufsanteil', 'stock' => 'Lagerreichweite', 'note' => 'Notiz'];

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
            $raw = (new TableReader)->read($path, strtolower($extension), $out);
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
                    if (! isset($found[$field]) && $text !== '' && in_array($this->norm($text), $this->aliases($field), true)) {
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
            $hasName = collect($raw)->take(25)->flatten()->contains(fn ($t) => in_array($this->norm((string) $t), $this->aliases('name'), true));
            $hasCountry = collect($raw)->take(25)->flatten()->contains(fn ($t) => in_array($this->norm((string) $t), $this->aliases('country'), true));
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
                $err('country', $c, '„'.$c.'“ kennen wir nicht.'.($hint ? ' Meinten Sie „'.$hint.'“?' : '').' Erlaubt sind Ländernamen (deutsch oder englisch) oder das Kürzel (AT, DE …). Alle Länder stehen im Blatt „Listen“ der Vorlage (im Excel als Dropdown wählbar); fehlt Ihr Land dort, ist es noch nicht auswählbar.');
            }
        }
        foreach (['name', 'place', 'goods', 'note'] as $f) {
            $len = mb_strlen($val($f));
            if ($len > self::MAX[$f]) {
                $err($f, mb_substr($val($f), 0, 30).'…', 'ist zu lang ('.$len.' Zeichen, erlaubt sind '.self::MAX[$f].'). Bitte kürzen.');
            }
        }
        $category = null;
        if ($val('category') !== '') {
            $category = SupplierCategories::find($val('category'));
            if ($category === null) {
                $hint = SupplierCategories::suggest($val('category'));
                $err('category', $val('category'), '„'.$val('category').'“ ist keine Warengruppe aus unserer Liste.'.($hint ? ' Meinten Sie „'.$hint.'“?' : '').' Alle Warengruppen stehen im Blatt „Listen“ der Vorlage (im Excel als Dropdown wählbar) – oder lassen Sie die Zelle leer.');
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

        $share = null;
        if ($val('share') !== '') {
            $t = str_replace(',', '.', preg_replace('/[\s%]+/u', '', $val('share')) ?? '');
            if (! preg_match('/^\d+(\.\d+)?$/', $t)) {
                $err('share', $val('share'), '„'.$val('share').'“ ist keine Zahl. Bitte den Einkaufsanteil in Prozent eintragen (z. B. 25) – oder die Zelle leer lassen.');
            } elseif ((float) $t > 100) {
                $err('share', $val('share'), '„'.$val('share').'“ liegt nicht zwischen 0 und 100. Bitte den Anteil in Prozent eintragen.');
            } else {
                $share = (int) round((float) $t);
            }
        }
        $stock = null;
        if ($val('stock') !== '') {
            $t = preg_replace('/\s*(tage|tag|days|day|d)$/iu', '', trim($val('stock'))) ?? '';
            if (! preg_match('/^\d+$/', trim($t))) {
                $err('stock', $val('stock'), '„'.$val('stock').'“ ist keine ganze Zahl. Bitte die Lagerreichweite in Tagen eintragen (z. B. 30) – oder die Zelle leer lassen.');
            } elseif ((int) $t > 3650) {
                $err('stock', $val('stock'), '„'.$val('stock').'“ ist zu groß (höchstens 3650 Tage).');
            } else {
                $stock = (int) $t;
            }
        }

        return $bad ? null : ['name' => $name, 'country' => $country, 'place' => $val('place') ?: null, 'goods' => $val('goods') ?: null, 'category' => $category, 'importance' => $imp, 'replacement' => $rep, 'share_pct' => $share, 'stock_days' => $stock, 'note' => $val('note') ?: null];
    }


    /** Spaltenüberschriften eines Feldes in Vergleichsform (Umlaute aufgelöst), damit „Priorität“ und „Prioritaet“ gleich gelten. @return list<string> */
    private function aliases(string $field): array
    {
        return $this->aliasCache[$field] ??= array_map(fn ($a) => $this->norm($a), self::HEADERS[$field]);
    }

    private array $aliasCache = [];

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

    private function norm(string $s): string
    {
        return (new TableReader)->norm($s);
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
