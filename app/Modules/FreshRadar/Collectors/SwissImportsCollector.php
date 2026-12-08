<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Schweizer Importe nach Tarifnummer und Herkunftsland (Eidgenössisches Bundesamt für Zoll und Grenzsicherheit BAZG, offene Daten, opendata.swiss).
 * Die Schweiz ist kein EU-Land, daher gibt es sie nicht bei Eurostat Comext. Die Datei (ZIP, ca. 600 MB, nach Tarifnummer sortiert) wird als Datenstrom gelesen
 * und nach Kapitel 08 abgebrochen (Obst und Gemüse liegen in den ersten ca. 28 MB). Speicherbedarf klein, Ablage wie bei Comext (Markt CH,
 * Werte in EUR, Partner = Herkunftsländer). Unveränderte Datei (gleiche ETag) = vorhandene Werte werden erneut bestätigt, ohne neu zu laden.
 */
class SwissImportsCollector implements Collector
{
    /** Schutz: so viele komprimierte Bytes höchstens lesen (Obst/Gemüse liegen bei ca. 28 MB). */
    private const MAX_BYTES = 120 * 1024 * 1024;

    public function collect(): array
    {
        $cfg = config('freshradar.sources.ch_imports');
        $codes = Product::whereNotNull('hs_code')->distinct()->pluck('hs_code')->all();
        if ($codes === []) {
            throw new RuntimeException('Schweizer Importe: keine HS-Codes vorhanden (Stammdaten nicht importiert?)');
        }

        $etag = (string) Http::timeout(30)->retry(2, 1500, throw: false)->head($cfg['url'])->header('ETag');
        $known = Cache::get('freshradar-ch-imports-etag');
        if ($etag !== '' && $etag === $known && ($again = $this->existing()) !== []) {
            return $again;   // Datei unverändert: bestehende Werte bleiben gültig (Stand = jetzt geprüft)
        }

        $response = Http::timeout(600)->withOptions(['stream' => true])->get($cfg['url']);
        if (! $response->successful()) {
            throw new RuntimeException('Schweizer Importe: Datei nicht abrufbar (HTTP '.$response->status().')');
        }
        $rows = $this->parse($response->toPsrResponse()->getBody(), $codes);
        if ($etag !== '') {
            Cache::forever('freshradar-ch-imports-etag', $etag);
        }

        return $rows;
    }

