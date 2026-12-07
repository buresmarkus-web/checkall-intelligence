<?php

namespace App\Http\Middleware;

use App\Support\Market;
use Closure;
use Illuminate\Http\Request;

/**
 * Legt fest, für welchen Markt (AT, DE, CH) diese Anfrage gilt: ?markt=DE (nur freigeschaltete) → Sitzung → Startmarkt des Kontos.
 * Alle Auswertungen, Namen und Exporte folgen diesem Markt.
 */
class MarketContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user) {
            $keys = $user->marketKeys();
            $want = strtoupper((string) $request->query('markt', ''));
            if ($want !== '' && in_array($want, $keys, true)) {
                $request->session()->put('market', $want);
            }
            $chosen = $request->session()->get('market');
            Market::set(in_array($chosen, $keys, true) ? $chosen : $user->startMarket());
        }

        return $next($request);
    }
}
