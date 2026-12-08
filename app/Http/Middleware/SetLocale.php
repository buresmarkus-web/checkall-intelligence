<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Sprache der Oberfläche: Deutsch (Standard) oder Englisch, gemerkt in der Sitzung (Umschalter DE/EN). */
class SetLocale
{
    public const LOCALES = ['de', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $l = $request->hasSession() ? $request->session()->get('locale', 'de') : 'de';
        if (app()->runningInConsole() && $request->headers->has('X-Force-Locale')) {
            $l = $request->headers->get('X-Force-Locale');   // Vorübersetzung per Befehl
        }   // Cron-Adressen laufen ohne Sitzung
        app()->setLocale(in_array($l, self::LOCALES, true) ? $l : 'de');

        return $next($request);
    }
}
