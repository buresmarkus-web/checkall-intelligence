<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Models\SourceStatus;

/**
 * Datengrundlage für die Startseite: wie viele Quellen angebunden sind, wie viele davon in die Berechnung einfließen (Rolle „score“)
 * und wie viele davon gerade aktuell sind. „aktuell“ = innerhalb der zulässigen Höchstdauer (wie /status und Risikoberechnung).
 */
class DataBasis
{
    /** Anzahl ALLER angebundenen Quellen über alle Radare (Obst & Gemüse, Energie, Rohstoffe) nur aus der Konfiguration (ohne Datenbank, für die öffentliche Startseite). Die Leiste im FreshRadar (summary) zählt nur dessen eigene Quellen. @return array{connected:int,score:int,reference:int} */
    public function counts(): array
    {
        $c = collect(config('freshradar.sources'))->filter(fn ($cfg, $key) => empty($cfg['managed_by']) && SourceStatus::isConnectable($key));
        $score = $c->filter(fn ($cfg) => ($cfg['role'] ?? 'reference') === 'score')->count();

        return ['connected' => $c->count(), 'score' => $score, 'reference' => $c->count() - $score];
    }

    /**
     * Beobachtungsobjekte: alles, was der Kunde auswählen und beobachten kann (Sorten, Rohstoffe, Energieträger, Verkehrsträger) und die Messorte, die dahinter Daten liefern.
     * Alle Zahlen kommen live aus Stammdaten und Konfiguration – nie als fester Text.
     *
     * @return array{selectable:int,items:list<array{0:string,1:int}>,places:int,places_items:list<array{0:string,1:int}>}
     */
    public function objects(): array
    {
        // Die Startseite ist öffentlich: fällt die Datenbank aus, bleibt die Zahl 0 statt eines Fehlers.
        $safe = function (\Closure $f): int {
            try {
                return (int) $f();
            } catch (\Throwable) {
                return 0;
            }
        };
        $items = [
            ['Sorten', $safe(fn () => \App\Modules\FreshRadar\Models\Product::where('active', true)->count())],
            ['Rohstoffe', count(config('commodities.items'))],
            ['Energieträger', count(config('energyradar_methodik.carriers'))],
            ['Verkehrsträger', count(config('logistics.modes'))],
        ];
        $places = [
            ['Herkunftsregionen', $safe(fn () => \App\Modules\FreshRadar\Models\Region::distinct()->count('label'))],
            ['Wetterorte Europa', count(config('wetter_europa.places'))],
            ['Häfen', count(config('logistics.ports'))],
            ['Flughäfen', count(config('logistics.airports'))],
            ['Pegel', collect(config('logistics.gauges'))->sum(fn ($g) => count($g))],
            ['Autobahnen', count(config('logistics.roads'))],
            ['Seewege-Engstellen', count(config('freshradar.sources.portwatch.chokepoints'))],
        ];

        return ['selectable' => array_sum(array_column($items, 1)), 'items' => $items, 'places' => array_sum(array_column($places, 1)), 'places_items' => $places];
    }

    /** @return array{sources:list<array<string,mixed>>,connected:int,score:int,score_ok:int,reference:int,reference_ok:int,planned:int,problem:int} */
    public function summary(): array
    {
        $status = SourceStatus::all()->keyBy('key');
        $list = [];
        $planned = 0;
        foreach (config('freshradar.sources') as $key => $cfg) {
            if (! empty($cfg['managed_by'])) {
                continue;   // KI-Zugang ist keine Datenquelle
            }
            if (! in_array('fresh', \App\Support\Radars::ofSource($key), true)) {
                continue;   // Quellen, die nur anderen Radaren dienen, zählen nicht in die Datenbasis des FreshRadar
            }
            if (! SourceStatus::isConnectable($key)) {
                $planned++;

                continue;
            }
            $s = $status->get($key);
            $ok = $s !== null && $s->last_ok_at !== null && ! $s->beyondTolerance();
            $role = ($cfg['role'] ?? 'reference') === 'score' ? 'score' : 'reference';
            $list[] = [
                'key' => $key, 'name' => $cfg['name'] ?? $key, 'role' => $role, 'ok' => $ok,
                'state' => $ok ? 'current' : ($s === null || $s->last_ok_at === null ? 'never' : 'stale'),
                'at' => $s?->last_ok_at,
            ];
        }
        usort($list, fn ($a, $b) => [$a['role'] === 'score' ? 0 : 1, $a['ok'] ? 0 : 1, $a['name']] <=> [$b['role'] === 'score' ? 0 : 1, $b['ok'] ? 0 : 1, $b['name']]);
        $c = collect($list);

        return [
            'sources' => $list, 'connected' => $c->count(),
            'score' => $c->where('role', 'score')->count(), 'score_ok' => $c->where('role', 'score')->where('ok', true)->count(),
            'reference' => $c->where('role', 'reference')->count(), 'reference_ok' => $c->where('role', 'reference')->where('ok', true)->count(),
            'planned' => $planned, 'problem' => $c->where('ok', false)->count(),
        ];
    }
}
