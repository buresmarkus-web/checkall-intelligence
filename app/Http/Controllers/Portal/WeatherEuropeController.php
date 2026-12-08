<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\FreshRadar\Services\EuropeWeatherMap;
use App\Modules\FreshRadar\Services\WeatherMap;
use Illuminate\Http\Request;

/** Wetter Europa: Temperatur und Niederschlag in ganz Europa mit Pins für wichtige Meldungen. Für alle angemeldeten Konten mit mindestens einem Radar. */
class WeatherEuropeController extends Controller
{
    public function show(Request $request, EuropeWeatherMap $map)
    {
        $u = $request->user();
        $radars = array_values(array_filter(['fresh', 'energy', 'commodity'], fn ($r) => $u->canSeeRadar($r)));
        abort_if($radars === [], 403);
        $when = array_key_exists($request->query('zeit'), WeatherMap::WHEN) ? $request->query('zeit') : 'aktuell';
        $value = array_key_exists($request->query('wert'), WeatherMap::VALUE) ? $request->query('wert') : 'temp';
        $pins = $request->query('meldungen') !== '0';

        return view('app.weather-europe', ['m' => $map->build($when, $value, $pins, $radars), 'sel' => ['zeit' => $when, 'wert' => $value, 'meldungen' => $pins ? '1' : '0'], 'radarKey' => $radars[0]]);
    }
}
