<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Risk\ScoreRunner;
use Illuminate\Console\Command;

class ScoreCommand extends Command
{
    protected $signature = 'freshradar:berechnen';

    protected $description = 'FreshRadar: Lage und Wichtigkeit aller Sorten aus den aktuellen Beobachtungen berechnen (Methodik aus config/freshradar_methodik.php)';

    public function handle(ScoreRunner $runner): int
    {
        $n = $runner->run();
        $this->info("$n Sorten berechnet (Methodik ".config('freshradar_methodik.version').')');

        return $n > 0 ? self::SUCCESS : self::FAILURE;
    }
}
