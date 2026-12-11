<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Support\TableReader;
use Throwable;

/**
 * Liest eine Streckenliste (Excel .xlsx oder CSV) und prüft sie Zeile für Zeile; schreibt nichts in die Datenbank.
 * Nie eine Ausnahme nach außen: unbrauchbare Datei = ein verständlicher Satz in „fatal“, Zeilenprobleme in „issues“ (Zeile, Spalte, Wert, Hinweis).
 * Knoten (Autobahnen, Häfen, Pegel, Flughäfen) werden über Namen oder Kürzel gefunden; mehrere Knoten in einer Zelle, getrennt durch ; | , oder Zeilenumbruch.
 */
class LogisticsRouteImport
{
    private const HEADERS = [
        'name' => ['name', 'strecke', 'streckenname', 'route', 'bezeichnung', 'routenname'],
        'mode' => ['verkehrstraeger', 'verkehrsmittel', 'transportart', 'modus', 'mode', 'art', 'transportmittel', 'verkehrsart'],
        'nodes' => ['knoten', 'stationen', 'punkte', 'via', 'ueber', 'wegpunkte', 'autobahnen', 'haefen', 'flughaefen', 'pegel', 'nodes'],
        'importance' => ['wichtigkeit', 'bedeutung', 'prioritaet', 'wichtig', 'importance', 'priority', 'kritikalitaet'],
    ];

