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

        return view('logistics.routes', ['routes' => $routes, 'routeSeries' => $trend->routeSeries(array_column($routes, 'id')), 'catalog' => $nodes->catalog(), 'modes' => config('logisticsradar_methodik.modes'), 'countries' => config('supplier.countries'), 'findings' => array_values(array_filter(app(\App\Modules\SupplierRadar\Services\DataQuality::class)->forUser($request->user()->id), fn ($f) => $f['kind'] === 'route')), 'radarKey' => 'logistics']);
    }

    public function routeStore(Request $request, LogisticsNodes $nodes)
    {
        $mode = $request->validate(['mode' => ['required', 'in:'.implode(',', array_keys(config('logisticsradar_methodik.modes')))]], ['*' => 'Bitte einen Verkehrsträger wählen.'])['mode'];
        $catalog = $nodes->catalog()[$mode];
        $country = ['required', \Illuminate\Validation\Rule::in(array_keys(config('supplier.countries')))];
        $d = $request->validate([
            'name' => ['nullable', 'string', 'max:80'], 'importance' => ['required', 'in:high,mid,low'],
            'from_country' => $country, 'from_place' => ['nullable', 'string', 'max:80'], 'to_country' => $country, 'to_place' => ['nullable', 'string', 'max:80'],
            'nodes' => ['nullable', 'array', 'max:12'], 'nodes.*' => ['string', \Illuminate\Validation\Rule::in(array_keys($catalog))],
        ], ['from_country.*' => 'Bitte das Land des Starts wählen.', 'to_country.*' => 'Bitte das Land des Ziels wählen.', 'nodes.*.in' => 'Eine gewählte Station passt nicht zum Verkehrsträger.']);
        $name = trim((string) ($d['name'] ?? '')) ?: \App\Modules\LogisticsRadar\Services\LogisticsRouteImport::compose(['from' => [$d['from_country'], $d['from_place'] ?? null], 'to' => [$d['to_country'], $d['to_place'] ?? null]]);
        \App\Modules\LogisticsRadar\Models\LogisticsRoute::create(['user_id' => $request->user()->id, 'name' => $name, 'mode' => $mode, 'importance' => $d['importance'], 'nodes' => array_values($d['nodes'] ?? []),
            'from_country' => $d['from_country'], 'from_place' => $d['from_place'] ?? null, 'to_country' => $d['to_country'], 'to_place' => $d['to_place'] ?? null]);

        return redirect()->route('logistics.routes')->with('ok', 'Strecke gespeichert.');
    }

    public function routeTemplate(string $format, \App\Modules\LogisticsRadar\Services\LogisticsRouteImportTemplate $t)
    {
        if ($format === 'csv') {
            return response($t->csv(), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="strecken-vorlage.csv"']);
        }

        return response()->download($t->xlsx(), 'strecken-vorlage.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    /** Datei prüfen (schreibt nichts); das Ergebnis liegt nur in der Sitzung des Nutzers, bis er bestätigt. */
    public function routeImportUpload(Request $request, \App\Modules\LogisticsRadar\Services\LogisticsRouteImport $import)
    {
        $fail = fn (string $m) => redirect()->route('logistics.routes')->withErrors(['datei' => $m]);
        $file = $request->file('datei');
        $maxKb = (int) config('logistics.import.max_kb');
        if (! $file) {
            return $fail('Bitte eine Datei auswählen.');
        }
        if (! $file->isValid()) {
            return $fail(in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'Die Datei ist zu groß (höchstens '.($maxKb / 1024).' MB).' : 'Die Datei konnte nicht hochgeladen werden. Bitte noch einmal versuchen.');
        }
        if ($file->getSize() > $maxKb * 1024) {
            return $fail('Die Datei ist zu groß (höchstens '.($maxKb / 1024).' MB).');
        }
        $uid = $request->user()->id;
        $existing = \App\Modules\LogisticsRadar\Models\LogisticsRoute::where('user_id', $uid)->get(['name', 'mode'])->map(fn ($r) => $import->key($r->name, $r->mode))->all();
        $result = $import->parse($file->getRealPath(), $file->getClientOriginalExtension(), $existing);
        $request->session()->put('route_import', ['user' => $uid, 'file' => mb_substr(basename((string) $file->getClientOriginalName()), 0, 80), 'result' => $result]);

        return redirect()->route('logistics.routes.import');
    }

    public function routeImportPreview(Request $request, LogisticsNodes $nodes)
    {
        $s = $request->session()->get('route_import');
        if (! $s || $s['user'] !== $request->user()->id) {
            return redirect()->route('logistics.routes');
        }
        $room = max(0, (int) config('logistics.import.max_routes') - \App\Modules\LogisticsRadar\Models\LogisticsRoute::where('user_id', $request->user()->id)->count());
        $names = collect($nodes->catalog())->flatMap(fn ($x) => $x)->all();

        return view('logistics.routes-import', ['file' => $s['file'], 'r' => $s['result'], 'room' => $room, 'nodeNames' => $names, 'modes' => config('logisticsradar_methodik.modes'), 'radarKey' => 'logistics']);
    }

    public function routeImportConfirm(Request $request, \App\Modules\LogisticsRadar\Services\LogisticsRouteImport $import)
    {
        $s = $request->session()->pull('route_import');
        if (! $s || $s['user'] !== $request->user()->id || ! empty($s['result']['fatal'])) {
            return redirect()->route('logistics.routes');
        }
        $uid = $request->user()->id;
        $have = \App\Modules\LogisticsRadar\Models\LogisticsRoute::where('user_id', $uid)->get(['name', 'mode'])->map(fn ($r) => $import->key($r->name, $r->mode))->flip();
        $room = max(0, (int) config('logistics.import.max_routes') - $have->count());
        $made = 0;
        $skipped = 0;
        \Illuminate\Support\Facades\DB::transaction(function () use ($s, $uid, $import, &$have, &$room, &$made, &$skipped) {
            foreach ($s['result']['rows'] as $r) {
                $k = $import->key($r['name'], $r['mode']);
                if ($have->has($k) || $room <= 0) {
                    $skipped++;

                    continue;
                }
                \App\Modules\LogisticsRadar\Models\LogisticsRoute::create(['user_id' => $uid, 'name' => $r['name'], 'mode' => $r['mode'], 'importance' => $r['importance'], 'nodes' => $r['nodes'],
                    'from_country' => $r['from_country'] ?? null, 'from_place' => $r['from_place'] ?? null, 'to_country' => $r['to_country'] ?? null, 'to_place' => $r['to_place'] ?? null]);
                $have->put($k, 0);
                $room--;
                $made++;
            }
        });

        return redirect()->route('logistics.routes')->with('ok', $made.' '.($made === 1 ? 'Strecke' : 'Strecken').' importiert.'.($skipped ? ' '.$skipped.' übersprungen (bereits vorhanden oder Höchstzahl erreicht).' : ''));
    }

    public function routeImportDiscard(Request $request)
    {
        $request->session()->forget('route_import');

        return redirect()->route('logistics.routes');
    }

    /** Strecke ändern (Name, Start, Ziel, Wichtigkeit) – nur der Besitzer. */
    public function routeEdit(Request $request, \App\Modules\LogisticsRadar\Models\LogisticsRoute $route)
    {
        abort_unless($route->user_id === $request->user()->id, 404);

        return view('logistics.route-edit', ['alertLevel' => \App\Models\LevelAlert::where(['user_id' => $request->user()->id, 'radar' => 'logistics', 'subject' => 'route:'.$route->id])->value('min_level'), 'route' => $route, 'countries' => config('supplier.countries'), 'modes' => config('logisticsradar_methodik.modes'), 'radarKey' => 'logistics']);
    }

    public function routeUpdate(Request $request, \App\Modules\LogisticsRadar\Models\LogisticsRoute $route)
    {
        abort_unless($route->user_id === $request->user()->id, 403);
        $country = ['sometimes', \Illuminate\Validation\Rule::in(array_keys(config('supplier.countries')))];
        $d = $request->validate([
            'importance' => ['sometimes', 'in:high,mid,low'], 'name' => ['sometimes', 'required', 'string', 'max:80'],
            'from_country' => $country, 'from_place' => ['sometimes', 'nullable', 'string', 'max:80'], 'to_country' => $country, 'to_place' => ['sometimes', 'nullable', 'string', 'max:80'],
        ], ['name.required' => 'Bitte einen Namen eingeben.', 'from_country.*' => 'Bitte das Land des Starts wählen.', 'to_country.*' => 'Bitte das Land des Ziels wählen.']);
        $route->update($d);

        return back()->with('ok', 'Gespeichert.');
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