    /** @return list<array<string,mixed>> bereits gespeicherte Werte unverändert erneut ausgeben */
    private function existing(): array
    {
        return Observation::where('source_key', 'ch_imports')->where('market', 'CH')->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))
            ->get()->map(fn ($o) => [
                'market' => 'CH', 'subject_type' => $o->subject_type, 'subject_key' => $o->subject_key, 'metric' => $o->metric, 'period' => $o->period,
                'value' => $o->value, 'status' => $o->status, 'gap_reason' => $o->gap_reason, 'payload' => $o->payload,
            ])->all();
    }

    /**
     * @param  \Psr\Http\Message\StreamInterface  $stream  ZIP-Datenstrom
     * @param  list<string>  $codes  HS6-Codes der Sorten (z. B. 080810)
     * @return list<array<string,mixed>>
     */
    public function parse($stream, array $codes): array
    {
        $want = array_flip($codes);
        $since = (int) now()->subMonths(26)->format('Ym');

        // ZIP: lokaler Dateikopf (30 Byte + Name + Zusatzfeld), danach der Deflate-Strom
        $head = $this->read($stream, 30);
        if (strlen($head) < 30 || substr($head, 0, 4) !== "PK\x03\x04") {
            throw new RuntimeException('Schweizer Importe: Datei ist keine ZIP-Datei (Aufbau geändert?)');
        }
        $h = unpack('vver/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/velen', substr($head, 4));
        if ($h['method'] !== 8) {
            throw new RuntimeException('Schweizer Importe: unerwartete ZIP-Kompression');
        }
        $this->read($stream, $h['nlen'] + $h['elen']);

        $inflate = inflate_init(ZLIB_ENCODING_RAW);
        $rest = '';
        $col = null;
        $read = 30 + $h['nlen'] + $h['elen'];
        $agg = [];   // hs6 => Monat => [wert, kg, partner => wert]
        $lastChapter = null;
        $done = false;

        while (! $done && ! $stream->eof()) {
            $chunk = $stream->read(65536);
            if ($chunk === '') {
                break;
            }
            $read += strlen($chunk);
            if ($read > self::MAX_BYTES) {
                throw new RuntimeException('Schweizer Importe: Kapitel 08 nicht gefunden (Dateiaufbau geändert?)');
            }
            $data = $rest.inflate_add($inflate, $chunk, ZLIB_NO_FLUSH);
            $lines = explode("\n", $data);
            $rest = array_pop($lines);

            foreach ($lines as $line) {
                if ($col === null) {
                    $col = $this->columns($line);

                    continue;
                }
                $f = str_contains($line, '"') ? str_getcsv(rtrim($line, "\r"), ';') : explode(';', rtrim($line, "\r"));
                $ch = $f[$col['Tarifnummer2']] ?? '';
                if ($ch !== $lastChapter) {
                    $lastChapter = $ch;
                    if (ctype_digit($ch) && (int) $ch > 8) {
                        $done = true;   // sortiert nach Tarifnummer: ab Kapitel 09 liegt nichts mehr Relevantes
                        break;
                    }
                }
                if ($ch !== '07' && $ch !== '08') {
                    continue;
                }
                $month = (int) ($f[$col['Jahr']] ?? 0) * 100 + (int) ($f[$col['Monat']] ?? 0);
                if ($month < $since || ($f[$col['Konjunkturelles_Total']] ?? '') !== 'Ja') {
                    continue;
                }
                $hs = str_replace('.', '', (string) ($f[$col['Tarifnummer6']] ?? ''));
                if (! isset($want[$hs])) {
                    continue;
                }
                $iso = strtoupper(trim((string) ($f[$col['Land_IsoAlpha2']] ?? '')));
                $eur = (float) ($f[$col['Wert_EUR']] ?? 0);
                $kg = (float) ($f[$col['Menge_kg']] ?? 0);
                if (strlen($iso) !== 2 || $eur <= 0) {
                    continue;   // keine Länderzuordnung oder kein Wert: nicht als Partner zählen
                }
                $m = sprintf('%04d-%02d', intdiv($month, 100), $month % 100);
                $a = &$agg[$hs][$m];
                $a['value'] = ($a['value'] ?? 0) + $eur;
                $a['kg'] = ($a['kg'] ?? 0) + $kg;
                $a['partners'][$iso] = ($a['partners'][$iso] ?? 0) + $eur;
                unset($a);
            }
        }
        if ($col === null) {
            throw new RuntimeException('Schweizer Importe: Datei ist leer');
        }
        if (! $done) {
            throw new RuntimeException('Schweizer Importe: Datei endete vor Kapitel 09 (Dateiaufbau geändert?)');
        }

        $rows = [];
        foreach ($codes as $hs) {
            $base = ['market' => 'CH', 'subject_type' => 'hs', 'subject_key' => $hs];
            if (empty($agg[$hs])) {
                $rows[] = $base + ['metric' => 'import_value_eur', 'period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'keine Importe für diesen HS-Code gemeldet'];

                continue;
            }
            foreach ($agg[$hs] as $m => $a) {
                arsort($a['partners']);
                $rows[] = $base + ['metric' => 'import_value_eur', 'period' => $m, 'value' => round($a['value']),
                    'payload' => ['partners' => array_map('round', $a['partners']), 'partner_count' => count($a['partners'])]];
                $rows[] = $base + ['metric' => 'import_quantity_100kg', 'period' => $m, 'value' => round($a['kg'] / 100, 1)];
            }
        }

        return $rows;
    }

    /** @return array<string,int> Spaltenname => Position; fehlende Pflichtspalte = Fehler statt Raten. */
    private function columns(string $line): array
    {
        $names = explode(';', ltrim(rtrim($line, "\r"), "\xEF\xBB\xBF"));
        $col = array_flip($names);
        foreach (['Jahr', 'Monat', 'Tarifnummer6', 'Tarifnummer2', 'Konjunkturelles_Total', 'Land_IsoAlpha2', 'Menge_kg', 'Wert_EUR'] as $need) {
            if (! isset($col[$need])) {
                throw new RuntimeException("Schweizer Importe: Spalte „{$need}“ nicht gefunden (Dateiaufbau geändert?)");
            }
        }

        return $col;
    }

    private function read($stream, int $n): string
    {
        $out = '';
        while (strlen($out) < $n && ! $stream->eof()) {
            $out .= $stream->read($n - strlen($out));
        }

        return $out;
    }
}
