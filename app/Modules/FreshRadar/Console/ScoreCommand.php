<?php

namespace App\Modules\FreshRadar\Console;

use App\Modules\FreshRadar\Risk\ScoreRunner;
use App\Modules\FreshRadar\Services\Housekeeping;
use Illuminate\Console\Command;

class ScoreCommand extends Command
{
    protected $signature = 'freshradar:berechnen';

    protected $description = 'FreshRadar: Lage und Wichtigkeit aller Sorten aus den aktuellen Beobachtungen berechnen (Methodik aus config/freshradar_methodik.php)';

    public function handle(ScoreRunner $runner, Housekeeping $housekeeping, \App\Modules\EnergyRadar\Services\EnergyScoreRunner $energy): int
    {
        $n = $runner->run();
        try {
            $e = $energy->run();   // EnergyRadar: Lage je Markt und Energieträger; ein Fehler hier darf die FreshRadar-Berechnung nicht stoppen
            $this->info("$e Energie-Bewertungen gespeichert (Methodik ".config('energyradar_methodik.version').')');
        } catch (\Throwable $ex) {
            $this->error('EnergyRadar: '.$ex->getMessage());
        }
        $housekeeping->run();   // z. B. abgelehnte Zugangsanfragen nach 90 Tagen löschen
        try {
            $c = app(\App\Modules\CommodityRadar\Services\CommodityScoreRunner::class)->run();   // Rohstoffe: nur geänderte Bewertungen werden gespeichert
            $this->info("$c Rohstoff-Bewertungen gespeichert (Methodik ".config('commodityradar_methodik.version').')');
        } catch (\Throwable $ex) {
            $this->error('CommodityRadar: '.$ex->getMessage());
        }
        try {
            $a = app(\App\Modules\CommodityRadar\Services\CommodityAlertRunner::class)->run();   // Preisalarm: nur bei neuem Monatswert über der Schwelle
            $this->info("$a Preisalarm-Mails gesendet");
        } catch (\Throwable $ex) {
            $this->error('Preisalarm: '.$ex->getMessage());
        }
        try {
            $lg = app(\App\Modules\LogisticsRadar\Services\LogisticsScoreRunner::class)->run();   // Logistik: nur geänderte Bewertungen werden gespeichert
            $this->info("$lg Logistik-Bewertungen gespeichert (Methodik ".config('logisticsradar_methodik.version').')');
        } catch (\Throwable $ex) {
            $this->error('LogisticsRadar: '.$ex->getMessage());
        }
        try {
            $sp = app(\App\Modules\SupplierRadar\Services\SupplierTrend::class)->snapshot(app(\App\Modules\SupplierRadar\Services\SupplierAssessment::class));   // Lieferanten: Verlauf je Tag
            $this->info("$sp Lieferanten-Verläufe festgehalten");
        } catch (\Throwable $ex) {
            $this->error('SupplierRadar: '.$ex->getMessage());
        }
        try {
            $dr = app(\App\Modules\SupplierRadar\Services\SupplierDocReminder::class)->run();   // Nachweis-Fristen: je Stufe eine Mail an den Besitzer
            $this->info("$dr Nachweis-Erinnerungen gesendet");
        } catch (\Throwable $ex) {
            $this->error('Nachweis-Erinnerung: '.$ex->getMessage());
        }
        try {
            $l = app(\App\Support\LevelAlertRunner::class)->run();   // Lage-Alarm: nur beim Erreichen der gewählten Stufe
            $this->info("$l Lage-Alarm-Mails gesendet");
        } catch (\Throwable $ex) {
            $this->error('Lage-Alarm: '.$ex->getMessage());
        }
        try {
            $m = app(\App\Modules\FreshRadar\Services\SourceProblemMailer::class)->run();   // Mail an Administratoren bei anhaltendem Quellenausfall
            $m > 0 && $this->warn("$m Quelle(n) mit Problem gemeldet");
        } catch (\Throwable $ex) {
            $this->error('Quellenmeldung: '.$ex->getMessage());
        }
        $this->info("$n Sorten berechnet (Methodik ".config('freshradar_methodik.version').')');

        return $n > 0 ? self::SUCCESS : self::FAILURE;
    }
}
