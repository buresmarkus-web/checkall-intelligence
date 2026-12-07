<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Models\CollectorRun;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Führt einen Collector aus, speichert idempotent (Upsert) und protokolliert Lauf und Quellenstatus.
 * Bei Fehler bleiben die letzten Beobachtungen unverändert (mit altem Stand), der Fehler wird sichtbar.
 */
class CollectorRunner
{
    public function isDue(string $key): bool
    {
        $minutes = (int) config("freshradar.sources.$key.cadence_minutes", 60);
        $last = SourceStatus::find($key)?->last_run_at;

        return $last === null || $last->lte(now()->subMinutes($minutes));
    }

    public function run(string $key): CollectorRun
    {
        $config = config("freshradar.sources.$key") ?? throw new \InvalidArgumentException("Unbekannte Quelle: $key");
        $run = CollectorRun::create(['source_key' => $key, 'started_at' => now(), 'status' => 'running']);

        try {
            /** @var Collector $collector */
            $collector = app($config['collector']);
            $rows = $collector->collect();
            $now = now();

            DB::transaction(function () use ($rows, $key, $now) {
                // Quelle antwortet vollständig: nicht mehr gemeldete Ereignisse nicht weiter als gültig führen.
                Observation::where('source_key', $key)->where('status', 'ok')
                    ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $now))
                    ->update(['valid_until' => $now->copy()->subSecond()]);

                foreach ($rows as $r) {
                    Observation::updateOrCreate(
                        [
                            'source_key' => $key,
                            'market' => $r['market'] ?? 'AT',
                            'subject_type' => $r['subject_type'],
                            'subject_key' => $r['subject_key'],
                            'metric' => $r['metric'],
                            'period' => $r['period'],
                        ],
                        [
                            'value' => $r['value'],
                            'status' => $r['status'] ?? 'ok',
                            'gap_reason' => $r['gap_reason'] ?? null,
                            'valid_until' => $r['valid_until'] ?? null,
                            'payload' => $r['payload'] ?? null,
                            'fetched_at' => $now,
                        ],
                    );
                }
            });

            $run->update(['status' => 'ok', 'records' => count($rows), 'finished_at' => now()]);
            SourceStatus::updateOrCreate(['key' => $key], [
                'status' => 'ok', 'last_run_at' => $now, 'last_ok_at' => $now, 'last_error' => null,
            ]);
        } catch (Throwable $e) {
            $msg = \App\Modules\FreshRadar\Services\Credentials::redact($e->getMessage());
            $run->update(['status' => 'error', 'message' => $msg, 'finished_at' => now()]);
            SourceStatus::updateOrCreate(['key' => $key], [
                'status' => 'error', 'last_run_at' => now(), 'last_error' => $msg,
            ]);
        }

        return $run->refresh();
    }
}
