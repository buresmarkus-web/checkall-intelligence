<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Services\EnvWriter;
use Illuminate\Console\Command;

/**
 * Schreibt Mail-Einstellungen aus den GitHub-Secrets in die .env des Servers. Die Werte kommen über die Standardeingabe (JSON),
 * nie als Befehlszeilen-Argument, und werden nie ausgegeben – nur die Namen der gesetzten Einstellungen.
 */
class EnvSetCommand extends Command
{
    protected $signature = 'freshradar:env-set';

    protected $description = 'Setzt erlaubte Mail-Einstellungen in der .env (JSON über Standardeingabe)';

    public function handle(EnvWriter $writer): int
    {
        $input = json_decode((string) stream_get_contents(STDIN), true);
        if (! is_array($input)) {
            $this->error('Erwartet wird JSON über die Standardeingabe.');

            return self::FAILURE;
        }
        try {
            $r = $writer->apply($input, base_path('.env'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        foreach ($r['ignored'] as $name) {
            $this->warn("Name nicht erlaubt, ignoriert: $name");
        }
        $this->info($r['set'] === [] ? 'Keine Mail-Einstellungen übergeben – .env unverändert.' : 'Gesetzt: '.implode(', ', $r['set']));

        return self::SUCCESS;
    }
}