    private const LABEL = ['name' => 'Name', 'mode' => 'Verkehrsträger', 'nodes' => 'Knoten', 'importance' => 'Wichtigkeit'];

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
        $headerRow = null;
        foreach ($raw as $n => $cells) {
            if ($n > 25) {
                break;
            }
            $found = [];
            foreach ($cells as $i => $text) {
                foreach (self::HEADERS as $field => $aliases) {
                    if (! isset($found[$field]) && $text !== '' && in_array($this->norm($text), $this->aliases($field), true) && ! in_array($i, $found, true)) {
                        $found[$field] = $i;
                    }
                }
            }
            if (isset($found['name']) && isset($found['mode'])) {
                [$map, $headerRow] = [$found, $n];
                break;
            }
        }
        if ($headerRow === null) {
            $first = collect($raw)->first(fn ($c) => array_filter($c, fn ($t) => $t !== ''));
            if ($first === null) {
                $out['fatal'] = 'In der Datei stehen keine Daten.';

                return;
            }
            $texts = collect($raw)->take(25)->flatten()->map(fn ($t) => $this->norm((string) $t));
            $hasName = $texts->contains(fn ($t) => in_array($t, $this->aliases('name'), true));
            $hasMode = $texts->contains(fn ($t) => in_array($t, $this->aliases('mode'), true));
            $out['fatal'] = $hasName && ! $hasMode
                ? 'Die Spalte „Verkehrsträger“ fehlt. Jede Strecke braucht einen Namen und einen Verkehrsträger (Straße, Schiene, See, Binnenschiff, Luft) – am einfachsten mit unserer Vorlage.'
                : (! $hasName && $hasMode
                    ? 'Die Spalte „Name“ fehlt. Jede Strecke braucht einen Namen und einen Verkehrsträger – am einfachsten mit unserer Vorlage.'
                    : 'Die Kopfzeile wurde nicht gefunden. In einer Zeile müssen die Spaltenüberschriften „Name“ und „Verkehrsträger“ stehen (gefunden: „'.implode('“, „', array_slice(array_filter($first), 0, 5)).'“). Am einfachsten mit unserer Vorlage.');

            return;
        }
        $known = array_flip($map);
        foreach ($raw[$headerRow] as $i => $text) {
            if ($text !== '' && ! isset($known[$i])) {
                $out['ignored'][] = $text;
            }
        }
        $seen = array_flip($existing);
        $max = (int) config('logistics.import.max_rows');
        foreach ($raw as $n => $cells) {
            if ($n <= $headerRow || implode('', $cells) === '') {
                continue;
            }
            $val = fn (string $f) => isset($map[$f]) ? trim((string) ($cells[$map[$f]] ?? ''), " |") : '';
            if (str_starts_with($this->norm($val('name')), 'beispiel')) {
                $out['skipped_examples']++;

                continue;
            }
            if (++$out['data_rows'] > $max) {
                $out['fatal'] = 'Die Datei hat mehr als '.$max.' Strecken. Bitte in mehreren Dateien mit höchstens '.$max.' Strecken hochladen.';
                $out['rows'] = [];

                return;
            }
            $row = $this->row($n, $val, $out);
            if ($row === null) {
                continue;
            }
            $key = $this->key($row['name'], $row['mode']);
            if (isset($seen[$key])) {
                $out['issues'][] = $this->issue($n, 'Name', $row['name'], 'warning', in_array($key, $existing, true)
                    ? '„'.$row['name'].'“ ('.config("logisticsradar_methodik.modes.{$row['mode']}.name").') ist bereits in Ihrer Liste und wird übersprungen.'
                    : '„'.$row['name'].'“ ('.config("logisticsradar_methodik.modes.{$row['mode']}.name").') steht in der Datei doppelt – die zweite Zeile wird übersprungen.');

                continue;
            }
            $seen[$key] = true;
            $out['rows'][] = $row + ['line' => $n];
        }
        if ($out['rows'] === [] && $out['issues'] === [] && $out['skipped_examples'] === 0) {
            $out['fatal'] = 'Die Datei enthält keine Strecken unterhalb der Kopfzeile.';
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
            $err('name', '', 'ist leer. Bitte einen Namen für die Strecke eintragen (z. B. „Hamburg → Wien“) – oder die ganze Zeile löschen.');
        } elseif (mb_strlen($name) > 80) {
            $err('name', mb_substr($name, 0, 30).'…', 'ist zu lang ('.mb_strlen($name).' Zeichen, erlaubt sind 80). Bitte kürzen.');
        }
        $mode = null;
        $m = $val('mode');
        $names = implode(', ', array_map(fn ($x) => $x['name'], config('logisticsradar_methodik.modes')));
        if ($m === '') {
            $err('mode', '', 'ist leer. Erlaubt: '.$names.'.');
        } else {
            $mode = $this->mode($m);
            if ($mode === null) {
                $err('mode', $m, '„'.$m.'“ kennen wir nicht. Erlaubt: '.$names.' (auch Lkw, Seefracht, Luftfracht, Bahn …).');
            }
        }
        $imp = 'mid';
        if ($val('importance') !== '') {
            $imp = self::IMPORTANCE[$this->norm($val('importance'))] ?? null;
            if ($imp === null) {
                $err('importance', $val('importance'), '„'.$val('importance').'“ ist nicht zulässig. Erlaubt: hoch, mittel, niedrig (leer = mittel).');
            }
        }
        $nodes = [];
        if ($val('nodes') !== '') {
            $parts = array_values(array_filter(array_map('trim', preg_split('/[;|,]+/', $val('nodes')) ?: []), fn ($p) => $p !== ''));
            if (count($parts) > 12) {
                $err('nodes', mb_substr($val('nodes'), 0, 30).'…', 'enthält '.count($parts).' Knoten – erlaubt sind höchstens 12 je Strecke.');
            } elseif ($mode !== null) {
                foreach ($parts as $p) {
                    $key = $this->node($mode, $p, $why);
                    if ($key === null) {
                        $err('nodes', $p, $why);
                    } elseif (! in_array($key, $nodes, true)) {
                        $nodes[] = $key;
                    }
                }
            }
        }

        return $bad ? null : ['name' => $name, 'mode' => $mode, 'importance' => $imp, 'nodes' => $nodes];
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

    /** Knoten-Schlüssel für Namen oder Kürzel; bei Fehlschlag steht der Grund (mit Hilfe) in $why. */
    private function node(string $mode, string $text, ?string &$why = null): ?string
    {
        $catalog = $this->catalog ??= $this->nodes->catalog();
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
            $why = '„'.$text.'“ ist nicht eindeutig (passt zu: '.implode(', ', array_slice($hits, 0, 4)).'). Bitte den genauen Namen aus dem Blatt „Knoten“ der Vorlage verwenden.';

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
        $why = '„'.$text.'“ kennen wir für '.config("logisticsradar_methodik.modes.$mode.name").' nicht.'.($best !== null && strlen($k) >= 3 && $dist <= max(1, (int) floor(strlen($k) / 4)) ? ' Meinten Sie „'.$best.'“?' : '').' Erlaubt sind die Knoten aus dem Blatt „Knoten“ der Vorlage (Name oder Kürzel).'.(($catalog[$mode] ?? []) === [] ? ' Für diesen Verkehrsträger gibt es noch keine Knoten – lassen Sie die Spalte leer.' : '');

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
