<?php

namespace App\Modules\FreshRadar;

use App\Modules\FreshRadar\Console\CollectCommand;
use Illuminate\Support\ServiceProvider;

class FreshRadarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CollectCommand::class]);
        }
    }
}
