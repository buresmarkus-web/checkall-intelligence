<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\CommodityRadar\Services\CommodityAssessment;
use App\Modules\EnergyRadar\Services\EnergyAssessment;
use App\Modules\FreshRadar\Models\Action;
use App\Modules\FreshRadar\Risk\Labels;
use App\Support\Market;
use Illuminate\Http\Request;

/** Maßnahmen für Energie und Rohstoffe: eigene Liste (wie bei Obst & Gemüse) plus regelbasierte Vorschläge aus der aktuellen Handlung. */
class RadarActionController extends Controller
{
    private function subjects(string $radar, ?int $userId = null): array
    {
        return match ($radar) {
            'supplier' => $userId ? \App\Modules\SupplierRadar\Models\Supplier::where('user_id', $userId)->orderBy('name')->get()->mapWithKeys(fn ($s) => [(string) $s->id => $s->name.' ('.config("supplier.countries.{$s->country}", $s->country).')'])->all() : [],
            'energy' => collect(config('energyradar_methodik.carriers'))->map(fn ($c) => $c['name'])->all(),
            'logistics' => collect(config('logisticsradar_methodik.modes'))->map(fn ($m) => $m['name'])->all(),
            default => collect(config('commodities.items'))->map(fn ($i) => $i['name'])->all(),
        };
    }

    private function route(string $radar): string
    {
        return $radar.'.actions';
    }

    /** @return list<array{key:string,name:string,level:string,urgency:string,texts:list<string>}> */
    public function suggestions(string $radar, string $market, ?int $userId = null): array
    {
        $cfg = config('massnahmen');
        $out = [];
        if ($radar === 'energy') {
            foreach (app(EnergyAssessment::class)->forMarket($market)['carriers'] as $key => $c) {
                $texts = $cfg['energy'][$key][$c['urgency']] ?? [];
                if (in_array($c['urgency'], $cfg['urgencies'], true) && $texts) {
                    $out[] = ['key' => $key, 'name' => $c['name'], 'level' => $c['level'], 'urgency' => $c['urgency'], 'texts' => $texts];
                }
            }

            return $out;
        }
        if ($radar === 'logistics') {
            return $this->logisticsSuggestions($market, $userId);
        }
        if ($radar === 'supplier') {
            return $this->supplierSuggestions($userId);
        }
        $a = app(CommodityAssessment::class);
        $lage = $a->forMarket($market)['items'];
        $mine = $userId ? collect($a->mine($userId, $lage, (new \App\Modules\CommodityRadar\Services\CommodityBoard)->items('EUR'))['rows'])->keyBy('key') : collect();
        foreach ($lage as $key => $l) {
            $urgency = $mine->has($key) ? $mine[$key]['urgency'] : $l['urgency'];   // eigene Wichtigkeit, wenn auf „Meine Rohstoffe“
            if (! in_array($urgency, $cfg['urgencies'], true)) {
                continue;
            }
            $texts = $cfg['commodity']['default'][$urgency] ?? [];
            if (($l['vulnerability']['level'] ?? null) === 'high') {
                $texts = array_merge($texts, $cfg['commodity']['vulnerable']);
            }
            $out[] = ['key' => $key, 'name' => $l['name'], 'level' => $l['level'], 'urgency' => $urgency, 'texts' => $texts, 'mine' => $mine->has($key)];
        }
        usort($out, fn ($x, $y) => [$x['urgency'] === 'now' ? 0 : 1, empty($x['mine']) ? 1 : 0] <=> [$y['urgency'] === 'now' ? 0 : 1, empty($y['mine']) ? 1 : 0]);

        return array_slice($out, 0, 10);
    }

    /** Vorschläge je Lieferant (nur Handlung „Sofort prüfen“ und „Hohe Aufmerksamkeit“); Texte aus config/massnahmen.php. */
    private function supplierSuggestions(?int $userId): array
    {
        $cfg = config('massnahmen');
        $out = [];
        foreach ($userId ? app(\App\Modules\SupplierRadar\Services\SupplierAssessment::class)->forUser($userId) : [] as $r) {
            if (! in_array($r['urgency'], $cfg['urgencies'], true)) {
                continue;
            }
            $texts = $cfg['supplier'][$r['urgency']] ?? [];
            if (! $r['replacement']) {
                $texts = array_merge($texts, $cfg['supplier']['ohne_ersatz']);
            }
            $out[] = ['key' => (string) $r['id'], 'name' => $r['name'].' ('.$r['country_name'].')', 'level' => $r['level'], 'urgency' => $r['urgency'], 'texts' => $texts, 'mine' => true];
        }
        usort($out, fn ($x, $y) => ($x['urgency'] === 'now' ? 0 : 1) <=> ($y['urgency'] === 'now' ? 0 : 1));

        return $out;
    }

