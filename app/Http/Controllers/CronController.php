<?php

namespace App\Http\Controllers;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\Credentials;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Anstoß von außen (z. B. cron-job.org), weil geplante GitHub-Läufe nicht zuverlässig laufen. Drei Adressen:
 *   /cron/run     Datenabruf (alle 10 Minuten)        /cron/ki      KI-Läufe (morgens, 10-Minuten-Takt)        /cron/backup  Datenbank-Sicherung (täglich)
 *
 * Bewusst OHNE Geheimnis: Zeitdienste speichern Adresse, Header und Antwort und verbieten Zugangsdaten darin.
 * Stattdessen sind die Aufrufe harmlos gebaut: Es passiert nur, was ohnehin fällig ist (Quellen nach Takt, KI nach Mindestabstand und
 * Tagesbudget, Backup höchstens alle 20 Stunden), höchstens ein echter Start je 4 Minuten, Begrenzung je Absender, Antwort nur als Status.
 * Die Arbeit läuft möglichst als eigener Hintergrundprozess (kein Zeitlimit des Webservers); geht das nicht, im Aufruf selbst.
 */
class CronController extends Controller
{
    private const COOLDOWN_SECONDS = 240;

    public function run(Request $request, CollectorRunner $runner, ScoreRunner $scores): JsonResponse
    {
        return $this->guarded($request, 'run', function () use ($runner, $scores) {
            if ($this->spawn('run', [['freshradar:collect'], ['freshradar:berechnen']])) {
                return ['status' => 'gestartet'];
            }

            // Ersatz im Aufruf: nur fällige Quellen innerhalb eines Zeitbudgets, Rest beim nächsten Aufruf.
            $deadline = microtime(true) + (int) config('freshradar.cron.budget_seconds', 20);
            $ran = 0;
            $deferred = 0;
            $keys = collect(config('freshradar.sources'))->filter(fn ($c) => ! empty($c['collector']))->keys()
                ->sortBy(fn ($k) => [config("freshradar.sources.$k.role") === 'score' ? 0 : 1, \App\Modules\FreshRadar\Models\SourceStatus::find($k)?->last_run_at?->timestamp ?? 0])->values();
            foreach ($keys as $k) {
                if (! $runner->isDue($k)) {
                    continue;
                }
                if (microtime(true) >= $deadline) {
                    $deferred++;
                    continue;
                }
                $runner->run($k);
                $ran++;
            }
            $latest = Score::max('calculated_at');
            $calculated = $ran > 0 || $latest === null || now()->diffInMinutes(\Illuminate\Support\Carbon::parse($latest), true) >= 50;
            $calculated && $scores->run();

            return ['status' => 'ok', 'ran' => $ran, 'deferred' => $deferred, 'calculated' => $calculated, '_idle' => $ran === 0 && $deferred === 0 && ! $calculated];
        });
    }

    public function ki(Request $request): JsonResponse
    {
        return $this->guarded($request, 'ki', function () {
            if (! Credentials::has('anthropic')) {
                return ['status' => 'kein-zugang', '_idle' => true];
            }
            if ($this->spawn('ki', [['freshradar:ki']])) {
                return ['status' => 'gestartet'];
            }
            @set_time_limit(300);
            Artisan::call('freshradar:ki', ['--max' => 1]);   // im Aufruf höchstens ein Lauf; weitere folgen beim nächsten

            return ['status' => 'ok'];
        });
    }

    public function backup(Request $request): JsonResponse
    {
        return $this->guarded($request, 'backup', function () {
            $dir = storage_path('app/backups');
            $newest = collect(File::glob($dir.'/db-*.sql.gz'))->map(fn ($f) => filemtime($f))->max();
            if ($newest && $newest > now()->subHours(20)->timestamp) {
                return ['status' => 'aktuell', '_idle' => true];   // es gibt schon eine frische Sicherung
            }

            return $this->spawn('backup', [['freshradar:backup']]) ? ['status' => 'gestartet'] : ['status' => 'nicht-moeglich', '_idle' => true];
        });
    }

    /** Gemeinsame Schutzschicht: optionales Token, Sperre, Wartezeit je Adresse. `_idle` gibt die Wartezeit wieder frei. */
    private function guarded(Request $request, string $name, \Closure $work): JsonResponse
    {
        ignore_user_abort(true);   // der Zeitdienst bricht nach ca. 30 s ab; Begonnenes wird zu Ende geführt
        @ini_set('memory_limit', (string) config('freshradar.collect.memory_limit', '256M'));
        @set_time_limit(120);

        $token = (string) config('freshradar.cron.token');
        if ($token !== '') {
            abort_unless(hash_equals($token, (string) $request->header('X-Cron-Token')), 403);
        }
        $lock = Cache::lock("freshradar-cron-$name", 300);
        if (! $lock->get()) {
            return $this->reply(['status' => 'busy'], 202);
        }
        try {
            if (! Cache::add("freshradar-cron-cooldown-$name", 1, self::COOLDOWN_SECONDS)) {
                return $this->reply(['status' => 'wait'], 202);
            }
            $result = $work();
            if ($result['_idle'] ?? false) {
                Cache::forget("freshradar-cron-cooldown-$name");   // nichts getan: kein Grund, den nächsten Aufruf zu bremsen
            }
            unset($result['_idle']);

            return $this->reply($result);
        } finally {
            $lock->release();
        }
    }

    /**
     * Startet artisan-Befehle nacheinander als losgelösten Hintergrundprozess und prüft kurz, ob er wirklich angelaufen ist
     * (Lebenszeichen über den Cache). false, wenn das nicht erlaubt ist oder nicht anläuft – dann arbeitet der Aufruf selbst.
     * Sperren in den Befehlen verhindern, dass ein verspätet anlaufender Prozess doppelt arbeitet.
     *
     * @param  list<list<string>>  $commands
     */
    private function spawn(string $name, array $commands): bool
    {
        $php = (string) config('freshradar.collect.php_cli');
        if (! config('freshradar.collect.background') || ! function_exists('proc_open') || $php === '') {
            return false;
        }
        try {
            Cache::forget("freshradar-ping-$name");
            $all = array_merge([['freshradar:ping', $name]], $commands);
            $parts = array_map(fn ($args) => escapeshellarg($php).' '.escapeshellarg(base_path('artisan')).' '.implode(' ', array_map('escapeshellarg', $args)), $all);
            $p = Process::fromShellCommandline('nohup sh -c '.escapeshellarg(implode('; ', $parts)).' > '.escapeshellarg(storage_path("logs/cron-spawn-$name.log")).' 2>&1 &', base_path(), null, null, 10);
            $p->run();

            for ($i = 0; $i < 25; $i++) {   // bis zu 5 Sekunden auf das Lebenszeichen warten
                usleep(200_000);
                if (Cache::has("freshradar-ping-$name")) {
                    return true;
                }
            }
        } catch (\Throwable) {
            // fällt auf den Aufruf selbst zurück
        }

        return false;
    }

    private function reply(array $data, int $code = 200): JsonResponse
    {
        return response()->json($data, $code)->header('Cache-Control', 'no-store');
    }
}
