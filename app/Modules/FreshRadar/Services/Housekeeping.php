<?php

namespace App\Modules\FreshRadar\Services;

use App\Models\AccessRequest;
use Illuminate\Support\Facades\Log;

/** Regelmäßiges Aufräumen (Datensparsamkeit). Läuft bei jeder Berechnung; ist billig und ändert nur, was die Regeln vorsehen. */
class Housekeeping
{
    /** Abgelehnte Zugangsanfragen (Name, Firma, E-Mail, Interesse) werden nach so vielen Tagen automatisch gelöscht. */
    public const REJECTED_DAYS = 90;

    /** @return array{rejected_requests:int} */
    public function run(): array
    {
        $cut = now()->subDays(self::REJECTED_DAYS);
        // Stichtag ist die Bearbeitung (handled_at), ersatzweise der Eingang
        $n = AccessRequest::where('status', 'rejected')
            ->where(fn ($q) => $q->where('handled_at', '<', $cut)->orWhere(fn ($q2) => $q2->whereNull('handled_at')->where('created_at', '<', $cut)))
            ->delete();
        if ($n > 0) {
            Log::info("Aufräumen: $n abgelehnte Zugangsanfrage(n) nach ".self::REJECTED_DAYS.' Tagen gelöscht');   // ohne Inhalt
        }

        return ['rejected_requests' => $n];
    }
}
