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
        $groups = $this->option('group') ? [$this->option('group')] : array_keys(\App\Modules\FreshRadar\Ai\AiGroups::all());
        $failed = false;

        foreach ($groups as $g) {
            $functions = $this->option('function') ? [$this->option('function')] : \App\Modules\FreshRadar\Ai\AiGroups::functions($g);
            foreach ($functions as $f) {
                if (! in_array($f, \App\Modules\FreshRadar\Ai\AiGroups::functions($g), true)) {
                    continue;
                }
                if ($max !== null && $done >= $max) {
                    break 2;
                }
                $r = $runner->run($g, $f, (bool) $this->option('force'));
                $done += ($r['status'] === 'skipped' && empty($r['nodata'])) ? 0 : 1;   // übersprungene (nicht fällige) Läufe zählen nicht
                $cost = $r['run'] ? number_format($r['run']->cost_eur, 4, ',', '.').' €' : '–';
                $this->line("$g/$f: {$r['status']} – {$r['message']} ($cost)");
                // Liefert die KI nichts Belegtes, steht hier warum (ihre eigene Zusammenfassung/Unsicherheit und die Zahl der Suchtreffer) – zur Kontrolle im Protokoll.
                if ($r['run'] && $r['status'] === 'ok' && empty($r['run']->items)) {
                    foreach (['summary' => 'Zusammenfassung der KI', 'uncertainty' => 'Unsicherheit', 'searched_urls' => 'Suchtreffer', 'trace' => 'Ablauf'] as $k => $label) {
                        if (isset($r['run']->meta[$k])) {
                            $this->line("    $label: ".(is_scalar($r['run']->meta[$k]) ? $r['run']->meta[$k] : json_encode($r['run']->meta[$k], JSON_UNESCAPED_UNICODE)));
                        }
                    }
                    $this->line('    Websuchen: '.(int) $r['run']->web_searches);
                }
                $failed = $failed || $r['status'] === 'error';
                if ($r['status'] === 'budget') {
                    // Bereichs-Budget erreicht: nur diesen Bereich überspringen, andere Bereiche dürfen weiterlaufen; Gesamtbudget stoppt alles.
                    if ($runner->spentToday() >= (float) config('freshradar_ki.daily_budget_eur')) {
                        $this->warn('Gesamt-Tagesbudget erreicht, Abbruch.');

                        return self::SUCCESS;
                    }
                    $this->warn('Tagesbudget dieses Bereichs erreicht.');
                }
            }
        }
        foreach (config('freshradar_ki.radars') as $radar => $r) {
            $this->info(sprintf('%s heute verbraucht: %s € von %s € (%s)', $r['name'], number_format($runner->spentToday($radar), 4, ',', '.'), number_format($r['budget_eur'], 2, ',', '.'),
                \App\Modules\FreshRadar\Models\AiSwitch::enabled($radar) ? 'KI an' : 'KI aus'));
        }
        $this->info(sprintf('Gesamt heute: %s € von %s €', number_format($runner->spentToday(), 4, ',', '.'), number_format(config('freshradar_ki.daily_budget_eur'), 2, ',', '.')));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
