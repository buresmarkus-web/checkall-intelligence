<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\LevelAlert;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Services\SupplierAssessment;
use App\Modules\SupplierRadar\Services\SupplierBoard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** SupplierRadar (Beta): Lage am Standort der eigenen Lieferanten – Orte und Länder, nicht Firmen. */
class SupplierController extends Controller
{
    public function today(Request $request, SupplierAssessment $a, SupplierBoard $board, \App\Modules\SupplierRadar\Services\SupplierTrend $trend)
    {
        $rows = $a->forUser($request->user()->id);

        return view('supplier.today', ['rows' => $rows, 'series' => $trend->series(array_column($rows, 'id')), 'asof' => $board->fetchedAt(), 'radarKey' => 'supplier']);
    }

    public function suppliers(Request $request, SupplierAssessment $a, \App\Modules\SupplierRadar\Services\SupplierTrend $trend)
    {
        $rows = $a->forUser($request->user()->id);

        return view('supplier.list', [
            'rows' => $rows, 'series' => $trend->series(array_column($rows, 'id')), 'countries' => config('supplier.countries'), 'radarKey' => 'supplier',
            'alerts' => LevelAlert::where('user_id', $request->user()->id)->where('radar', 'supplier')->pluck('min_level', 'subject')->all(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80'], 'country' => ['required', Rule::in(array_keys(config('supplier.countries')))],
            'place' => ['nullable', 'string', 'max:80'], 'goods' => ['nullable', 'string', 'max:120'], 'importance' => ['required', 'in:high,mid,low'], 'replacement' => ['nullable', 'boolean'],
        ], ['name.required' => 'Bitte einen Namen für den Lieferanten eingeben.', 'country.*' => 'Bitte ein Land wählen.']);
        Supplier::create($d + ['user_id' => $request->user()->id, 'replacement' => $request->boolean('replacement')]);

        return redirect()->route('supplier.list')->with('ok', 'Lieferant gespeichert.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        abort_unless($supplier->user_id === $request->user()->id, 403);
        $d = $request->validate(['importance' => ['sometimes', 'in:high,mid,low'], 'replacement' => ['sometimes', 'in:0,1']]);
        $supplier->update($d);

        return back();
    }

    public function delete(Request $request, Supplier $supplier)
    {
        abort_unless($supplier->user_id === $request->user()->id, 403);
        LevelAlert::where(['user_id' => $request->user()->id, 'radar' => 'supplier', 'subject' => (string) $supplier->id])->delete();
        $supplier->delete();

        return back()->with('ok', 'Lieferant gelöscht.');
    }

    public function countries(Request $request, SupplierAssessment $a)
    {
        $mine = collect($a->forUser($request->user()->id))->groupBy('country');
        $iso = strtoupper((string) $request->query('land', ''));
        $pick = isset(config('supplier.countries')[$iso]) ? $iso : null;
        $list = $mine->keys()->all();

        return view('supplier.countries', [
            'rows' => collect($list)->map(fn ($c) => $a->country($c) + ['suppliers' => $mine[$c]->pluck('name')->all()])->sortBy(fn ($r) => ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'stable' => 3, 'unclear' => 4][$r['level']])->values()->all(),
            'world' => array_values(array_filter($a->world(), fn ($r) => in_array($r['level'], ['critical', 'elevated', 'watch'], true))), 'worldUnclear' => count(array_filter($a->world(), fn ($r) => $r['level'] === 'unclear')),
            'detail' => $pick ? $a->country($pick) : null, 'lpi' => $pick ? app(SupplierBoard::class)->lpi($pick) : null, 'pick' => $pick, 'countries' => config('supplier.countries'), 'radarKey' => 'supplier',
        ]);
    }

    /** Ausfall-Szenario: Land wählen → betroffene Lieferanten, die anderen Länder der Lieferanten mit aktueller Lage, allgemeine Prüfpunkte. Keine Prognose, keine Empfehlung. */
    public function scenario(Request $request, SupplierAssessment $a)
    {
        $iso = strtoupper((string) $request->query('land', ''));
        $valid = isset(config('supplier.countries')[$iso]);
        $all = collect($a->forUser($request->user()->id));
        $result = null;
        if ($valid) {
            $result = ['country' => $a->country($iso), 'affected' => $all->where('country', $iso)->values()->all(),
                'others' => $all->where('country', '!=', $iso)->groupBy('country')->map(fn ($g, $c) => $a->country($c) + ['suppliers' => $g->pluck('name')->all()])->sortBy(fn ($r) => ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'stable' => 3, 'unclear' => 4][$r['level']])->values()->all()];
        }

        return view('supplier.scenario', ['countries' => config('supplier.countries'), 'pick' => $valid ? $iso : null, 'result' => $result, 'texts' => config('massnahmen.supplier.szenario'), 'radarKey' => 'supplier']);
    }

    public function export(Request $request, string $format, \App\Modules\SupplierRadar\Services\SupplierExport $export)
    {
        $name = 'lieferanten-lage-'.now('Europe/Vienna')->format('Y-m-d').'.'.$format;
        $headers = ['Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store'];

        return $format === 'csv'
            ? response($export->csv($request->user()->id), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8'])
            : response($export->pdf($request->user()->id, $request->user()->name ?: $request->user()->email), 200, $headers + ['Content-Type' => 'application/pdf']);
    }

    public function ai()
    {
        $g = \App\Modules\FreshRadar\Ai\AiGroups::get('lieferanten');
        $fns = [];
        foreach (\App\Modules\FreshRadar\Ai\AiGroups::functions('lieferanten') as $fn) {
            $fns[$fn] = \App\Modules\FreshRadar\Models\AiRun::where('group', 'lieferanten')->where('function', $fn)->where('status', 'ok')->latest('started_at')->first();
        }

        return view('supplier.ai', ['groups' => [['key' => 'lieferanten', 'name' => $g['name'], 'functions' => $fns]], 'names' => config('supplier.countries'),
            'aiOff' => ! \App\Modules\FreshRadar\Models\AiSwitch::enabled('supplier'), 'radarKey' => 'supplier']);
    }

    public function explain()
    {
        return view('supplier.explain', ['radarKey' => 'supplier']);
    }
}
