<?php

namespace App\Modules\FreshRadar\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Tägliches Datenbank-Backup (mysqldump → gzip) nach storage/app/backups, außerhalb des öffentlichen Ordners.
 * Das Passwort geht nur über die Umgebung (MYSQL_PWD) an mysqldump, nie in die Befehlszeile oder in Meldungen.
 */
class BackupCommand extends Command
{
    protected $signature = 'freshradar:backup {--keep=14 : Aufbewahrung in Tagen}';

    protected $description = 'Datenbank sichern (mysqldump, gzip) und alte Sicherungen löschen';

    public function handle(): int
    {
        $c = config('database.connections.'.config('database.default'));
        if (! in_array($c['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $this->error('Backup nur für MySQL/MariaDB eingerichtet (aktuelle Verbindung: '.($c['driver'] ?? '?').').');

            return self::FAILURE;
        }
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir, 0750);
        $file = $dir.'/db-'.now('Europe/Vienna')->format('Ymd-His').'.sql.gz';

        $proc = Process::fromShellCommandline(
            $this->command($c).' | gzip -c > '.escapeshellarg($file),
            null, ['MYSQL_PWD' => (string) ($c['password'] ?? '')], null, 600,
        );
        $proc->run();

        if (! $proc->isSuccessful() || ! is_file($file) || filesize($file) < 200) {
            @unlink($file);
            // Fehlertext ohne Zugangsdaten: nur die Meldung des Programms, nie die Befehlszeile.
            $this->error('Backup fehlgeschlagen: '.trim(substr($proc->getErrorOutput(), 0, 300)) ?: 'mysqldump nicht verfügbar oder leere Ausgabe');

            return self::FAILURE;
        }
        $this->info('Backup erstellt: '.basename($file).' ('.round(filesize($file) / 1024).' KB)');
        $removed = $this->prune($dir, (int) $this->option('keep'));
        $removed > 0 && $this->line("$removed alte Sicherung(en) gelöscht.");

        return self::SUCCESS;
    }

    /** Befehlszeile ohne Passwort. */
    public function command(array $c): string
    {
        $parts = ['mysqldump', '--single-transaction', '--no-tablespaces', '--skip-lock-tables',
            '-h', $c['host'] ?? '127.0.0.1', '-P', (string) ($c['port'] ?? 3306), '-u', (string) ($c['username'] ?? ''), (string) ($c['database'] ?? '')];

        return implode(' ', array_map('escapeshellarg', $parts));
    }

    /** Löscht Sicherungen, die älter als $days Tage sind; die jüngste bleibt immer. @return int Anzahl gelöschter Dateien */
    public function prune(string $dir, int $days): int
    {
        $files = collect(File::glob($dir.'/db-*.sql.gz'))->sortByDesc(fn ($f) => filemtime($f))->values();
        $n = 0;
        foreach ($files->slice(1) as $f) {
            if (filemtime($f) < now()->subDays(max(1, $days))->timestamp) {
                File::delete($f);
                $n++;
            }
        }

        return $n;
    }
}
