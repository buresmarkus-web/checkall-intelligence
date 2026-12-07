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
 * nicht zuverlässig laufen.
 *
 * Bewusst OHNE Geheimnis: Zeitdienste wie cron-job.org speichern Adresse, Header und Antwort und verbieten Zugangsdaten darin.
 * Stattdessen ist der Aufruf harmlos gebaut: Er holt nur fällige Quellen (idempotent), höchstens einmal je 4 Minuten für alle
 * Aufrufer zusammen, begrenzt je Absender und liefert nur eine nackte Zählung ohne interne Namen. Ein Fremder erreicht damit nichts,
 * was der Zeitplan nicht ohnehin täte. Optional (nicht empfohlen für Zeitdienste): Token in FRESHRADAR_CRON_TOKEN, Header X-Cron-Token.
 */
class CronController extends Controller
{
    private const COOLDOWN_SECONDS = 240;

    public function __invoke(Request $request, CollectorRunner $runner, ScoreRunner $scores): JsonResponse
    {
        ignore_user_abort(true);   // der Zeitdienst bricht nach ca. 30 s ab; die laufende Quelle wird trotzdem zu Ende geführt
        @ini_set('memory_limit', (string) config('freshradar.collect.memory_limit', '256M'));

        $token = (string) config('freshradar.cron.token');
        if ($token !== '') {
            abort_unless(hash_equals($token, (string) $request->header('X-Cron-Token')), 403);
        }

        // Sperre gegen gleichzeitige Läufe und Wartezeit zwischen echten Läufen (gilt für alle Aufrufer zusammen).
        $lock = Cache::lock('freshradar-cron', 300);
        if (! $lock->get()) {
            return $this->reply(['status' => 'busy'], 202);
        }
        try {
            if (! Cache::add('freshradar-cron-cooldown', 1, self::COOLDOWN_SECONDS)) {
                return $this->reply(['status' => 'wait'], 202);
            }
            $deadline = microtime(true) + (int) config('freshradar.cron.budget_seconds', 20);
            $ran = 0;
            $deferred = 0;
            // Quellen mit Wirkung auf den Score zuerst, dann die Älteren zuerst.
            $keys = collect(config('freshradar.sources'))->filter(fn ($c) => ! empty($c['collector']))->keys()
                ->sortBy(fn ($k) => [config("freshradar.sources.$k.role") === 'score' ? 0 : 1, \App\Modules\FreshRadar\Models\SourceStatus::find($k)?->last_run_at?->timestamp ?? 0])->values();
            foreach ($keys as $k) {
                if (! $runner->isDue($k)) {
                    continue;
                }
                if (microtime(true) >= $deadline) {
                    $deferred++;   // kommt beim nächsten Anstoß dran
                    continue;
                }
                $runner->run($k);
                $ran++;
            }
            $latest = Score::max('calculated_at');
            $calculated = false;
            if ($ran > 0 || $latest === null || now()->diffInMinutes(\Illuminate\Support\Carbon::parse($latest), true) >= 50) {
                $scores->run();
                $calculated = true;
            }
            if ($ran === 0 && $deferred === 0 && ! $calculated) {
                Cache::forget('freshradar-cron-cooldown');   // nichts zu tun: kein Grund, den nächsten Aufruf zu bremsen
            }

            return $this->reply(['status' => 'ok', 'ran' => $ran, 'deferred' => $deferred, 'calculated' => $calculated]);
        } finally {
            $lock->release();
        }
    }

    private function reply(array $data, int $code = 200): JsonResponse
    {
        return response()->json($data, $code)->header('Cache-Control', 'no-store');
    }
}
