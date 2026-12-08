<?php

namespace App\Support;

use App\Models\PlatformSetting;
use App\Models\Translation;
use App\Modules\FreshRadar\Ai\AiGateway;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\Credentials;

/**
 * Übersetzt fertig gerenderte Kundenseiten (HTML) vom Deutschen ins Englische, wenn der Kunde Englisch gewählt hat.
 * Reihenfolge je Text: festes Wörterbuch (lang/en.json) → Übersetzungsspeicher (Datenbank) → KI (Haiku, in Gruppen, Ergebnis wird gespeichert).
 * Zahlen werden vor der Übersetzung durch Platzhalter ersetzt (so bleibt jeder Satz mit anderen Zahlen derselbe Speichereintrag) und danach im englischen Format eingesetzt.
 * Geht die KI nicht (kein Zugang, Budget erreicht, ausgeschaltet, Fehler), bleibt der Text deutsch – nie ein erfundener oder halber Text.
 * Die KI übersetzt nur vorhandene Texte; sie stellt keine neuen Aussagen auf (Regel „KI nur mit Beleg“ bleibt unberührt, Quellen/Stand/Zahlen werden nicht verändert).
 */
class Translator
{
    private const GLOSSARY = "Lage = Situation; Anfälligkeit = Vulnerability; Wichtigkeit = Importance; Handlung = Action; Datenlücke = Data gap; Einkaufschance = Buying opportunity; Beobachten = Watch; Erhöht = Elevated; Kritisch = Critical; Stabil = Stable; Unklar = Unclear; Sofort prüfen = Check now; Hohe Aufmerksamkeit = High attention; Sorte = Product; Warengruppe = Product group; Rohstoffe = Commodities; Energieträger = Energy carrier; Maßnahme = Action item; Quelle = Source; Stand = As of; Vorhersage = Forecast; Messwert = Measured value; Methodik = Methodology.";

    public function __construct(private AiGateway $gateway) {}

    public static function enabled(): bool
    {
        return PlatformSetting::get('translate_enabled') !== '0';
    }

    public static function spentToday(): float
    {
        return (float) PlatformSetting::get('translate_spend_'.now('Europe/Vienna')->format('Y-m-d'));
    }

    /** @return array{0:string,1:array<int,string>} Text mit Platzhaltern {1}… und die Original-Zahlen */
    public static function normalize(string $text): array
    {
        $nums = [];
        $tpl = preg_replace_callback('/\d{2}\.\d{2}\.\d{4}|\d{1,3}(?:\.\d{3})+(?:,\d+)?|\d+(?:,\d+)?/u', function ($m) use (&$nums) {
            $nums[] = $m[0];

            return '{'.count($nums).'}';
        }, $text);

        return [$tpl, $nums];
    }

