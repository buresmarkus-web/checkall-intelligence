<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Ai\AiRunner;
use Illuminate\Console\Command;

class KiCommand extends Command
{
    protected $signature = 'freshradar:ki {--group= : nur diese Warengruppe} {--function= : achtung|ausblick|nachrichten} {--force : Mindestabstand ignorieren (das Tagesbudget gilt immer)} {--max= : höchstens so viele Läufe (der Rest folgt beim nächsten Aufruf)}';

    protected $description = 'FreshRadar: KI-Einschätzung je Warengruppe (Achtung, Ausblick, Nachrichten) mit Belegprüfung und Tagesbudget';

    public function handle(AiRunner $runner): int
    {
        // Nur ein KI-Lauf zur Zeit (Zeitdienst und GitHub gleichzeitig würden sonst doppelt zahlen).
        $lock = \Illuminate\Support\Facades\Cache::lock('freshradar-ki', 3600);
        if (! $lock->get()) {
            $this->line('Ein KI-Lauf läuft bereits – übersprungen.');

            return self::SUCCESS;
        }
        try {
            return $this->runAll($runner);
        } finally {
            $lock->release();
        }
    }

    private function runAll(AiRunner $runner): int
    {
        $max = $this->option('max') !== null ? max(1, (int) $this->option('max')) : null;
        $done = 0;
        $groups = $this->option('group') ? [$this->option('group')] : array_keys(config('freshradar_ki.groups'));
        $functions = $this->option('function') ? [$this->option('function')] : array_keys(config('freshradar_ki.functions'));
        $failed = false;

        foreach ($groups as $g) {
            foreach ($functions as $f) {
                if ($max !== null && $done >= $max) {
                    break 2;
                }
                $r = $runner->run($g, $f, (bool) $this->option('force'));
                $done += in_array($r['status'], ['skipped'], true) ? 0 : 1;   // übersprungene (nicht fällige) Läufe zählen nicht
                $cost = $r['run'] ? number_format($r['run']->cost_eur, 4, ',', '.').' €' : '–';
                $this->line("$g/$f: {$r['status']} – {$r['message']} ($cost)");
                $failed = $failed || $r['status'] === 'error';
                if ($r['status'] === 'budget') {
                    $this->warn('Tagesbudget erreicht, Abbruch.');

                    return self::SUCCESS;
                }
            }
        }
        $this->info(sprintf('Heute verbraucht: %s € von %s €', number_format($runner->spentToday(), 4, ',', '.'), number_format(config('freshradar_ki.daily_budget_eur'), 2, ',', '.')));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
