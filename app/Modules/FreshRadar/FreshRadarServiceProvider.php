<?php

namespace App\Modules\FreshRadar;

use App\Modules\FreshRadar\Console\CollectCommand;
use App\Modules\FreshRadar\Console\ImportStammdatenCommand;
use App\Modules\FreshRadar\Console\ScoreCommand;
use App\Modules\FreshRadar\Console\KiCommand;
use App\Modules\FreshRadar\Console\BackupCommand;
use Illuminate\Support\ServiceProvider;

class FreshRadarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CollectCommand::class, ImportStammdatenCommand::class, ScoreCommand::class, KiCommand::class, BackupCommand::class]);
        }
    }
}
