<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\FreshRadar\Services\Credentials;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class CollectCommand extends Command
{
    protected $signature = 'freshradar:collect {source? : Quellen-Schlüssel, leer = alle fälligen} {--force : auch wenn nicht fällig} {--inline : keinen eigenen Prozess je Quelle starten}';

    protected $description = 'FreshRadar: Datenquellen abrufen (idempotent, nur fällige, je Quelle in eigenem Prozess, Fehler werden protokolliert)';

    public function handle(CollectorRunner $runner): int
    {
        $keys = $this->argument('source') ? [$this->argument('source')] : array_keys(array_filter(config('freshradar.sources'), fn ($c) => ! empty($c['collector'])));
        $isolate = count($keys) > 1 && ! $this->option('inline') && config('freshradar.collect.isolate', true);
        @ini_set('memory_limit', (string) config('freshradar.collect.memory_limit', '256M'));   // best effort; mancher Hoster erlaubt es nicht
        $failed = false;

        // Läuft schon ein Gesamtabruf (z. B. vom Zeitdienst und von GitHub zugleich), startet kein zweiter.
        $lock = null;
        if (! $this->argument('source') && ! $this->option('inline')) {
            $lock = \Illuminate\Support\Facades\Cache::lock('freshradar-collect', 1800);
            if (! $lock->get()) {
                $this->line('Ein Abruf läuft bereits – übersprungen.');

                return self::SUCCESS;
            }
        }

        try {
            return $this->collectAll($runner, $keys, $isolate);
        } finally {
            $lock?->release();
        }
    }

    private function collectAll(CollectorRunner $runner, array $keys, bool $isolate): int
    {
        $failed = false;

        foreach ($keys as $key) {
            if (! $this->option('force') && ! $runner->isDue($key)) {
                $this->line("$key: nicht fällig");

                continue;
            }
            if ($isolate) {
                $failed = $this->runIsolated($key) || $failed;

                continue;
            }
            $run = $runner->run($key);
            $this->line("$key: {$run->status}, {$run->records} Datensätze".($run->message ? " – {$run->message}" : ''));
            $failed = $failed || $run->status !== 'ok';
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Eine Quelle in eigenem PHP-Prozess: Ein Abbruchfehler (z. B. Speicher) beendet nur diese Quelle, nicht alle folgenden.
     *
     * @return bool true = Fehler
     */
    private function runIsolated(string $key): bool
    {
        $started = now();
        $p = new Process([PHP_BINARY, '-d', 'memory_limit='.config('freshradar.collect.memory_limit', '256M'), base_path('artisan'), 'freshradar:collect', $key, '--force', '--inline'], base_path(), null, null, 900);
        $p->run();
        $this->output->write($p->getOutput());

        if ($p->isSuccessful()) {
            return false;
        }
        // Normaler Fehler: schon protokolliert. Abbruch ohne Protokoll (Fatal Error): hier nachtragen.
        if (! SourceStatus::find($key)?->last_run_at?->gte($started->copy()->subSecond())) {
            $this->markAborted($key, $started, $p->getErrorOutput().$p->getOutput());
            $this->line("$key: error – Abbruch des Abrufs (siehe Datenquellen)");
        }

        return true;
    }

    /** Trägt einen Abbruch ohne eigenes Protokoll als Fehler ein (ohne Zugangsdaten). */
    public function markAborted(string $key, CarbonInterface $started, string $output): void
    {
        $line = collect(preg_split('/\R/', $output))->map(fn ($l) => trim($l))->first(fn ($l) => preg_match('/error|exhausted|memory/i', $l)) ?? 'Prozess abgebrochen';
        $msg = 'Abbruch: '.Credentials::redact(mb_substr($line, 0, 200));
        SourceStatus::updateOrCreate(['key' => $key], ['status' => 'error', 'last_run_at' => now(), 'last_error' => $msg]);
        \App\Modules\FreshRadar\Models\CollectorRun::create(['source_key' => $key, 'started_at' => $started, 'finished_at' => now(), 'status' => 'error', 'message' => $msg]);
    }
}
