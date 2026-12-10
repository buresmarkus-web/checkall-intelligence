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
    public function today(Request $request, SupplierAssessment $a, SupplierBoard $board)
    {
        $rows = $a->forUser($request->user()->id);

        return view('supplier.today', ['rows' => $rows, 'asof' => $board->fetchedAt(), 'radarKey' => 'supplier']);
    }

    public function suppliers(Request $request, SupplierAssessment $a)
    {
        return view('supplier.list', [
            'rows' => $a->forUser($request->user()->id), 'countries' => config('supplier.countries'), 'radarKey' => 'supplier',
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
            'detail' => $pick ? $a->country($pick) : null, 'pick' => $pick, 'countries' => config('supplier.countries'), 'radarKey' => 'supplier',
        ]);
    }

    public function explain()
    {
        return view('supplier.explain', ['radarKey' => 'supplier']);
    }
}
