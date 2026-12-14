<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\LevelAlert;
use App\Modules\SupplierRadar\Models\Supplier;
use App\Modules\SupplierRadar\Models\SupplierDocument;
use App\Modules\SupplierRadar\Services\SupplierCategories;
use App\Modules\SupplierRadar\Services\SupplierDocs;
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
            'findings' => array_values(array_filter(app(\App\Modules\SupplierRadar\Services\DataQuality::class)->forUser($request->user()->id), fn ($f) => $f['kind'] === 'supplier')),
            'docs' => app(SupplierDocs::class)->summaries($request->user()->id, array_column($rows, 'id')),
            'rows' => $rows, 'series' => $trend->series(array_column($rows, 'id')), 'countries' => config('supplier.countries'), 'categories' => SupplierCategories::all(), 'radarKey' => 'supplier',
            'alerts' => LevelAlert::where('user_id', $request->user()->id)->where('radar', 'supplier')->pluck('min_level', 'subject')->all(),
        ]);
    }

    public function template(string $format, \App\Modules\SupplierRadar\Services\SupplierImportTemplate $t)
    {
        if ($format === 'csv') {
            return response($t->csv(), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="lieferanten-vorlage.csv"']);
        }
        $path = $t->xlsx();

        return response()->download($path, 'lieferanten-vorlage.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    /** Datei prüfen (schreibt nichts); das Ergebnis liegt nur in der Sitzung des Nutzers, bis er bestätigt. */
    public function importUpload(Request $request, \App\Modules\SupplierRadar\Services\SupplierImport $import)
    {
        $fail = fn (string $m) => redirect()->route('supplier.list')->withErrors(['datei' => $m]);
        $file = $request->file('datei');
        $maxKb = (int) config('supplier.import.max_kb');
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
        $existing = Supplier::where('user_id', $uid)->get(['name', 'country'])->map(fn ($s) => $import->key($s->name, $s->country))->all();
        $result = $import->parse($file->getRealPath(), $file->getClientOriginalExtension(), $existing);
        $request->session()->put('supplier_import', ['user' => $uid, 'file' => mb_substr(basename((string) $file->getClientOriginalName()), 0, 80), 'result' => $result]);

        return redirect()->route('supplier.import');
    }

    public function importPreview(Request $request)
    {
        $s = $request->session()->get('supplier_import');
        if (! $s || $s['user'] !== $request->user()->id) {
            return redirect()->route('supplier.list');
        }
        $room = max(0, (int) config('supplier.import.max_suppliers') - Supplier::where('user_id', $request->user()->id)->count());

        return view('supplier.import', ['file' => $s['file'], 'r' => $s['result'], 'room' => $room, 'countries' => config('supplier.countries'), 'radarKey' => 'supplier']);
    }

    public function importConfirm(Request $request, \App\Modules\SupplierRadar\Services\SupplierImport $import)
    {
        $s = $request->session()->pull('supplier_import');
        if (! $s || $s['user'] !== $request->user()->id || ! empty($s['result']['fatal'])) {
            return redirect()->route('supplier.list');
        }
        $uid = $request->user()->id;
        $have = Supplier::where('user_id', $uid)->get(['name', 'country'])->map(fn ($x) => $import->key($x->name, $x->country))->flip();
        $room = max(0, (int) config('supplier.import.max_suppliers') - $have->count());
        $made = 0;
        $skipped = 0;
        \Illuminate\Support\Facades\DB::transaction(function () use ($s, $uid, $import, &$have, &$room, &$made, &$skipped) {
            foreach ($s['result']['rows'] as $r) {
                $k = $import->key($r['name'], $r['country']);
                if ($have->has($k) || $room <= 0) {
                    $skipped++;

                    continue;
                }
                Supplier::create(['user_id' => $uid, 'name' => $r['name'], 'country' => $r['country'], 'place' => $r['place'], 'goods' => $r['goods'], 'category' => $r['category'] ?? null, 'importance' => $r['importance'], 'replacement' => $r['replacement'], 'share_pct' => $r['share_pct'] ?? null, 'stock_days' => $r['stock_days'], 'annual_spend' => $r['annual_spend'] ?? null, 'note' => $r['note']]);
                $have->put($k, 0);
                $room--;
                $made++;
            }
        });

        return redirect()->route('supplier.list')->with('ok', $made.' '.($made === 1 ? 'Lieferant' : 'Lieferanten').' importiert.'.($skipped ? ' '.$skipped.' übersprungen (bereits vorhanden oder Höchstzahl erreicht).' : ''));
    }

    public function importDiscard(Request $request)
    {
        $request->session()->forget('supplier_import');

        return redirect()->route('supplier.list');
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80'], 'country' => ['required', Rule::in(array_keys(config('supplier.countries')))],
            'place' => ['nullable', 'string', 'max:80'], 'goods' => ['nullable', 'string', 'max:120'], 'category' => ['nullable', Rule::in(array_keys(SupplierCategories::all()))], 'importance' => ['required', 'in:high,mid,low'], 'replacement' => ['nullable', 'boolean'],
            'share_pct' => ['nullable', 'integer', 'between:0,100'], 'stock_days' => ['nullable', 'integer', 'between:0,3650'], 'annual_spend' => ['nullable', 'integer', 'between:0,100000000000'],
        ], ['annual_spend.*' => 'Der Jahreseinkauf muss eine ganze Zahl in Euro sein (z. B. 250000, ohne Punkte und Währungszeichen).', 'share_pct.*' => 'Der Einkaufsanteil muss eine ganze Zahl von 0 bis 100 sein (in Prozent).', 'stock_days.*' => 'Die Lagerreichweite muss eine ganze Zahl von 0 bis 3650 sein (in Tagen).', 'name.required' => 'Bitte einen Namen für den Lieferanten eingeben.', 'country.*' => 'Bitte ein Land wählen.', 'category.*' => 'Bitte eine Warengruppe aus der Liste wählen.']);
        Supplier::create($d + ['user_id' => $request->user()->id, 'replacement' => $request->boolean('replacement')]);   // leere Felder werden zu null (Middleware ConvertEmptyStringsToNull)

        return redirect()->route('supplier.list')->with('ok', 'Lieferant gespeichert.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        abort_unless($supplier->user_id === $request->user()->id, 403);
        $d = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:80'], 'country' => ['sometimes', Rule::in(array_keys(config('supplier.countries')))], 'place' => ['sometimes', 'nullable', 'string', 'max:80'], 'goods' => ['sometimes', 'nullable', 'string', 'max:120'], 'category' => ['sometimes', 'nullable', Rule::in(array_keys(SupplierCategories::all()))], 'importance' => ['sometimes', 'in:high,mid,low'], 'replacement' => ['sometimes', 'in:0,1'], 'note' => ['sometimes', 'nullable', 'string', 'max:500'],
            'share_pct' => ['sometimes', 'nullable', 'integer', 'between:0,100'], 'stock_days' => ['sometimes', 'nullable', 'integer', 'between:0,3650'], 'annual_spend' => ['sometimes', 'nullable', 'integer', 'between:0,100000000000']], ['annual_spend.*' => 'Der Jahreseinkauf muss eine ganze Zahl in Euro sein (z. B. 250000, ohne Punkte und Währungszeichen).', 'share_pct.*' => 'Der Einkaufsanteil muss eine ganze Zahl von 0 bis 100 sein (in Prozent).', 'stock_days.*' => 'Die Lagerreichweite muss eine ganze Zahl von 0 bis 3650 sein (in Tagen).', 'name.required' => 'Bitte einen Namen eingeben.', 'country.*' => 'Bitte ein Land wählen.', 'category.*' => 'Bitte eine Warengruppe aus der Liste wählen.']);
        $supplier->update($d);

        return back();
    }

    /** Nur eigene Lieferanten – fremde Nummern verhalten sich wie nicht vorhanden (404). */
    private function own(Request $request, Supplier $supplier): Supplier
    {
        abort_unless($supplier->user_id === $request->user()->id, 404);

        return $supplier;
    }

    /** Scorecard: Außenlage, Nachweise (eigene Angaben), Ersatz, Notiz – alles nur für den Besitzer. */
    public function show(Request $request, Supplier $supplier, SupplierAssessment $a, \App\Modules\SupplierRadar\Services\SupplierTrend $trend)
    {
        $this->own($request, $supplier);
        $row = collect($a->forUser($request->user()->id))->firstWhere('id', $supplier->id);
        $today = now('Europe/Vienna')->startOfDay();
        $docs = SupplierDocument::where('user_id', $request->user()->id)->where('supplier_id', $supplier->id)->orderBy('valid_until')->get()
            ->map(fn ($d) => ['model' => $d, 'status' => SupplierDocs::status($d->valid_until, $today)]);

        return view('supplier.show', ['supplier' => $supplier, 'row' => $row, 'series' => $trend->series([$supplier->id]), 'docs' => $docs, 'summary' => SupplierDocs::summary($docs->pluck('status')->all()),
            'types' => config('supplier.documents.types'), 'categories' => SupplierCategories::all(), 'canCommodity' => $request->user()->canSeeRadar('commodity'), 'countries' => config('supplier.countries'), 'alertLevel' => LevelAlert::where(['user_id' => $request->user()->id, 'radar' => 'supplier', 'subject' => (string) $supplier->id])->value('min_level'), 'news' => \App\Modules\SupplierRadar\Services\SupplierNews::forCountries([$supplier->country])[$supplier->country], 'radarKey' => 'supplier']);
    }

    public function docStore(Request $request, Supplier $supplier)
    {
        $this->own($request, $supplier);
        $d = $request->validate([
            'type' => ['required', Rule::in(array_keys(config('supplier.documents.types')))], 'issuer' => ['nullable', 'string', 'max:80'], 'reference' => ['nullable', 'string', 'max:80'],
            'valid_until' => ['required', 'date_format:Y-m-d'], 'note' => ['nullable', 'string', 'max:300'],
        ], ['type.*' => 'Bitte eine Art wählen.', 'valid_until.*' => 'Bitte ein Datum „gültig bis“ angeben.']);
        SupplierDocument::create($d + ['user_id' => $request->user()->id, 'supplier_id' => $supplier->id]);

        return redirect()->route('supplier.show', $supplier)->with('ok', 'Nachweis gespeichert.');
    }

    public function docDelete(Request $request, Supplier $supplier, SupplierDocument $doc)
    {
        $this->own($request, $supplier);
        abort_unless($doc->user_id === $request->user()->id && $doc->supplier_id === $supplier->id, 404);
        $doc->delete();

        return redirect()->route('supplier.show', $supplier)->with('ok', 'Nachweis gelöscht.');
    }

    public function card(Request $request, Supplier $supplier, \App\Modules\SupplierRadar\Services\SupplierExport $export)
    {
        $this->own($request, $supplier);
        $name = 'lieferant-'.\Illuminate\Support\Str::slug($supplier->name).'-'.now('Europe/Vienna')->format('Y-m-d').'.pdf';

        return response($export->cardPdf($request->user()->id, $supplier, $request->user()->name ?: $request->user()->email), 200,
            ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store']);
    }

    public function delete(Request $request, Supplier $supplier)
    {
        abort_unless($supplier->user_id === $request->user()->id, 403);
        SupplierDocument::where('supplier_id', $supplier->id)->delete();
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
            'rows' => collect($list)->map(fn ($c) => $a->country($c) + ['suppliers' => $mine[$c]->map(fn ($x) => $x['name'].($x['what'] ? ' ('.$x['what'].')' : ''))->all()])->sortBy(fn ($r) => ['critical' => 0, 'elevated' => 1, 'watch' => 2, 'stable' => 3, 'unclear' => 4][$r['level']])->values()->all(),
            'world' => array_values(array_filter($a->world(), fn ($r) => in_array($r['level'], ['critical', 'elevated', 'watch'], true))), 'worldUnclear' => count(array_filter($a->world(), fn ($r) => $r['level'] === 'unclear')),
            'news' => \App\Modules\SupplierRadar\Services\SupplierNews::forCountries($list), 'detail' => $pick ? $a->country($pick) : null, 'lpi' => $pick ? app(SupplierBoard::class)->lpi($pick) : null, 'pick' => $pick, 'countries' => config('supplier.countries'), 'radarKey' => 'supplier',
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

    public function diligence(Request $request, \App\Modules\SupplierRadar\Services\SupplierDiligence $d)
    {
        return view('supplier.diligence', ['rows' => $d->rows($request->user()->id), 'radarKey' => 'supplier']);
    }

    public function diligenceExport(Request $request, string $format, \App\Modules\SupplierRadar\Services\SupplierDiligence $d)
    {
        $name = 'sorgfaltspflichten-'.now('Europe/Vienna')->format('Y-m-d').'.'.$format;
        $h = ['Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store'];

        return $format === 'csv'
            ? response($d->csv($request->user()->id), 200, $h + ['Content-Type' => 'text/csv; charset=UTF-8'])
            : response($d->pdf($request->user()->id, $request->user()->name ?: $request->user()->email), 200, $h + ['Content-Type' => 'application/pdf']);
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
