<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Services\StammdatenImporter;
use Illuminate\Console\Command;

class ImportStammdatenCommand extends Command
{
    protected $signature = 'freshradar:import-stammdaten';

    protected $description = 'FreshRadar: Sorten, Regionen, Länder und Referenzen aus database/data/freshradar importieren (idempotent)';

    public function handle(StammdatenImporter $importer): int
    {
        $r = $importer->import();
        $this->info("Länder {$r['countries']}, Regionen {$r['regions']}, Sorten {$r['products']}, Alternativen {$r['alternatives']}");

        return self::SUCCESS;
    }
}
