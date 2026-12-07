<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Nur wer das Radar freigeschaltet hat, darf dessen Seiten sehen (Administratoren immer). Verwendung: ->middleware('radar:fresh'). */
class RadarAccess
{
    public function handle(Request $request, Closure $next, string $radar)
    {
        if (! $request->user()?->canSeeRadar($radar)) {
            return redirect()->route('app.home')->with('radar_denied', 'Dieses Radar ist für Ihr Konto nicht freigeschaltet.');
        }

        return $next($request);
    }
}
