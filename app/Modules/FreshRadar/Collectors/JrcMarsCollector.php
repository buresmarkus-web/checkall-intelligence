<?php

namespace App\Modules\FreshRadar\Collectors;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * JRC MARS Crop Monitoring Bulletin (EU-Kommission): neueste Ausgabe aus der Übersichtsseite lesen.
 * Wichtig: der NEUESTE Artikel ist der mit dem jüngsten Datum im Dateinamen, nicht der erste Link der Seite
 * (der alte Abruf nahm den ersten Link und blieb dadurch auf einer Ausgabe von September stehen).
 * Aus „Areas of concern“ werden die Absätze/Listenpunkte gespeichert; das Land wird später per Textabgleich zugeordnet.
 * Reine Gegenprüfung, nicht im Score. Seite nicht lesbar → Fehler, alte Daten bleiben.
 */
class JrcMarsCollector implements Collector
{
    public function collect(): array
    {
        $cfg = config('freshradar.sources.jrc_mars');
        $overview = $this->get($cfg['overview_url']);
        $url = $this->newestLink($overview, $cfg['base_url']);
        if ($url === null) {
            throw new RuntimeException('JRC MARS: kein Bulletin-Link auf der Übersichtsseite gefunden (Seitenaufbau geändert?)');
        }
        $article = $this->parseArticle($this->get($url), $url);
        if ($article['signals'] === []) {
            throw new RuntimeException('JRC MARS: Abschnitt „Areas of concern“ nicht gefunden (Seitenaufbau geändert?)');
        }

        return [[
            'subject_type' => 'bulletin', 'subject_key' => 'jrc_mars', 'metric' => 'areas_of_concern',
            'period' => $article['date'] ?? 'unbekannt', 'value' => count($article['signals']), 'payload' => $article,
        ]];
    }

    public function newestLink(string $html, string $baseUrl): ?string
    {
        $start = strpos($html, 'Crop monitoring in Europe</h2>');
        $end = strpos($html, 'Global outlook</h2>');
        $section = ($start !== false && $end !== false && $end > $start) ? substr($html, $start, $end - $start) : $html;
        preg_match_all('#href="(/jrc-news-and-updates/[a-z0-9_\-]*?(\d{4}-\d{2}-\d{2})_en)"#i', $section, $m, PREG_SET_ORDER);
        if ($m === []) {
            return null;
        }
        usort($m, fn ($a, $b) => strcmp($b[2], $a[2]));

        return rtrim($baseUrl, '/').$m[0][1];
    }

    /** @return array{title:?string,date:?string,url:string,summary:?string,signals:list<array{severity:?string,cause:?string,text:string}>} */
    public function parseArticle(string $html, string $url): array
    {
        $title = preg_match('#<h1[^>]*>(.*?)</h1>#is', $html, $t) ? trim(html_entity_decode(strip_tags($t[1]), ENT_QUOTES)) : null;
        $date = preg_match('#(\d{4}-\d{2}-\d{2})_en#', $url, $d) ? $d[1] : null;
        $out = ['title' => $title, 'date' => $date, 'url' => $url, 'summary' => null, 'signals' => []];

        if (preg_match('#<h2[^>]*>\s*In short[^<]*</h2>(.*?)<h2#is', $html, $s)) {
            $out['summary'] = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($s[1]), ENT_QUOTES)));
        }
        $pos = stripos($html, 'Areas of concern</h2>');
        if ($pos === false) {
            return $out;
        }
        $rest = substr($html, $pos + strlen('Areas of concern</h2>'));
        $next = stripos($rest, '<h2');
        $section = $next !== false ? substr($rest, 0, $next) : $rest;

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="w">'.$section.'</div>');
        libxml_clear_errors();
        $severity = null;
        $cause = null;
        foreach ((new DOMXPath($dom))->query('//div[@id="w"]//h3 | //div[@id="w"]//h4 | //div[@id="w"]//p | //div[@id="w"]//li') as $node) {
            $text = trim(preg_replace('/\s+/', ' ', $node->textContent));
            if ($text === '') {
                continue;
            }
            if ($node->nodeName === 'h3') {
                $severity = $text;
                $cause = null;

                continue;
            }
            if ($node->nodeName === 'h4') {
                $cause = $text;

                continue;
            }
            $out['signals'][] = ['severity' => $severity, 'cause' => $cause, 'text' => $text];
        }

        return $out;
    }

    private function get(string $url): string
    {
        $r = Http::timeout(40)->retry(2, 2000, throw: false)->withUserAgent('CHECKALL-Intelligence')->get($url);
        if (! $r->successful()) {
            throw new RuntimeException('JRC MARS: HTTP '.$r->status());
        }

        return $r->body();
    }
}