    /** Vorschläge je Verkehrsträger; hat der Kunde dort Strecken, zählt die höchste Handlung seiner Strecken (Lage × Wichtigkeit). */
    private function logisticsSuggestions(string $market, ?int $userId): array
    {
        $cfg = config('massnahmen');
        $lage = app(\App\Modules\LogisticsRadar\Services\LogisticsAssessment::class)->forMarket($market);
        $routes = $userId ? collect(app(\App\Modules\LogisticsRadar\Services\LogisticsRouteAssessor::class)->forUser($userId, $market, $lage))->groupBy('mode') : collect();
        $rank = ['now' => 0, 'high' => 1, 'normal' => 2, 'data' => 3];
        $out = [];
        foreach ($lage['modes'] as $key => $m) {
            $urgency = $m['urgency'];
            $mine = $routes->get($key, collect());
            foreach ($mine as $r) {
                if (($rank[$r['urgency']] ?? 9) < ($rank[$urgency] ?? 9)) {
                    $urgency = $r['urgency'];
                }
            }
            if (! in_array($urgency, $cfg['urgencies'], true)) {
                continue;
            }
            $texts = $cfg['logistics'][$key][$urgency] ?? $cfg['logistics']['default'][$urgency] ?? [];
            $out[] = ['key' => $key, 'name' => $m['name'], 'level' => $m['level'], 'urgency' => $urgency, 'texts' => $texts, 'mine' => $mine->isNotEmpty()];
        }
        usort($out, fn ($x, $y) => [$x['urgency'] === 'now' ? 0 : 1, empty($x['mine']) ? 1 : 0] <=> [$y['urgency'] === 'now' ? 0 : 1, empty($y['mine']) ? 1 : 0]);

        return $out;
    }

    public function index(Request $request, string $radar)
    {
        abort_unless(in_array($radar, ['energy', 'commodity', 'logistics', 'supplier'], true), 404);
        $me = $request->user()->id;
        $status = array_key_exists($request->query('status'), Action::STATUS) ? $request->query('status') : null;
        $list = Action::ofRadar($radar)->visibleTo($me)->with('user')->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', 'done'))
            ->orderByRaw('due_date is null')->orderBy('due_date')->get();

        return view('radar.actions', [
            'radar' => $radar, 'radarKey' => $radar, 'list' => $list, 'status' => $status, 'me' => $me, 'subjects' => $this->subjects($radar, $me),
            'subjectLabel' => ['energy' => 'Energieträger', 'logistics' => 'Verkehrsträger', 'supplier' => 'Lieferant'][$radar] ?? 'Rohstoff', 'preselect' => $request->query('thema'), 'route' => $this->route($radar),
            'suggestions' => $this->suggestions($radar, Market::current(), $me), 'version' => config('massnahmen.version'),
        ]);
    }

    public function store(Request $request, string $radar)
    {
        abort_unless(in_array($radar, ['energy', 'commodity', 'logistics', 'supplier'], true), 404);
        $d = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'product_key' => ['nullable', 'string', 'in:'.implode(',', array_keys($this->subjects($radar, $request->user()->id)))],
            'owner' => ['nullable', 'string', 'max:80'], 'due_date' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:1000'], 'shared' => ['nullable', 'boolean'],
        ]);
        Action::create($d + ['radar' => $radar, 'user_id' => $request->user()->id, 'shared' => $request->boolean('shared'), 'status' => 'open']);

        return redirect()->route($this->route($radar))->with('ok', 'Maßnahme angelegt.');
    }

    public function status(Request $request, Action $action)
    {
        abort_unless($action->user_id === $request->user()->id || $action->shared, 403);
        $action->update($request->validate(['status' => ['required', 'in:open,doing,done']]));

        return back();
    }

    public function destroy(Request $request, Action $action)
    {
        abort_unless($action->user_id === $request->user()->id, 403);
        $action->delete();

        return back();
    }
}
