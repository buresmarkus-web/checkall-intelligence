<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Support\CountryLookup;
use App\Support\TableReader;
use Throwable;

/**
 * Liest eine Streckenliste (Excel .xlsx oder CSV) und prüft sie Zeile für Zeile; schreibt nichts in die Datenbank.
 * Nie eine Ausnahme nach außen: unbrauchbare Datei = ein verständlicher Satz in „fatal“, Zeilenprobleme in „issues“ (Zeile, Spalte, Wert, Hinweis).
 * Stationen (Autobahnen, Häfen, Pegel, Flughäfen) werden über Namen oder Kürzel gefunden; mehrere Stationen in einer Zelle, getrennt durch ; | , oder Zeilenumbruch.
 */
class LogisticsRouteImport
{
    private const HEADERS = [
        'name' => ['name', 'strecke', 'streckenname', 'route', 'bezeichnung', 'routenname'],
        'mode' => ['verkehrstraeger', 'verkehrsmittel', 'transportart', 'modus', 'mode', 'art', 'transportmittel', 'verkehrsart'],
        'from_country' => ['vonland', 'startland', 'abgangsland', 'herkunftsland', 'ursprungsland', 'fromcountry', 'vonstaat'],
        'from_place' => ['vonort', 'startort', 'abgangsort', 'herkunftsort', 'fromplace', 'vonstadt'],
        'to_country' => ['nachland', 'zielland', 'bestimmungsland', 'tocountry', 'nachstaat'],
        'to_place' => ['nachort', 'zielort', 'bestimmungsort', 'toplace', 'nachstadt'],
        'nodes' => ['knoten', 'stationen', 'punkte', 'via', 'ueber', 'wegpunkte', 'autobahnen', 'haefen', 'flughaefen', 'pegel', 'nodes'],
        'importance' => ['wichtigkeit', 'bedeutung', 'prioritaet', 'wichtig', 'importance', 'priority', 'kritikalitaet'],
    ];

    private const LABEL = ['name' => 'Name', 'mode' => 'Verkehrsträger', 'from_country' => 'Von Land', 'from_place' => 'Von Ort', 'to_country' => 'Nach Land', 'to_place' => 'Nach Ort', 'nodes' => 'Station', 'importance' => 'Wichtigkeit'];

    public const MODE_SHORT = ['strasse' => 'Straße', 'schiene' => 'Schiene', 'see' => 'See', 'binnen' => 'Binnenschiff', 'luft' => 'Luft'];

    private const MODE_SYNONYMS = [
        'strasse' => ['lkw', 'strasse', 'strassenlkw', 'road', 'truck', 'auto', 'strassenverkehr', 'lastwagen'],
        'schiene' => ['schiene', 'bahn', 'rail', 'zug', 'eisenbahn', 'gueterzug'],
        'see' => ['see', 'seefracht', 'schiff', 'seeschiff', 'ship', 'sea', 'ocean', 'container', 'seeverkehr', 'hochseeschiff'],
        'binnen' => ['binnenschiff', 'binnenschifffahrt', 'binnen', 'fluss', 'binnenwasserstrasse', 'inland', 'flussschiff'],
        'luft' => ['luft', 'luftfracht', 'flug', 'air', 'flugzeug', 'airfreight', 'flugfracht'],
    ];

    private const IMPORTANCE = ['hoch' => 'high', 'high' => 'high', 'wichtig' => 'high', 'kritisch' => 'high', '3' => 'high', 'mittel' => 'mid', 'mid' => 'mid', 'medium' => 'mid', 'normal' => 'mid', '2' => 'mid', 'niedrig' => 'low', 'low' => 'low', 'gering' => 'low', 'klein' => 'low', '1' => 'low'];

    public function __construct(private LogisticsNodes $nodes) {}

    private ?array $catalog = null;

    private function reader(): TableReader
    {
        return new TableReader('|', 'strecken');
    }

    public function norm(string $s): string
    {
        return $this->reader()->norm($s);
    }

    /** Schlüssel für den Vergleich mit vorhandenen Strecken. */
    public function key(string $name, string $mode): string
    {
        return $this->norm($name).'|'.$mode;
    }

