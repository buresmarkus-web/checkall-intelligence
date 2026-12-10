<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\EnergyRadar\Services\EnergyBoard;
use App\Modules\FreshRadar\Services\MapProjection;
use App\Modules\FreshRadar\Services\ReferenceData;
use App\Modules\LogisticsRadar\Services\LogisticsAssessment;
use App\Modules\LogisticsRadar\Services\LogisticsBoard;
use App\Modules\LogisticsRadar\Services\LogisticsNodes;
use App\Modules\LogisticsRadar\Services\LogisticsRouteAssessor;
use App\Modules\LogisticsRadar\Services\LogisticsTrend;
use App\Support\Market;
use Illuminate\Http\Request;

class LogisticsController extends Controller
{
    private const STATUS_COLOR = ['ok' => '#34A853', 'watch' => '#F2B400', 'high' => '#F07F1A', 'crit' => '#D63A2F', 'gap' => '#B0B0B8'];

    public function today(Request $request, LogisticsAssessment $assessment, LogisticsBoard $board, LogisticsTrend $trend, ReferenceData $reference, EnergyBoard $energy, LogisticsNodes $nodes, LogisticsRouteAssessor $routeAssessor)
    {
        $market = Market::current();
        $all = $nodes->all();
        $lage = $assessment->forMarket($market);
        $names = collect(config('logisticsradar_methodik.modes'))->map(fn ($m) => $m['name'])->all();
        $routes = $routeAssessor->forUser($request->user()->id, $market, $lage, $all);

        return view('logistics.today', [
            'market' => $market, 'lage' => $lage, 'routes' => $routes, 'trend' => $trend->changes($market, $names), 'series' => $trend->modeSeries($market), 'routeSeries' => $trend->routeSeries(array_column($routes, 'id')), 'nodes' => $this->nodes($all),
            'fuel' => $this->fuel($request, $energy), 'proj' => MapProjection::load('europe'), 'asof' => $board->fetchedAt(), 'colors' => self::STATUS_COLOR, 'radarKey' => 'logistics',
        ]);
    }

    /** Treibstoff (Querschnitt): Diesel je Markt des Kontos und Rohöl Brent. Fehlt ein Wert, bleibt er eine Datenlücke. @return array{diesel:list<array<string,mixed>>,brent:?array} */
    private function fuel(Request $request, EnergyBoard $energy): array
    {
        $diesel = [];
        foreach ($request->user()->marketKeys() as $m) {
            $diesel[] = ['market' => $m, 'name' => config("markets.markets.$m.name"), 'flag' => config("markets.markets.$m.flag"), 'd' => $energy->diesel($m)];
        }

        return ['diesel' => $diesel, 'brent' => $energy->commodity('brent')];
    }

    public function compare(Request $request, LogisticsAssessment $assessment)
    {
        $markets = $request->user()->marketKeys();
        $by = [];
        foreach ($markets as $m) {
            $by[$m] = $assessment->forMarket($m)['modes'];
        }
        $rows = collect(config('logisticsradar_methodik.modes'))->map(fn ($c, $key) => ['key' => $key, 'name' => $c['name'], 'cells' => collect($markets)->mapWithKeys(fn ($m) => [$m => $by[$m][$key] ?? null])->all()]);

        return view('logistics.compare', ['markets' => $markets, 'rows' => $rows->values()->all(), 'radarKey' => 'logistics']);
    }

