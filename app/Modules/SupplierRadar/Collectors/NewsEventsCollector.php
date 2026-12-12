<?php

namespace App\Modules\SupplierRadar\Collectors;

use App\Modules\FreshRadar\Collectors\Collector;
use App\Modules\SupplierRadar\Models\Supplier;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Nachrichten-Hinweise je Land (GDELT DOC 2.0): Schlagzeilen der letzten Tage zu Streik, Brand, Unfall, Überschwemmung, Insolvenz.
 * Abgefragt werden NUR Länder, in denen irgendein Konto Lieferanten hat – und nur mit dem Ländernamen (nie Lieferanten-, Firmen- oder Ortsnamen).
 * Die Quelle kann nicht nach dem Ort des Ereignisses filtern; deshalb zählt nur, wenn die Schlagzeile das Land selbst nennt.
 * Reine Hinweise: ungeprüft, ohne Einfluss auf die Lage. Scheitert ein Land, steht eine Datenlücke – nie „keine Meldungen“.
 */
class NewsEventsCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('supplier.news');
        $isos = Supplier::query()->selectRaw('country, count(*) as n')->groupBy('country')->orderByDesc('n')->limit((int) $cfg['max_countries'])->pluck('country')->all();
        if ($isos === []) {
            return [];
        }
        $en = array_flip(config('supplier.quake_names'));
        $themes = implode(' OR ', array_map(fn ($t) => 'theme:'.$t, $cfg['themes']));
        $rows = [];
        $failed = 0;
        foreach ($isos as $i => $iso) {
            $i > 0 && $this->pause((int) $cfg['pause_seconds']);
            $nameEn = $en[$iso] ?? null;
            $base = ['subject_type' => 'country', 'subject_key' => $iso, 'metric' => 'news_events', 'period' => 'week'];
            if ($nameEn === null) {
                continue;
            }
            try {
                $items = $this->fetch($nameEn, config("supplier.countries.$iso", $nameEn), $themes, $cfg);
                $rows[] = $base + ['value' => count($items), 'status' => 'ok', 'valid_until' => now()->addHours(30), 'payload' => ['items' => $items]];
            } catch (\Throwable $e) {
                $failed++;
                $rows[] = $base + ['value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage(), 'valid_until' => now()->addHours(30)];
            }
        }
        if ($failed === count($rows) && $rows !== []) {
            throw new RuntimeException('GDELT: kein Land konnte abgerufen werden ('.$rows[0]['gap_reason'].')');
        }

        return $rows;
    }

    private function pause(int $s): void
    {
        $s > 0 && sleep($s);
    }

    /** @return list<array{title:string,url:string,domain:string,date:?string,lang:string}> */
    private function fetch(string $nameEn, string $nameDe, string $themes, array $cfg): array
    {
        $params = ['query' => '"'.$nameEn.'" ('.$themes.')', 'mode' => 'artlist', 'format' => 'json', 'maxrecords' => 40, 'timespan' => $cfg['timespan'], 'sort' => 'hybridrel'];
        // Der Dienst antwortet oft langsam oder gar nicht (Verbindungs-Zeitüberschreitung, Abfragegrenze 429): großzügige Zeiten, einmal nach Pause erneut.
        $get = fn () => Http::connectTimeout(25)->timeout(45)->withHeaders(['User-Agent' => 'CHECKALL-Intelligence'])->get(config('freshradar.sources.gdelt_news.url'), $params);
        try {
            $r = $get();
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $this->pause(max(1, (int) $cfg['pause_seconds']) * 2);
            $r = $get();
        }
        if ($r->status() === 429) {   // Abfragegrenze: einmal nach langer Pause erneut (die Quelle erlaubt offiziell nur eine Anfrage je 5 Sekunden und sperrt bei Überschreitung länger)
            $this->pause(max(1, (int) $cfg['pause_seconds']) * 3);
            $r = $get();
        }
        if (! $r->successful()) {
            throw new RuntimeException('HTTP '.$r->status());
        }
        $body = trim($r->body());
        if ($body === '' || $body === '{}') {
            return [];   // keine Treffer
        }
        $json = json_decode($body, true);
        if (! is_array($json)) {
            throw new RuntimeException('unerwartete Antwort');
        }
        $out = [];
        $seen = [];
        $needles = [mb_strtolower($nameEn), mb_strtolower($nameDe)];
        foreach ($json['articles'] ?? [] as $a) {
            $title = trim(preg_replace('/[\p{Cc}\p{Cf}\s]+/u', ' ', (string) ($a['title'] ?? '')) ?? '');
            $url = (string) ($a['url'] ?? '');
            if ($title === '' || ! preg_match('#^https?://#i', $url) || ! array_filter($needles, fn ($n) => str_contains(mb_strtolower($title), $n))) {
                continue;
            }
            $key = mb_strtolower($title);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $d = \DateTime::createFromFormat('Ymd\THis\Z', (string) ($a['seendate'] ?? ''), new \DateTimeZone('UTC'));
            $out[] = ['title' => mb_substr($title, 0, 200), 'url' => mb_substr($url, 0, 500), 'domain' => mb_substr((string) ($a['domain'] ?? parse_url($url, PHP_URL_HOST)), 0, 80), 'date' => $d ? $d->format('c') : null, 'lang' => mb_substr((string) ($a['language'] ?? ''), 0, 20)];
            if (count($out) >= (int) $cfg['max_items']) {
                break;
            }
        }

        return $out;
    }
}