    /**
     * @param  list<string>  $existing  vorhandene Strecken des Nutzers als „name-normalisiert|verkehrsträger“
     * @return array{fatal:?string,rows:list<array>,issues:list<array>,skipped_examples:int,ignored:list<string>,data_rows:int}
     */
    public function parse(string $path, string $extension, array $existing = []): array
    {
        $out = ['fatal' => null, 'rows' => [], 'issues' => [], 'skipped_examples' => 0, 'ignored' => [], 'data_rows' => 0];
        try {
            $raw = $this->reader()->read($path, strtolower($extension), $out);
            if ($out['fatal'] !== null) {
                return $out;
            }
            $this->interpret($raw, $existing, $out);
        } catch (Throwable $e) {
            report($e);
            $out['rows'] = [];
            $out['fatal'] = 'Die Datei konnte nicht gelesen werden. Bitte öffnen Sie sie in Excel, speichern Sie sie als „Excel-Arbeitsmappe (.xlsx)“ und laden Sie sie erneut hoch – oder laden Sie unsere Vorlage herunter.';
        }

        return $out;
    }

    /** @param array<int,list<string>> $raw */
    private function interpret(array $raw, array $existing, array &$out): void
    {
        $map = [];
        $nodeCols = [];   // Spaltenindex => Nummer („Knoten 1“ …)
        $headerRow = null;
        $required = ['mode', 'from_country', 'to_country'];
        foreach ($raw as $n => $cells) {
            if ($n > 25) {
                break;
            }
            $found = [];
            $cols = [];
            foreach ($cells as $i => $text) {
                if ($text === '') {
                    continue;
                }
                $k = $this->norm($text);
                if (preg_match('/^(?:knoten|station)(\d{1,2})$/', $k, $m)) {
                    $cols[$i] = (int) $m[1];

                    continue;
                }
                foreach (self::HEADERS as $field => $_) {
                    if (! isset($found[$field]) && in_array($k, $this->aliases($field), true) && ! in_array($i, $found, true)) {
                        $found[$field] = $i;
                    }
                }
            }
            if (count(array_intersect_key($found, array_flip(['name', 'mode', 'from_country', 'to_country']))) >= 2) {
                [$map, $nodeCols, $headerRow] = [$found, $cols, $n];
                break;
            }
        }
        if ($headerRow === null) {
            $first = collect($raw)->first(fn ($c) => array_filter($c, fn ($t) => $t !== ''));
            $out['fatal'] = $first === null
                ? 'In der Datei stehen keine Daten.'
                : 'Die Kopfzeile wurde nicht gefunden. In einer Zeile müssen die Spaltenüberschriften „Verkehrsträger“, „Von Land“ und „Nach Land“ stehen (gefunden: „'.implode('“, „', array_slice(array_filter($first), 0, 5)).'“). Am einfachsten mit unserer Vorlage.';

            return;
        }
        $missing = array_filter($required, fn ($f) => ! isset($map[$f]));
        if ($missing) {
            $out['fatal'] = 'Es fehlen die Spalten „'.implode('“, „', array_map(fn ($f) => self::LABEL[$f], $missing)).'“. Jede Strecke braucht Verkehrsträger, Von Land und Nach Land – am einfachsten mit unserer aktuellen Vorlage.';

            return;
        }
        $known = array_flip($map) + array_flip(array_keys($nodeCols));
        foreach ($raw[$headerRow] as $i => $text) {
            if ($text !== '' && ! isset($known[$i])) {
                $out['ignored'][] = $text;
            }
        }
        ksort($nodeCols);
        $seen = array_flip($existing);
        $max = (int) config('logistics.import.max_rows');
        foreach ($raw as $n => $cells) {
            if ($n <= $headerRow || implode('', $cells) === '') {
                continue;
            }
            $val = fn (string $f) => isset($map[$f]) ? trim((string) ($cells[$map[$f]] ?? ''), ' |') : '';
            if (str_starts_with($this->norm($val('name')), 'beispiel')) {
                $out['skipped_examples']++;

                continue;
            }
            if (++$out['data_rows'] > $max) {
                $out['fatal'] = 'Die Datei hat mehr als '.$max.' Strecken. Bitte in mehreren Dateien mit höchstens '.$max.' Strecken hochladen.';
                $out['rows'] = [];

                return;
            }
            $nodeCells = [];
            foreach ($nodeCols as $i => $num) {
                $nodeCells[] = ['Station '.$num, trim((string) ($cells[$i] ?? ''), ' |')];
            }
            $row = $this->row($n, $val, $nodeCells, $out);
            if ($row === null) {
                continue;
            }
            $key = $this->key($row['name'], $row['mode']);
            if (isset($seen[$key])) {
                $label = config("logisticsradar_methodik.modes.{$row['mode']}.name");
                $out['issues'][] = $this->issue($n, 'Name', $row['name'], 'warning', in_array($key, $existing, true)
                    ? '„'.$row['name'].'“ ('.$label.') ist bereits in Ihrer Liste und wird übersprungen.'
                    : '„'.$row['name'].'“ ('.$label.') steht in der Datei doppelt – die zweite Zeile wird übersprungen.');

                continue;
            }
            $seen[$key] = true;
            $out['rows'][] = $row + ['line' => $n];
        }
        if ($out['rows'] === [] && $out['issues'] === [] && $out['skipped_examples'] === 0) {
            $out['fatal'] = 'Die Datei enthält keine Strecken unterhalb der Kopfzeile.';
        }
    }

