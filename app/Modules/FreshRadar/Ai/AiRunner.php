<?php

namespace App\Modules\FreshRadar\Ai;

use Anthropic\Messages\Message;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\Credentials;
use RuntimeException;
use Throwable;

/**
 * Führt einen KI-Lauf je Warengruppe und Funktion aus: Budget- und Abstandsprüfung, Fakten, Anfrage (mit Fortsetzung bei langen
 * Suchläufen), Belegprüfung im Code, Speicherung mit gemessenem Verbrauch. Die KI ändert nie die Lage und nie den Score.
 */
class AiRunner
{
    public function __construct(private AiGateway $gateway, private FactsBuilder $facts, private Verifier $verifier)
    {
    }

    /** @return array{status:string,message:string,run:?AiRun} status: ok | error | budget | skipped */
    public function run(string $group, string $function, bool $force = false): array
    {
        $fn = config("freshradar_ki.functions.$function") ?? throw new \InvalidArgumentException("Unbekannte Funktion: $function");
        $cfgGroup = AiGroups::get($group) ?? throw new \InvalidArgumentException("Unbekannte Warengruppe: $group");
        if (! in_array($function, AiGroups::functions($group), true)) {
            throw new \InvalidArgumentException("Funktion $function gibt es für $group nicht");
        }
        $radar = $cfgGroup['radar'];

        // Schalter im Admin: ausgeschaltet = keine Anfrage, keine Kosten (auch nicht „von Hand“).
        if (! AiSwitch::enabled($radar)) {
            return ['status' => 'skipped', 'message' => 'KI für '.AiGroups::radarName($radar).' ist ausgeschaltet (Admin → KI-Einschätzung)', 'run' => null];
        }
        if (! $force) {
            $minHours = AiGroups::minHours($group, $function);
            $last = AiRun::where('group', $group)->where('function', $function)->where('status', 'ok')->latest('started_at')->first();
            if ($last && $last->started_at->gt(now()->subHours($minHours))) {
                return ['status' => 'skipped', 'message' => "Letzter Lauf vor weniger als $minHours Stunden", 'run' => $last];
            }
            // Märkte, die kein Kunde nutzt, kosten kein Geld (Österreich läuft immer).
            if (isset($cfgGroup['market']) && ! $this->marketInUse($cfgGroup['market'])) {
                return ['status' => 'skipped', 'message' => 'Kein Kunde nutzt diesen Markt – kein KI-Lauf nötig', 'run' => null];
            }
        }
        if (Credentials::get('anthropic') === null) {
            return $this->fail($group, $function, 'error', 'Kein Anthropic-Zugang hinterlegt (Datenquellen → Zugang eintragen)');
        }
        // Nach einem echten Fehlschlag nicht sofort wieder bezahlen: 2 Stunden Pause, höchstens 3 Fehlversuche je Tag (gilt nicht für „jetzt erzeugen“ von Hand).
        if (! $force && ($wait = $this->backoff($group, $function)) !== null) {
            return ['status' => 'skipped', 'message' => $wait, 'run' => null];
        }
        $budget = (float) config("freshradar_ki.radars.$radar.budget_eur", config('freshradar_ki.daily_budget_eur'));
        if ($this->spentToday($radar) >= $budget) {
            return $this->fail($group, $function, 'budget', sprintf('Tagesbudget %s von %s € erreicht – bis morgen keine weiteren KI-Läufe', AiGroups::radarName($radar), number_format($budget, 2, ',', '.')));
        }
        $total = (float) config('freshradar_ki.daily_budget_eur');
        if ($this->spentToday() >= $total) {
            return $this->fail($group, $function, 'budget', sprintf('Gesamt-Tagesbudget von %s € erreicht – bis morgen keine weiteren KI-Läufe', number_format($total, 2, ',', '.')));
        }

        $run = AiRun::create(['group' => $group, 'function' => $function, 'model' => config('freshradar_ki.model'), 'status' => 'error', 'started_at' => now()]);
        $usage = ['in' => 0, 'out' => 0, 'search' => 0];

        try {
            $data = match ($radar) {
                'energy' => app(\App\Modules\EnergyRadar\Services\EnergyFactsBuilder::class)->forGroup($group),
                'commodity' => app(\App\Modules\CommodityRadar\Services\CommodityFactsBuilder::class)->forGroup($group),
                'logistics' => app(\App\Modules\LogisticsRadar\Services\LogisticsFactsBuilder::class)->forGroup($group),
                'supplier' => app(\App\Modules\SupplierRadar\Services\SupplierFactsBuilder::class)->forGroup($group),
                default => $this->facts->forGroup($group),
            };
            if ($data['asof'] === null) {
                throw new RuntimeException(match ($radar) {
                    'energy' => 'Noch keine Berechnung vorhanden (Energie: keine Messwerte)',
                    'commodity' => 'Noch keine Berechnung vorhanden (Rohstoffe: keine Messwerte)',
                    'logistics' => 'Noch keine Berechnung vorhanden (Logistik: keine Messwerte)',
                    'supplier' => 'Noch keine Berechnung vorhanden (Lieferanten: noch keine Lieferanten eingetragen)',
                    default => 'Noch keine Berechnung vorhanden (Obst & Gemüse → Jetzt berechnen)',
                });
            }
            [$toolName, $tool] = Prompts::tool($function);
            $tools = [$tool];
            if ($function === 'nachrichten') {
                $tools[] = ['type' => config("freshradar_ki.web_search.$radar") ?? config('freshradar_ki.web_search.default'), 'name' => 'web_search', 'maxUses' => $fn['max_uses'],
                    'userLocation' => ['type' => 'approximate', 'country' => 'AT', 'timezone' => 'Europe/Vienna']];
            }
            $shown = $function === 'nachrichten' ? $this->shownUrls($group) : [];
            $messages = [['role' => 'user', 'content' => Prompts::user($function, $data, $fn['max_items'], $shown, $radar)]];

            $found = [];
            $trace = [];
            $input = $this->converse($messages, $tools, $toolName, $fn, $usage, $found, $radar, $trace);

            $items = is_array($input['items'] ?? null) ? $input['items'] : [];
            [$ok, $dropped] = $function === 'nachrichten'
                ? $this->verifier->byUrls($items, $found, $fn['max_items'])
                : $this->verifier->byFacts($items, $data['facts'], array_keys($data['products']), $fn['max_items']);

            $run->update([
                'status' => 'ok', 'items' => $ok, 'dropped' => $dropped,
                'meta' => array_filter(['summary' => $input['summary'] ?? null, 'uncertainty' => $input['uncertainty'] ?? null, 'facts' => count($data['facts']), 'based_on' => $data['asof'], 'searched_urls' => count($found), 'trace' => $trace], fn ($v) => $v !== null),
                'message' => count($ok).' belegt, '.count($dropped).' verworfen',
            ]);
        } catch (Throwable $e) {
            $run->update(['status' => 'error', 'message' => Credentials::redact($e->getMessage())]);
        }

        $run->update([
            'input_tokens' => $usage['in'], 'output_tokens' => $usage['out'], 'web_searches' => $usage['search'],
            'cost_eur' => $this->cost($usage),
        ]);
        $run = $run->refresh();

        // „Noch keine Berechnung“: nichts angefragt, nichts bezahlt – kein Fehlschlag des Laufs (z. B. Lieferanten-Radar ohne Lieferanten).
        $noData = $run->status === 'error' && str_starts_with((string) $run->message, 'Noch keine Berechnung');

        return ['status' => $noData ? 'skipped' : $run->status, 'message' => (string) $run->message, 'run' => $run, 'nodata' => $noData];
    }