    /** Zahlen im englischen Format: 1.234,5 → 1,234.5; 3,5 → 3.5; Datum (TT.MM.JJJJ) und ganze Zahlen bleiben. */
    public static function localizeNumber(string $n): string
    {
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $n)) {
            return $n;
        }
        if (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d+)?$/', $n)) {
            return strtr($n, '.,', ',.');
        }

        return str_replace(',', '.', $n);
    }

    public static function restore(string $tpl, array $nums): string
    {
        return preg_replace_callback('/\{(\d+)\}/', fn ($m) => isset($nums[(int) $m[1] - 1]) ? self::localizeNumber($nums[(int) $m[1] - 1]) : $m[0], $tpl);
    }

    /** Ein einzelner Text (z. B. Betreff einer Mail): Englisch nur bei englischer Sprache, sonst unverändert. */
    public static function text(string $de): string
    {
        if (app()->getLocale() !== 'en') {
            return $de;
        }
        [$tpl, $nums] = self::normalize($de);
        $en = app(self::class)->resolve([$tpl])[$tpl] ?? null;

        return $en === null ? $de : self::restore($en, $nums);
    }

    /** Fertig gerenderte Seite (Mail, PDF-Quelltext) in der aktuellen Sprache: bei Englisch übersetzt, sonst unverändert. */
    public static function page(string $html): string
    {
        return app()->getLocale() === 'en' ? app(self::class)->translateHtml($html) : $html;
    }

    /** Übersetzt die sichtbaren Texte (Textknoten und beschriftende Attribute) der Seite. Skripte und Formatvorlagen bleiben unberührt. */
    public function translateHtml(string $html): string
    {
        // Skript-/Formatvorlagenblöcke und HTML-Kommentare herausnehmen, danach wieder einsetzen
        $keep = [];
        $masked = preg_replace_callback('#<(script|style)\b.*?</\1>|<!--.*?-->#is', function ($m) use (&$keep) {
            $keep[] = $m[0];

            return '<!--K'.(count($keep) - 1).'-->';
        }, $html);

        $segments = [];   // roh => [Vorlage, Zahlen, vorn, hinten]
        $collect = function (string $raw) use (&$segments) {
            $plain = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $trim = trim(preg_replace('/\s+/u', ' ', $plain));
            if ($trim === '' || ! preg_match('/\p{L}{2}/u', $trim) && ! preg_match('/\d,\d|\d\.\d{3}/', $trim)) {
                return;
            }
            [$tpl, $nums] = self::normalize($trim);
            $segments[$raw] = [$tpl, $nums, $trim];
        };
        preg_match_all('/>([^<>]+)(?=<)/u', $masked, $nodes);
        foreach ($nodes[1] as $raw) {
            $collect($raw);
        }
        preg_match_all('/\b(?:aria-label|title|placeholder|alt|content)="([^"]*)"/u', $masked, $attrs);
        foreach ($attrs[1] as $raw) {
            if (! preg_match('/^(?:width=|#|https?:|noindex|text\/|index)/i', $raw)) {
                $collect($raw);
            }
        }
        if ($segments === []) {
            return $html;
        }

        $map = $this->resolve(array_values(array_unique(array_column($segments, 0))));
        $replace = function (string $raw) use ($segments, $map) {
            if (! isset($segments[$raw])) {
                return $raw;
            }
            [$tpl, $nums] = $segments[$raw];
            $en = $map[$tpl] ?? null;
            $out = self::restore($en ?? $tpl, $nums);   // ohne Übersetzung: deutscher Text, nur die Zahlen im englischen Format
            if ($en === null && ! preg_match('/\p{L}{2}/u', $tpl)) {
                return $this->wrapSpaces($raw, htmlspecialchars($out, ENT_QUOTES | ENT_HTML5, 'UTF-8', false));
            }

            return $en === null ? $raw : $this->wrapSpaces($raw, htmlspecialchars($out, ENT_QUOTES | ENT_HTML5, 'UTF-8', false));
        };
        $masked = preg_replace_callback('/>([^<>]+)(?=<)/u', fn ($m) => '>'.$replace($m[1]), $masked);
        $masked = preg_replace_callback('/\b(aria-label|title|placeholder|alt|content)="([^"]*)"/u', fn ($m) => $m[1].'="'.$replace($m[2]).'"', $masked);

        return preg_replace_callback('/<!--K(\d+)-->/', fn ($m) => $keep[(int) $m[1]], $masked);
    }

    private function wrapSpaces(string $raw, string $new): string
    {
        preg_match('/^(\s*)/u', $raw, $a);
        preg_match('/(\s*)$/u', $raw, $b);

        return $a[1].$new.$b[1];
    }

    /** @param list<string> $templates @return array<string,string> Vorlage → englische Vorlage (nur gefundene/übersetzte) */
    public function resolve(array $templates): array
    {
        $out = [];
        $dict = (array) (json_decode((string) @file_get_contents(lang_path('en.json')), true) ?: []);
        $values = array_flip($dict);
        $todo = [];
        foreach ($templates as $t) {
            if (! preg_match('/\p{L}{2}/u', $t)) {
                continue;
            }
            if (isset($dict[$t])) {
                $out[$t] = $dict[$t];
            } elseif (isset($values[$t])) {
                $out[$t] = $t;   // schon Englisch aus dem Wörterbuch
            } else {
                $todo[sha1($t)] = $t;
            }
        }
        if ($todo === []) {
            return $out;
        }
        foreach (Translation::whereIn('hash', array_keys($todo))->get() as $row) {
            $out[$row->de] = $row->en;
            unset($todo[$row->hash]);
        }
        if ($todo !== []) {
            $out += $this->ask($todo);
        }

        return $out;
    }

    /** @param array<string,string> $todo hash => Vorlage @return array<string,string> */
    private function ask(array $todo): array
    {
        $cfg = config('freshradar_ki.translation');
        if (! self::enabled() || Credentials::get('anthropic') === null) {
            return [];
        }
        $out = [];
        $todo = array_slice($todo, 0, (int) $cfg['max_new_per_request'], true);
        foreach (array_chunk($todo, (int) $cfg['batch'], true) as $chunk) {
            if (self::spentToday() >= (float) $cfg['daily_budget_eur']) {
                break;   // Tagesbudget erreicht: bis morgen keine neuen Übersetzungen
            }
            try {
                $out += $this->call($chunk, $cfg);
            } catch (\Throwable $e) {
                report($e);
                break;
            }
        }

        return $out;
    }

    private function call(array $chunk, array $cfg): array
    {
        $items = [];
        $ids = array_keys($chunk);
        foreach ($ids as $i => $h) {
            $items[] = ['id' => $i, 'de' => $chunk[$h]];
        }
        $tool = ['name' => 'liefere_uebersetzung', 'description' => 'Liefert die englischen Übersetzungen.', 'inputSchema' => ['type' => 'object', 'properties' => ['items' => ['type' => 'array', 'items' => ['type' => 'object',
            'properties' => ['id' => ['type' => 'integer'], 'en' => ['type' => 'string']], 'required' => ['id', 'en']]]], 'required' => ['items']]];
        $system = 'Du übersetzt Texte einer Markt- und Risikoplattform (Produkte, Rohstoffe, Energie) vom Deutschen ins Englische. Regeln: (1) Nur übersetzen, nichts hinzufügen, weglassen oder bewerten. '
            .'(2) Platzhalter wie {1}, {2} (Zahlen) unverändert und in sinnvoller Position übernehmen. (3) Eigennamen, Abkürzungen, Einheiten und Markennamen unverändert lassen (z. B. CHECKALL Intelligence, Open-Meteo, MeteoAlarm, RASFF, GDACS, PortWatch, EUR, USD, CHF, MWh). '
            .'(4) Ist ein Text bereits Englisch oder ein Eigenname, gib ihn unverändert zurück. (5) Kurz und sachlich, wie die Oberfläche einer Business-Software. (6) Einheitliche Begriffe: '.self::GLOSSARY.' '
            .'Antworte ausschließlich über das Werkzeug liefere_uebersetzung mit genau einem Eintrag je id.';
        $m = $this->gateway->create($cfg['model'], $system, [['role' => 'user', 'content' => json_encode($items, JSON_UNESCAPED_UNICODE)]], [$tool], 'low', (int) $cfg['max_tokens']);
        $this->addSpend($m->usage->inputTokens, $m->usage->outputTokens);

        $result = [];
        foreach ($m->content as $block) {
            if (($block->type ?? null) === 'tool_use') {
                $input = is_array($block->input) ? $block->input : (array) json_decode(json_encode($block->input), true);
                foreach ((array) ($input['items'] ?? []) as $it) {
                    $it = (array) $it;
                    $h = $ids[(int) ($it['id'] ?? -1)] ?? null;
                    $en = trim((string) ($it['en'] ?? ''));
                    if ($h === null || $en === '' || ! $this->placeholdersMatch($chunk[$h], $en)) {
                        continue;   // unbrauchbar (Platzhalter fehlen): nicht speichern, Text bleibt deutsch
                    }
                    Translation::updateOrCreate(['hash' => $h], ['de' => $chunk[$h], 'en' => $en]);
                    $result[$chunk[$h]] = $en;
                }
            }
        }

        return $result;
    }

    private function placeholdersMatch(string $de, string $en): bool
    {
        preg_match_all('/\{\d+\}/', $de, $a);
        preg_match_all('/\{\d+\}/', $en, $b);
        sort($a[0]);
        sort($b[0]);

        return $a[0] === $b[0];
    }

    private function addSpend(int $in, int $out): void
    {
        $p = config('freshradar_ki.prices_usd');   // Sonnet-Preise als vorsichtige Obergrenze (Haiku ist günstiger)
        $usd = $in * $p['input_per_mtok'] / 1e6 + $out * $p['output_per_mtok'] / 1e6;
        $rate = Observation::where('source_key', 'fx')->where('subject_key', 'USD')->where('metric', 'fx_rate_eur')->where('status', 'ok')->orderByDesc('period')->value('value');
        $eur = round($rate > 0 ? $usd / $rate : $usd, 4);
        PlatformSetting::put('translate_spend_'.now('Europe/Vienna')->format('Y-m-d'), (string) round(self::spentToday() + $eur, 4));
    }
}