    /** @param list<array{0:string,1:string}> $nodeCells  [Spaltenname, Text] je „Station n“-Spalte; @return ?array<string,mixed> */
    private function row(int $n, \Closure $val, array $nodeCells, array &$out): ?array
    {
        $bad = false;
        $err = function (string $label, string $value, string $msg) use ($n, &$out, &$bad) {
            $bad = true;
            $out['issues'][] = $this->issue($n, $label, $value, 'error', $msg);
        };
        $names = implode(', ', array_map(fn ($x) => $x['name'], config('logisticsradar_methodik.modes')));
        $mode = null;
        if ($val('mode') === '') {
            $err('Verkehrsträger', '', 'ist leer. Erlaubt: '.$names.'.');
        } else {
            $mode = $this->mode($val('mode'));
            if ($mode === null) {
                $err('Verkehrsträger', $val('mode'), '„'.$val('mode').'“ kennen wir nicht. Erlaubt: '.$names.' (auch Lkw, Seefracht, Luftfracht, Bahn …).');
            }
        }
        $ends = [];
        foreach (['from' => 'Von', 'to' => 'Nach'] as $f => $label) {
            $c = $val($f.'_country');
            $iso = null;
            if ($c === '') {
                $err($label.' Land', '', 'ist leer. Bitte das Land wählen (im Excel per Dropdown, z. B. „Deutschland“ oder „DE“).');
            } else {
                $iso = (new CountryLookup)->find($c);
                if ($iso === null) {
                    $hint = (new CountryLookup)->suggest($c);
                    $err($label.' Land', $c, '„'.$c.'“ kennen wir nicht.'.($hint ? ' Meinten Sie „'.$hint.'“?' : '').' Erlaubt sind Ländernamen (deutsch oder englisch) oder das Kürzel. Alle Länder stehen im Blatt „Listen“ der Vorlage (im Excel als Dropdown wählbar).');
                }
            }
            $place = $val($f.'_place');
            if (mb_strlen($place) > 80) {
                $err($label.' Ort', mb_substr($place, 0, 30).'…', 'ist zu lang ('.mb_strlen($place).' Zeichen, erlaubt sind 80). Bitte kürzen.');
            }
            $ends[$f] = [$iso, $place !== '' ? $place : null];
        }
        $name = $val('name');
        if ($name === '' && ! $bad) {
            $name = $this->compose($ends);
        } elseif (mb_strlen($name) > 80) {
            $err('Name', mb_substr($name, 0, 30).'…', 'ist zu lang ('.mb_strlen($name).' Zeichen, erlaubt sind 80). Bitte kürzen – oder die Zelle leer lassen, dann bilden wir den Namen aus Von und Nach.');
        }
        $imp = 'mid';
        if ($val('importance') !== '') {
            $imp = self::IMPORTANCE[$this->norm($val('importance'))] ?? null;
            if ($imp === null) {
                $err('Wichtigkeit', $val('importance'), '„'.$val('importance').'“ ist nicht zulässig. Erlaubt: hoch, mittel, niedrig (leer = mittel).');
            }
        }
        $cells = $nodeCells;
        if ($val('nodes') !== '') {
            foreach (array_filter(array_map('trim', preg_split('/[;|,]+/', $val('nodes')) ?: []), fn ($p) => $p !== '') as $p) {
                $cells[] = ['Station', $p];
            }
        }
        $cells = array_values(array_filter($cells, fn ($c) => $c[1] !== ''));
        $nodes = [];
        if (count($cells) > 12) {
            $err('Stationen', '', 'Es sind '.count($cells).' Stationen eingetragen – erlaubt sind höchstens 12 je Strecke.');
        } elseif ($mode !== null) {
            foreach ($cells as [$label, $text]) {
                $key = $this->node($mode, $text, $why);
                if ($key === null) {
                    $err($label, $text, $why);
                } elseif (! in_array($key, $nodes, true)) {
                    $nodes[] = $key;
                }
            }
        }

        return $bad ? null : ['name' => $name, 'mode' => $mode, 'importance' => $imp, 'nodes' => $nodes, 'from_country' => $ends['from'][0], 'from_place' => $ends['from'][1], 'to_country' => $ends['to'][0], 'to_place' => $ends['to'][1]];
    }