    /** Heute (Wiener Zeit) verbrauchte Euro. */
    /** Echte Fehlversuche (es wurde angefragt) – ohne „kein Zugang“ und „noch keine Berechnung“, bei denen nichts bezahlt wurde. */
    private function realFailures(string $group, string $function)
    {
        return AiRun::where('group', $group)->where('function', $function)->where('status', 'error')
            ->where('message', 'not like', 'Kein Anthropic-Zugang%')->where('message', 'not like', 'Noch keine Berechnung%');
    }

    /** @return ?string Hinweis, wenn noch pausiert wird */
    private function backoff(string $group, string $function): ?string
    {
        $last = $this->realFailures($group, $function)->latest('started_at')->first();
        if ($last && $last->started_at->gt(now()->subHours(2))) {
            return 'Letzter Versuch fehlgeschlagen – nächster Versuch frühestens um '.$last->started_at->copy()->addHours(2)->timezone('Europe/Vienna')->format('H:i').' Uhr';
        }
        $today = $this->realFailures($group, $function)->where('started_at', '>=', now('Europe/Vienna')->startOfDay()->utc())->count();
        if ($today >= 3) {
            return 'Heute schon 3 Fehlversuche – weiterer Versuch erst morgen';
        }

        return null;
    }

    /** Heute (Wiener Zeit) verbrauchte Euro – für einen Bereich ('fresh' | 'energy') oder insgesamt. */
    public function spentToday(?string $radar = null): float
    {
        $q = AiRun::where('started_at', '>=', now('Europe/Vienna')->startOfDay()->utc());
        if ($radar !== null) {
            $q->whereIn('group', AiGroups::ofRadar($radar));
        }

        return (float) $q->sum('cost_eur');
    }

