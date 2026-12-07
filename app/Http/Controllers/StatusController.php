<?php

namespace App\Http\Controllers;

use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Models\SourceStatus;
use Illuminate\Http\JsonResponse;

/**
 * Frische-Watchdog für einen externen Uptime-Monitor (z. B. UptimeRobot, Stichwort „"status":"ok"“).
 * 200 = alles frisch, 503 = Verzug oder Fehler. Gibt nur Quellenschlüssel und Zeitpunkte aus – nie Zugangsdaten oder Daten.
 */
class StatusController extends Controller
{
    /** Eine Berechnung älter als so viele Minuten gilt als Verzug (Takt: stündlich). */
    private const MAX_SCORE_AGE_MIN = 180;

    public function __invoke(): JsonResponse
    {
        $problems = [];
        foreach (SourceStatus::all() as $s) {
            // Alarm erst, wenn die Daten zu alt sind – ein einzelner Fehlversuch bei vorhandenen aktuellen Daten ist kein Ausfall.
            if (config("freshradar.sources.{$s->key}.role") === 'score' && SourceStatus::isConnectable($s->key) && $s->beyondTolerance()) {
                $problems[$s->key] = $s->last_ok_at === null ? 'never' : 'stale';
            }
        }
        $latest = Score::max('calculated_at');
        $age = $latest ? (int) now()->diffInMinutes(\Illuminate\Support\Carbon::parse($latest), true) : null;
        $scoreOk = $age !== null && $age <= self::MAX_SCORE_AGE_MIN;
        $ok = $problems === [] && $scoreOk;

        return response()->json([
            'status' => $ok ? 'ok' : 'stale',
            'score_age_minutes' => $age,
            'problems' => $problems,
            'checked_at' => now()->toIso8601String(),
        ], $ok ? 200 : 503)->header('Cache-Control', 'no-store');
    }
}
