<?php

namespace App\Modules\FreshRadar\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Lebenszeichen: bestätigt dem Webaufruf, dass der Hintergrundprozess wirklich gestartet ist (sonst arbeitet der Aufruf selbst). */
class PingCommand extends Command
{
    protected $signature = 'freshradar:ping {name}';

    protected $description = 'Interner Start-Nachweis für Hintergrundprozesse (Zeitdienst-Aufrufe)';

    public function handle(): int
    {
        Cache::put('freshradar-ping-'.preg_replace('/[^a-z]/', '', (string) $this->argument('name')), now()->timestamp, 120);

        return self::SUCCESS;
    }
}
