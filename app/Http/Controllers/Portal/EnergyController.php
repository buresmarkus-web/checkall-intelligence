<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\EnergyRadar\Services\EnergyAssessment;
use App\Modules\EnergyRadar\Services\EnergyBoard;
use App\Support\Market;
use Illuminate\Http\Request;

/** EnergyRadar, Schritt 1: Kennzahlen je Markt (AT/DE/CH) und Weltmarkt. Lagebewertung folgt mit Methodik 1.0.0. */
class EnergyController extends Controller
{
    public function today(Request $request, EnergyBoard $board, EnergyAssessment $assessment, \App\Modules\EnergyRadar\Services\EnergyTrend $trend)
    {
        $market = Market::current();
        $keys = $request->user()->marketKeys();
        $compare = [];
        foreach ($keys as $k) {
            $compare[$k] = ['power' => $board->power($k), 'mix' => $board->mix($k)];
        }

        return view('energy.today', [
            'market' => $market, 'profile' => config("markets.markets.$market"),
            'power' => $board->power($market), 'mix' => $board->mix($market), 'outlook' => $board->outlook($market),
            'brent' => $board->commodity('brent'), 'diesel' => $board->diesel($market),
            'gas' => $board->commodity('gas_eu'), 'coal' => $board->commodity('coal'), 'uranium' => $board->commodity('uranium'),
            'compare' => $compare, 'lage' => $assessment->forMarket($market), 'trend' => $trend->changes($market, array_map(fn ($c) => $c['name'], config('energyradar_methodik.carriers'))), 'isAdmin' => $request->user()->isAdmin(), 'radarKey' => 'energy',
        ]);
    }

    /** Lage und Anfälligkeit je Energieträger in den Märkten des Kontos nebeneinander. */
    public function compare(Request $request, EnergyAssessment $assessment)
    {
        $markets = $request->user()->marketKeys();
        $by = [];
        foreach ($markets as $m) {
            $by[$m] = $assessment->forMarket($m)['carriers'];
        }
        $rows = collect(config('energyradar_methodik.carriers'))->map(fn ($c, $key) => ['key' => $key, 'name' => $c['name'], 'cells' => collect($markets)->mapWithKeys(fn ($m) => [$m => $by[$m][$key] ?? null])->all()]);

        return view('energy.compare', ['markets' => $markets, 'rows' => $rows->values()->all(), 'radarKey' => 'energy']);
    }

    public function carriers(Request $request, EnergyBoard $board, EnergyAssessment $assessment)
    {
        $market = Market::current();

        return view('energy.carriers', [
            'market' => $market, 'profile' => config("markets.markets.$market"),
            'power' => $board->power($market), 'mix' => $board->mix($market),
            'brent' => $board->commodity('brent'), 'diesel' => $board->diesel($market),
            'gas' => $board->commodity('gas_eu'), 'coal' => $board->commodity('coal'), 'uranium' => $board->commodity('uranium'),
            'lage' => $assessment->forMarket($market), 'radarKey' => 'energy',
        ]);
    }

    public function export(Request $request, string $format, \App\Modules\EnergyRadar\Services\EnergyExport $export)
    {
        $market = Market::current();
        $name = 'energie-lage-'.strtolower($market).'-'.now('Europe/Vienna')->format('Y-m-d').'.'.$format;
        $headers = ['Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store'];

        return $format === 'csv'
            ? response($export->csv($market), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8'])
            : response($export->pdf($market, $request->user()->name ?: $request->user()->email), 200, $headers + ['Content-Type' => 'application/pdf']);
    }

    public function ai()
    {
        $market = Market::current();
        $groups = [];
        foreach (['energie_'.strtolower($market), 'energie_news'] as $key) {
            $g = \App\Modules\FreshRadar\Ai\AiGroups::get($key);
            $fns = [];
            foreach ($g['functions'] as $fn) {
                $fns[$fn] = \App\Modules\FreshRadar\Models\AiRun::where('group', $key)->where('function', $fn)->where('status', 'ok')->latest('started_at')->first();
            }
            $groups[] = ['key' => $key, 'name' => $g['name'], 'functions' => $fns];
        }

        return view('energy.ai', [
            'groups' => $groups, 'names' => collect(config('energyradar_methodik.carriers'))->map(fn ($c) => $c['name'])->all(),
            'aiOff' => ! \App\Modules\FreshRadar\Models\AiSwitch::enabled('energy'),
            'market' => $market, 'profile' => config("markets.markets.$market"), 'radarKey' => 'energy',
        ]);
    }

    public function explain()
    {
        return view('energy.explain', ['radarKey' => 'energy']);
    }
}
