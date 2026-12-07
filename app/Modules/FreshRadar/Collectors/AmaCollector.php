<?php

namespace App\Modules\FreshRadar\Collectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Smalot\PdfParser\Parser;

/**
 * AMA Marktbericht Obst & Gemüse (monatliches PDF, wechselnde Adresse): Großhandelspreise Großgrünmarkt Wien (EUR/kg, exkl. USt.).
 * Ablauf: Übersichtsseite lesen → neuester PDF-Link hinter „Aktueller Marktbericht“ → PDF herunterladen → Tabelle auslesen.
 * Je Produkt/Ursprung/Kalenderwoche eine Beobachtung (Mittel aus „von“ und „bis“, sonst der einzelne Wert).
 * Wochen ohne Meldung („-“) werden nicht gespeichert (nie 0). Zeilen, deren Zahlenanzahl nicht zur Wochenzahl passt, werden verworfen.
 * Referenz (Rohpreise ≠ geglättete Jahresvergleiche), nicht im Score.
 */
class AmaCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.ama');
        $overview = $this->get($cfg['overview_url']);
        $pdfUrl = $this->latestLink($overview, $cfg['base_url']);
        if ($pdfUrl === null) {
            throw new RuntimeException('AMA: kein Marktbericht-Link auf der Übersichtsseite gefunden (Seitenaufbau geändert?)');
        }

        // Die AMA veröffentlicht etwa einmal im Monat eine neue Ausgabe. Täglich wird nur die Übersichtsseite geprüft; das PDF wird nur
        // gelesen, wenn ein neuer Link erscheint. Sonst gelten die gespeicherten Zeilen weiter (Stand = heutige Prüfung).
        $known = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'ama')->where('status', 'ok')->get()
            ->filter(fn ($o) => ($o->payload['report'] ?? null) === $pdfUrl);
        if ($known->isNotEmpty()) {
            return $known->map(fn ($o) => [
                'subject_type' => $o->subject_type, 'subject_key' => $o->subject_key, 'metric' => $o->metric, 'period' => $o->period,
                'value' => $o->value, 'payload' => $o->payload,
            ])->values()->all();
        }

        $text = $this->pdfText($this->get($pdfUrl));
        $parsed = $this->parse($text);
        if ($parsed['items'] === []) {
            throw new RuntimeException('AMA: PDF gefunden, aber keine Preistabelle auslesbar (Layout geändert?)');
        }

        $rows = [];
        foreach ($parsed['items'] as $it) {
            foreach ($it['weeks'] as $kw => $w) {
                $mean = $w['from'] !== null && $w['to'] !== null ? ($w['from'] + $w['to']) / 2 : ($w['from'] ?? $w['to']);
                if ($mean === null) {
                    continue;
                }
                $rows[] = [
                    'subject_type' => 'ama_item', 'subject_key' => $it['product'].'|'.$it['origin'], 'metric' => 'ama_price_eur_kg',
                    'period' => $parsed['year_of'][$kw].'-W'.str_pad((string) $kw, 2, '0', STR_PAD_LEFT), 'value' => round($mean, 2),
                    'payload' => ['from' => $w['from'], 'to' => $w['to'], 'unit' => $it['unit'], 'issue' => $parsed['issue'], 'report' => $pdfUrl],
                ];
            }
        }
        if ($rows === []) {
            throw new RuntimeException('AMA: Tabelle ohne einen einzigen Preis');
        }

        return $rows;
    }

    public function latestLink(string $html, string $baseUrl): ?string
    {
        $pos = strpos($html, 'Aktueller Marktbericht');
        if ($pos === false) {
            return null;
        }
        if (! preg_match('#href="(/media/[a-z0-9]+/[a-z0-9_\-.]+\.pdf)"#i', substr($html, $pos), $m)) {
            return null;
        }

        return rtrim($baseUrl, '/').$m[1];
    }

    /**
     * @return array{issue:?string,items:list<array{product:string,unit:string,origin:string,weeks:array<int,array{from:?float,to:?float}>}>,year_of:array<int,int>,discarded:int}
     */
    public function parse(string $text): array
    {
        $issue = null;
        $issueDate = null;
        if (preg_match('/Ausgabe vom\s+(\d{1,2})\.\s*([A-Za-zäöüÄÖÜ]+)\s+(\d{4})/u', $text, $m)) {
            $issue = $m[1].'. '.$m[2].' '.$m[3];
            $months = ['januar' => 1, 'jänner' => 1, 'februar' => 2, 'märz' => 3, 'april' => 4, 'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8,
                'september' => 9, 'oktober' => 10, 'november' => 11, 'dezember' => 12];
            $mo = $months[mb_strtolower($m[2])] ?? null;
            $issueDate = $mo ? Carbon::create((int) $m[3], $mo, (int) $m[1]) : null;
        }

        $start = strpos($text, 'Auswahl Großhandelspreise');
        $end = $start !== false ? strpos($text, 'GRAFIKEN ÖSTERREICH', $start) : false;
        if ($start === false || $end === false || $end <= $start) {
            return ['issue' => $issue, 'items' => [], 'year_of' => [], 'discarded' => 0];
        }

        $items = [];
        $discarded = 0;
        $weeks = [];
        $yearOf = [];
        $product = null;
        foreach (preg_split('/\r\n|\r|\n/', substr($text, $start, $end - $start)) as $line) {
            $line = trim(str_replace("\t", ' ', $line));
            if ($line === '') {
                continue;
            }
            // Kopfzeile der Wochen („KW 41 KW 42 …“) – gilt für die folgenden Zeilen bis zur nächsten Kopfzeile
            if (preg_match_all('/KW\s?(\d{1,2})/', $line, $kw) && ! preg_match('/\b(kg|Stk|Bund)\b/u', $line)) {
                $weeks = array_map('intval', $kw[1]);
                foreach ($weeks as $w) {
                    $yearOf[$w] = $this->yearFor($w, $issueDate);
                }

                continue;
            }
            if (! preg_match('/^(?<prod>.*?)\s*\b(?<unit>kg|Stk|Bund)\b\s+(?<origin>[^\d]+?)\s+(?<nums>(?:(?:\d+[.,]\d+|\d+|-)\s*)+)$/u', $line, $m) || $weeks === []) {
                continue;
            }
            if (trim($m['prod']) !== '') {
                $product = trim($m['prod']);
            }
            if ($product === null) {
                continue;
            }
            $tokens = preg_split('/\s+/', trim($m['nums']));
            if (count($tokens) !== 2 * count($weeks)) {
                $discarded++;       // verrutschte Spalten: lieber verwerfen als falsch zuordnen

                continue;
            }
            $perWeek = [];
            foreach ($weeks as $i => $kwNo) {
                $perWeek[$kwNo] = ['from' => $this->num($tokens[2 * $i]), 'to' => $this->num($tokens[2 * $i + 1])];
            }
            $items[] = ['product' => $product, 'unit' => $m['unit'], 'origin' => trim($m['origin']), 'weeks' => $perWeek];
        }

        return ['issue' => $issue, 'items' => $items, 'year_of' => $yearOf, 'discarded' => $discarded];
    }

    /** Eine Kalenderwoche gehört zum Jahr der Ausgabe, außer sie liegt weit nach der Ausgabewoche (dann Vorjahr, z. B. KW 52 in einer Januar-Ausgabe). */
    private function yearFor(int $kw, ?Carbon $issue): int
    {
        if ($issue === null) {
            return (int) now()->year;
        }

        return $kw > $issue->isoWeek + 4 ? $issue->year - 1 : $issue->year;
    }

    private function num(string $t): ?float
    {
        return $t === '-' ? null : (float) str_replace(',', '.', $t);
    }

    private function pdfText(string $binary): string
    {
        try {
            $pdf = (new Parser)->parseContent($binary);
            $text = '';
            foreach ($pdf->getPages() as $page) {
                $text .= $page->getText()."\n";
            }
        } catch (\Throwable $e) {
            throw new RuntimeException('AMA: PDF nicht lesbar ('.$e->getMessage().')');
        }

        return $text;
    }

    private function get(string $url): string
    {
        $r = Http::timeout(60)->retry(2, 2000, throw: false)
            ->withUserAgent('Mozilla/5.0 (compatible; CHECKALL-Intelligence)')->get($url);
        if (! $r->successful()) {
            throw new RuntimeException('AMA: HTTP '.$r->status().' bei '.basename(parse_url($url, PHP_URL_PATH)));
        }

        return $r->body();
    }
}
