<?php

namespace App\Modules\FreshRadar;

use App\Modules\FreshRadar\Console\CollectCommand;
use App\Modules\FreshRadar\Console\ImportStammdatenCommand;
use Illuminate\Support\ServiceProvider;

class FreshRadarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CollectCommand::class, ImportStammdatenCommand::class]);
        }
    }
}
