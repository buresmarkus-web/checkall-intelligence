<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use Illuminate\Console\Command;

class CollectCommand extends Command
{
    protected $signature = 'freshradar:collect {source? : Quellen-Schlüssel, leer = alle fälligen} {--force : auch wenn nicht fällig}';

    protected $description = 'FreshRadar: Datenquellen abrufen (idempotent, nur fällige, Fehler werden protokolliert)';

    public function handle(CollectorRunner $runner): int
    {
        $keys = $this->argument('source') ? [$this->argument('source')] : array_keys(array_filter(config('freshradar.sources'), fn ($c) => ! empty($c['collector'])));
        $failed = false;

        foreach ($keys as $key) {
            if (! $this->option('force') && ! $runner->isDue($key)) {
                $this->line("$key: nicht fällig");

                continue;
            }
            $run = $runner->run($key);
            $this->line("$key: {$run->status}, {$run->records} Datensätze".($run->message ? " – {$run->message}" : ''));
            $failed = $failed || $run->status !== 'ok';
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