    /** Nutzt ein aktiver Kunde mit freigeschaltetem EnergyRadar diesen Markt? Österreich (Startmarkt, Admin-Sicht) zählt immer. */
    private function marketInUse(string $market): bool
    {
        if ($market === config('markets.default', 'AT')) {
            return true;
        }

        return \App\Models\User::where('active', true)->where('role', 'user')->get()
            ->contains(fn ($u) => $u->canSeeRadar('energy') && in_array($market, $u->marketKeys(), true));
    }

    public function cost(array $u): float
    {
        $p = config('freshradar_ki.prices_usd');
        $usd = $u['in'] * $p['input_per_mtok'] / 1e6 + $u['out'] * $p['output_per_mtok'] / 1e6 + $u['search'] * $p['web_search_each'];
        $rate = Observation::where('source_key', 'fx')->where('subject_key', 'USD')->where('metric', 'fx_rate_eur')->where('status', 'ok')->orderByDesc('period')->value('value');

        return round($rate > 0 ? $usd / $rate : $usd, 4);   // ohne Kurs: 1 USD = 1 EUR (zu hoch, also vorsichtig)
    }

    /**
     * @param  list<array<string,mixed>>  $messages
     * @param  array<string,int>  $usage
     * @param  array<string,array{raw:string,age:?string,title:?string}>  $found
     * @return array<string,mixed> Eingabe des Ergebnis-Werkzeugs
     */
    private function converse(array $messages, array $tools, string $toolName, array $fn, array &$usage, array &$found, string $radar = 'fresh', array &$trace = []): array
    {
        $retriedForTool = false;
        for ($i = 0; $i <= config('freshradar_ki.max_continuations') + 1; $i++) {
            $m = $this->gateway->create(config('freshradar_ki.model'), Prompts::system($radar), $messages, $tools, $fn['effort'], $fn['max_tokens']);
            $usage['in'] += $m->usage->inputTokens;
            $usage['out'] += $m->usage->outputTokens;
            $usage['search'] += $m->usage->serverToolUse?->webSearchRequests ?? 0;
            $this->collectUrls($m, $found);
            $trace[] = ($m->stopReason ?? '?').': '.implode(',', array_map(fn ($b) => $b->type, $m->content));   // zur Kontrolle im Protokoll (z. B. ob gesucht wurde)

            switch ($m->stopReason) {
                case 'refusal':
                    throw new RuntimeException('Die KI hat die Anfrage abgelehnt (Sicherheitsprüfung)');
                case 'max_tokens':
                    throw new RuntimeException('Antwort der KI abgeschnitten (max_tokens erreicht)');
                case 'pause_turn':
                    $messages[] = ['role' => 'assistant', 'content' => $m->content];   // unverändert fortsetzen, kein Zusatztext

                    continue 2;
            }
            foreach ($m->content as $block) {
                if ($block->type === 'tool_use' && $block->name === $toolName) {
                    return is_array($block->input) ? $block->input : (array) $block->input;
                }
            }
            if ($retriedForTool) {
                throw new RuntimeException('Die KI hat kein Ergebnis über das Werkzeug geliefert (Stop-Grund: '.($m->stopReason ?? '?').')');
            }
            $retriedForTool = true;
            $messages[] = ['role' => 'assistant', 'content' => $m->content];
            $messages[] = ['role' => 'user', 'content' => "Bitte liefere das Ergebnis jetzt über das Werkzeug $toolName."];
        }

        throw new RuntimeException('Die KI hat nach mehreren Fortsetzungen kein Ergebnis geliefert');
    }

    private function collectUrls(Message $m, array &$found): void
    {
        foreach ($m->content as $block) {
            if ($block->type !== 'web_search_tool_result' || ! is_array($block->content)) {
                continue;   // Fehlerobjekt (z. B. max_uses_exceeded): keine Treffer
            }
            foreach ($block->content as $r) {
                if (($r->type ?? '') === 'web_search_result' && ! empty($r->url)) {
                    $found[$this->verifier->url($r->url)] = ['raw' => $r->url, 'age' => $r->pageAge ?? null, 'title' => $r->title ?? null];
                }
            }
        }
    }

    /** @return list<string> */
    private function shownUrls(string $group): array
    {
        return AiRun::where('group', $group)->where('function', 'nachrichten')->where('status', 'ok')
            ->where('started_at', '>=', now()->subDays(config('freshradar_ki.dedupe_days')))->get()
            ->flatMap(fn ($r) => collect($r->items ?? [])->pluck('url'))->filter()->unique()->values()->all();
    }

    private function fail(string $group, string $function, string $status, string $message): array
    {
        $run = AiRun::create(['group' => $group, 'function' => $function, 'model' => config('freshradar_ki.model'), 'status' => $status, 'started_at' => now(), 'message' => $message]);

        return ['status' => $status, 'message' => $message, 'run' => $run];
    }
}