    public function export(Request $request, string $format, \App\Modules\LogisticsRadar\Services\LogisticsExport $export)
    {
        $market = Market::current();
        $uid = $request->user()->id;
        $name = 'logistik-lage-'.strtolower($market).'-'.now('Europe/Vienna')->format('Y-m-d').'.'.$format;
        $headers = ['Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store'];

        return $format === 'csv'
            ? response($export->csv($market, $uid), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8'])
            : response($export->pdf($market, $uid, $request->user()->name ?: $request->user()->email), 200, $headers + ['Content-Type' => 'application/pdf']);
    }

    /** Ausfall-Szenario: Knoten wählen → eigene Strecken, die betroffen wären, und gleichartige Knoten mit aktuellem Status. */
    public function scenario(Request $request, LogisticsNodes $nodes, \App\Modules\LogisticsRadar\Services\LogisticsScenario $svc)
    {
        $all = $nodes->all();
        $key = (string) $request->query('knoten', '');
        $result = isset($all[$key]) ? $svc->run($request->user()->id, $key, $all) : null;

        return view('logistics.scenario', ['catalog' => $nodes->catalog(), 'key' => $result ? $key : null, 'result' => $result, 'colors' => self::STATUS_COLOR,
            'texts' => config('massnahmen.logistics.szenario'), 'radarKey' => 'logistics']);
    }

    public function ai()
    {
        $g = \App\Modules\FreshRadar\Ai\AiGroups::get('logistik');
        $fns = [];
        foreach (\App\Modules\FreshRadar\Ai\AiGroups::functions('logistik') as $fn) {
            $fns[$fn] = \App\Modules\FreshRadar\Models\AiRun::where('group', 'logistik')->where('function', $fn)->where('status', 'ok')->latest('started_at')->first();
        }

        return view('logistics.ai', [
            'groups' => [['key' => 'logistik', 'name' => $g['name'], 'functions' => $fns]],
            'names' => collect(config('logisticsradar_methodik.modes'))->map(fn ($m) => $m['name'])->all(),
            'aiOff' => ! \App\Modules\FreshRadar\Models\AiSwitch::enabled('logistics'), 'radarKey' => 'logistics',
        ]);
    }

    public function modes(LogisticsBoard $board, EnergyBoard $energy, ReferenceData $reference)
    {
        $market = Market::current();

        return view('logistics.modes', ['dwd' => app(\App\Modules\FreshRadar\Services\DwdBoard::class)->states(), 
            'market' => $market, 'ports' => collect($board->ports())->sortBy('name')->values()->all(), 'gauges' => $board->gauges(), 'roads' => $board->roads(), 'airports' => collect($board->airports())->sortBy('name')->values()->all(),
            'chokepoints' => $reference->climate()['chokepoints'], 'diesel' => $energy->diesel($market), 'alarm' => $board->alarmSeverity($market), 'radarKey' => 'logistics',
        ]);
    }

    /** Meine Routen: Strecken des Kunden mit Lage und Handlung; einfache Anlage (Name, Verkehrsträger, Knoten, Wichtigkeit). */
    public function routes(Request $request, LogisticsRouteAssessor $assessor, LogisticsNodes $nodes, LogisticsTrend $trend)
    {
        $routes = $assessor->forUser($request->user()->id, Market::current());

        return view('logistics.routes', ['routes' => $routes, 'routeSeries' => $trend->routeSeries(array_column($routes, 'id')), 'catalog' => $nodes->catalog(), 'modes' => config('logisticsradar_methodik.modes'), 'radarKey' => 'logistics']);
    }

    public function routeStore(Request $request, LogisticsNodes $nodes)
    {
        $mode = $request->validate(['mode' => ['required', 'in:'.implode(',', array_keys(config('logisticsradar_methodik.modes')))]], ['*' => 'Bitte einen Verkehrsträger wählen.'])['mode'];
        $catalog = $nodes->catalog()[$mode];
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80'], 'importance' => ['required', 'in:high,mid,low'],
            'nodes' => ['nullable', 'array', 'max:12'], 'nodes.*' => ['string', \Illuminate\Validation\Rule::in(array_keys($catalog))],
        ], ['name.required' => 'Bitte einen Namen für die Strecke eingeben (z. B. „Hamburg → Wien“).', 'nodes.*.in' => 'Ein gewählter Knoten passt nicht zum Verkehrsträger.']);
        \App\Modules\LogisticsRadar\Models\LogisticsRoute::create(['user_id' => $request->user()->id, 'name' => $d['name'], 'mode' => $mode, 'importance' => $d['importance'], 'nodes' => array_values($d['nodes'] ?? [])]);

        return redirect()->route('logistics.routes')->with('ok', 'Strecke gespeichert.');
    }

    public function routeUpdate(Request $request, \App\Modules\LogisticsRadar\Models\LogisticsRoute $route)
    {
        abort_unless($route->user_id === $request->user()->id, 403);
        $route->update($request->validate(['importance' => ['required', 'in:high,mid,low']]));

        return back()->with('ok', 'Wichtigkeit gespeichert.');
    }

    public function routeDelete(Request $request, \App\Modules\LogisticsRadar\Models\LogisticsRoute $route)
    {
        abort_unless($route->user_id === $request->user()->id, 403);
        $route->delete();

        return back()->with('ok', 'Strecke gelöscht.');
    }

    public function explain()
    {
        return view('logistics.explain', ['radarKey' => 'logistics']);
    }

    /** Knoten für die Karte: Häfen, Pegel, Flughäfen und Engstellen mit Status (nur, was Koordinaten im Kartenausschnitt hat; fehlende Werte = grau). @return list<array<string,mixed>> */
    private function nodes(array $all): array
    {
        $proj = MapProjection::load('europe');
        $out = [];
        foreach ($all as $n) {
            if ($n['type'] === 'road' || $n['lat'] === null) {
                continue;   // Autobahnen sind Strecken, keine Punkte
            }
            $xy = $proj->point((float) $n['lat'], (float) $n['lon']);
            $xy && $out[] = ['type' => ['port' => 'hafen', 'gauge' => 'pegel', 'airport' => 'luft', 'choke' => 'enge'][$n['type']], 'name' => $n['name'], 'x' => $xy[0], 'y' => $xy[1], 'status' => $n['status'], 'text' => $n['text']];
        }

        return $out;
    }
}
