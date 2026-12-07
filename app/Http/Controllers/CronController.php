<?php

namespace App\Http\Controllers;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Zusätzlicher Anstoß für den Datenabruf von einem externen Zeitdienst (z. B. cron-job.org), weil geplante GitHub-Läufe
 * nicht zuverlässig laufen. Ohne gesetzten Token (FRESHRADAR_CRON_TOKEN in der .env) existiert die Adresse nicht (404).
 * Der Token kommt im Header X-Cron-Token, nicht in der Adresse. Arbeitet fällige Quellen innerhalb eines Zeitbudgets ab (idempotent, wiederaufnehmbar).
 */
class CronController extends Controller
{
    public function __invoke(Request $request, CollectorRunner $runner, ScoreRunner $scores): JsonResponse
    {
        @ini_set('memory_limit', (string) config('freshradar.collect.memory_limit', '256M'));
        ignore_user_abort(true);   // der Zeitdienst bricht nach ca. 30 s ab; die laufende Quelle wird trotzdem zu Ende geführt
        $token = (string) config('freshradar.cron.token');
        abort_if($token === '', 404);
        abort_unless(hash_equals($token, (string) $request->header('X-Cron-Token')), 403);

        $lock = Cache::lock('freshradar-cron', 300);
        if (! $lock->get()) {
            return response()->json(['status' => 'busy'], 202);
        }
        try {
            $deadline = microtime(true) + (int) config('freshradar.cron.budget_seconds', 40);
            $ran = [];
            $skipped = [];
            // Quellen mit Wirkung auf den Score zuerst, dann die Älteren zuerst.
            $keys = collect(config('freshradar.sources'))->filter(fn ($c) => ! empty($c['collector']))->keys()
                ->sortBy(fn ($k) => [config("freshradar.sources.$k.role") === 'score' ? 0 : 1, \App\Modules\FreshRadar\Models\SourceStatus::find($k)?->last_run_at?->timestamp ?? 0])->values();
            foreach ($keys as $k) {
                if (! $runner->isDue($k)) {
                    continue;
                }
                if (microtime(true) >= $deadline) {
                    $skipped[] = $k;   // kommt beim nächsten Anstoß dran
                    continue;
                }
                $run = $runner->run($k);
                $ran[$k] = $run->status;
            }
            $latest = Score::max('calculated_at');
            $calculated = false;
            if ($ran !== [] || $latest === null || now()->diffInMinutes(\Illuminate\Support\Carbon::parse($latest), true) >= 50) {
                $scores->run();
                $calculated = true;
            }

            return response()->json(['status' => 'ok', 'ran' => $ran, 'deferred' => $skipped, 'calculated' => $calculated])->header('Cache-Control', 'no-store');
        } finally {
            $lock->release();
        }
    }
}
