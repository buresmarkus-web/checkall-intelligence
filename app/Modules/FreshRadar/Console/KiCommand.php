<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Ai\AiRunner;
use Illuminate\Console\Command;

class KiCommand extends Command
{
    protected $signature = 'freshradar:ki {--group= : nur diese Warengruppe} {--function= : achtung|ausblick|nachrichten} {--force : Mindestabstand ignorieren (das Tagesbudget gilt immer)}';

    protected $description = 'FreshRadar: KI-Einschätzung je Warengruppe (Achtung, Ausblick, Nachrichten) mit Belegprüfung und Tagesbudget';

    public function handle(AiRunner $runner): int
    {
        $groups = $this->option('group') ? [$this->option('group')] : array_keys(config('freshradar_ki.groups'));
        $functions = $this->option('function') ? [$this->option('function')] : array_keys(config('freshradar_ki.functions'));
        $failed = false;

        foreach ($groups as $g) {
            foreach ($functions as $f) {
                $r = $runner->run($g, $f, (bool) $this->option('force'));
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