    /** Streckenname aus Von und Nach, z. B. „Hamburg, Deutschland → Wien, Österreich“ (höchstens 80 Zeichen). @param array{from:array,to:array} $ends */
    public static function compose(array $ends): string
    {
        $part = fn (array $e) => implode(', ', array_filter([$e[1], config("supplier.countries.{$e[0]}", $e[0])]));

        return mb_substr($part($ends['from']).' → '.$part($ends['to']), 0, 80);
    }

    private function mode(string $text): ?string
    {
        $k = $this->norm($text);
        foreach (config('logisticsradar_methodik.modes') as $mode => $m) {
            if ($k === $this->norm($m['name']) || in_array($k, self::MODE_SYNONYMS[$mode] ?? [], true)) {
                return $mode;
            }
        }

        return null;
    }

    /** Stations-Schlüssel für Namen oder Kürzel; bei Fehlschlag steht der Grund (mit Hilfe) in $why. */
    private function node(string $mode, string $text, ?string &$why = null): ?string
    {
        $catalog = $this->catalog ??= $this->nodes->catalog();
        if (preg_match('/^([^:]{2,20}):\s*(.+)$/u', $text, $pm) && ($pre = $this->mode($pm[1])) !== null) {   // „See: Hamburg“ aus der Dropdown-Liste
            if ($pre !== $mode) {
                $why = '„'.$text.'“ gehört zum Verkehrsträger '.config("logisticsradar_methodik.modes.$pre.name").' und passt nicht zum Verkehrsträger '.config("logisticsradar_methodik.modes.$mode.name").'. Bitte den Verkehrsträger ändern oder den Knoten entfernen.';

                return null;
            }
            $text = $pm[2];
        }
        $k = $this->norm($text);
        $hits = [];
        foreach ($catalog[$mode] ?? [] as $key => $label) {
            $id = $this->norm(preg_replace('/^[a-z]+:/', '', $key) ?? $key);
            $short = $this->norm(explode('|', preg_replace('/^[a-z]+:/', '', $key) ?? $key)[1] ?? '');
            $nl = $this->norm($label);
            if ($k === $nl || $k === $id || ($short !== '' && $k === $short)) {
                return $key;
            }
            if (strlen($k) >= 3 && str_contains($nl, $k)) {
                $hits[$key] = $label;
            }
        }
        if (count($hits) === 1) {
            return array_key_first($hits);
        }
        if (count($hits) > 1) {
            $why = '„'.$text.'“ ist nicht eindeutig (passt zu: '.implode(', ', array_slice($hits, 0, 4)).'). Bitte den genauen Namen aus dem Blatt „Listen“ der Vorlage verwenden.';

            return null;
        }
        foreach ($catalog as $other => $items) {
            if ($other === $mode) {
                continue;
            }
            foreach ($items as $label) {
                if ($this->norm($label) === $k) {
                    $why = '„'.$text.'“ gehört zum Verkehrsträger '.config("logisticsradar_methodik.modes.$other.name").' und passt nicht zum Verkehrsträger '.config("logisticsradar_methodik.modes.$mode.name").'. Bitte den Verkehrsträger ändern oder den Knoten entfernen.';

                    return null;
                }
            }
        }
        $best = null;
        $dist = 99;
        foreach ($catalog[$mode] ?? [] as $label) {
            $d = levenshtein($k, $this->norm($label));
            if ($d < $dist) {
                [$best, $dist] = [$label, $d];
            }
        }
        $why = '„'.$text.'“ kennen wir für '.config("logisticsradar_methodik.modes.$mode.name").' nicht.'.($best !== null && strlen($k) >= 3 && $dist <= max(1, (int) floor(strlen($k) / 4)) ? ' Meinten Sie „'.$best.'“?' : '').' Erlaubt sind die Stationen aus dem Blatt „Listen“ der Vorlage (im Excel als Dropdown wählbar).'.(($catalog[$mode] ?? []) === [] ? ' Für diesen Verkehrsträger gibt es noch keine Stationen – lassen Sie die Spalte leer.' : '');

        return null;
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
}
