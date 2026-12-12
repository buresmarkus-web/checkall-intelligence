<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\CommodityRadar\Models\CommodityWatch;
use App\Modules\CommodityRadar\Services\CommodityAlertRunner;
use App\Modules\CommodityRadar\Services\CommodityAssessment;
use App\Modules\CommodityRadar\Services\CommodityBoard;
use App\Modules\CommodityRadar\Services\CommodityTrend;
use App\Support\Market;
use Illuminate\Http\Request;

/** CommodityRadar, Schritt 1: Rohstoffpreise (Monatswerte) und ihre Veränderung. Lagebewertung folgt mit Methodik 1.0.0. */
class CommodityController extends Controller
{
    private function ctx(Request $request): array
    {
        $market = Market::current();
        $usd = $request->query('w') === 'usd';

        return ['market' => $market, 'profile' => config("markets.markets.$market"), 'usd' => $usd, 'cur' => (new CommodityBoard)->currencyFor($market, $usd),
            'isAdmin' => $request->user()->isAdmin(), 'radarKey' => 'commodity'];
    }

    public function today(Request $request, CommodityBoard $board, CommodityAssessment $assessment, CommodityTrend $trend)
    {
        $c = $this->ctx($request);
        $items = $board->items($c['cur']);
        $lage = $assessment->forMarket($c['market']);

        return view('commodity.today', $c + [
            'items' => $items, 'indices' => $board->indices(), 'movers' => $board->movers($items), 'groups' => config('commodities.groups'),
            'lage' => $lage, 'trend' => $trend->changes($c['market'], collect($lage['items'])->pluck('name', 'key')->all()),
            'mine' => $assessment->mine($request->user()->id, $lage['items'], $items),
        ]);
    }

    /** Industriematerialien (Erzeugerpreise der Industrie, Eurostat): Lage je Materialgruppe im gewählten Markt. */
    public function materials(Request $request, \App\Modules\EconomyRadar\Services\EconomyBoard $board)
    {
        $market = Market::current();

        return view('commodity.materials', ['market' => $market, 'profile' => config("markets.markets.$market"), 'rows' => $board->materials($market), 'version' => config('economyradar_methodik.version'), 'radarKey' => 'commodity']);
    }

    /** Gartenbau: Einfuhr Blumen/Pflanzen (Eurostat Comext) und Dünger-Erzeugerpreise – Lage statt Preise; fehlende Preisquellen sind als Datenlücke genannt. */
    public function horticulture(Request $request, \App\Modules\EconomyRadar\Services\GartenbauBoard $board)
    {
        $market = Market::current();

        return view('commodity.horticulture', ['market' => $market, 'profile' => config("markets.markets.$market"), 'b' => $board->forMarket($market), 'version' => config('gartenbau_methodik.version'), 'radarKey' => 'commodity']);
    }

    public function list(Request $request, CommodityBoard $board, CommodityAssessment $assessment)
    {
        $c = $this->ctx($request);
        $group = array_key_exists($request->query('gruppe'), config('commodities.groups')) ? $request->query('gruppe') : null;
        $items = collect($board->items($c['cur']))->when($group, fn ($x) => $x->where('group', $group));

        return view('commodity.list', $c + ['lage' => $assessment->forMarket($c['market']), 'items' => $items->all(), 'group' => $group, 'groups' => config('commodities.groups'), 'q' => trim((string) $request->query('q'))]);
    }

    /** Lage und Anfälligkeit je Rohstoff in den Märkten des Kontos nebeneinander (Weltmarktpreise sind für alle gleich; Lage, Währung und Herkunft unterscheiden sich). */
    public function compare(Request $request, CommodityAssessment $assessment)
    {
        $markets = $request->user()->marketKeys();
        $by = [];
        foreach ($markets as $m) {
            $by[$m] = $assessment->forMarket($m)['items'];
        }
        $names = collect(config('commodities.items'))->map(fn ($i) => $i['name']);
        $rows = $names->map(fn ($n, $key) => ['key' => $key, 'name' => $n, 'group' => config("commodities.items.$key.group"), 'cells' => collect($markets)->mapWithKeys(fn ($m) => [$m => $by[$m][$key] ?? null])->all()]);

        return view('commodity.compare', ['markets' => $markets, 'rows' => $rows->values()->all(), 'groups' => config('commodities.groups'), 'radarKey' => 'commodity']);
    }

    public function show(Request $request, CommodityBoard $board, CommodityAssessment $assessment, string $key)
    {
        $c = $this->ctx($request);
        $item = $board->one($key, $c['cur']);
        abort_if($item === null, 404);
        $years = in_array((int) $request->query('j'), [1, 3, 5, 10], true) ? (int) $request->query('j') : 5;

        $lage = $assessment->forMarket($c['market'])['items'][$key];
        $watch = CommodityWatch::where(['user_id' => $request->user()->id, 'commodity' => $key])->first();
        $engine = $assessment->engine();
        $impact = $engine->impactFromShare($watch?->cost_share);

        return view('commodity.show', $c + ['lage' => $lage + ['urgency' => $engine->urgency($lage['level'], $impact), 'impact' => $impact], 'origin' => $board->origin($c['market'], $key), 'watch' => $watch, 'item' => $item, 'years' => $years, 'groups' => config('commodities.groups'), 'fetched' => $board->fetchedAt()]);
    }

    /** Rohstoff in „Meine Rohstoffe“ aufnehmen oder entfernen. */
    public function toggleWatch(Request $request, string $key)
    {
        abort_unless(config("commodities.items.$key"), 404);
        $w = CommodityWatch::where(['user_id' => $request->user()->id, 'commodity' => $key]);
        $w->exists() ? $w->delete() : CommodityWatch::create(['user_id' => $request->user()->id, 'commodity' => $key]);

        return back();
    }

    /** Kostenanteil (in % der Materialkosten) eintragen; leer = Angabe löschen. */
    public function setShare(Request $request, string $key)
    {
        abort_unless(config("commodities.items.$key"), 404);
        $raw = str_replace(',', '.', trim((string) $request->input('cost_share')));
        $share = $raw === '' ? null : (float) $raw;
        validator(['s' => $raw === '' ? null : $raw], ['s' => ['nullable', 'numeric', 'min:0.1', 'max:100']], ['s.*' => 'Bitte einen Anteil zwischen 0,1 und 100 Prozent eingeben.'])->validate();
        CommodityWatch::updateOrCreate(['user_id' => $request->user()->id, 'commodity' => $key], ['cost_share' => $share]);

        return back()->with('ok', $share === null ? 'Kostenanteil gelöscht.' : 'Kostenanteil gespeichert.');
    }

    /** Preisalarm je Rohstoff: Schwelle (Preisänderung zum Vormonat in %) und Richtung; „aus“ löscht die Schwelle. Der Rohstoff kommt dabei auf die Liste. */
    public function setAlert(Request $request, string $key)
    {
        abort_unless(config("commodities.items.$key"), 404);
        $data = $request->validate([
            'alert_pct' => ['nullable', 'in:,0,'.implode(',', array_map(fn ($p) => (string) (int) $p, CommodityAlertRunner::PRESETS))],
            'alert_dir' => ['nullable', 'in:'.implode(',', array_keys(CommodityAlertRunner::DIRECTIONS))],
        ], ['*' => 'Bitte eine der angebotenen Schwellen wählen.']);
        $pct = ($data['alert_pct'] ?? '') === '' || $data['alert_pct'] === '0' ? null : (float) $data['alert_pct'];
        CommodityWatch::updateOrCreate(['user_id' => $request->user()->id, 'commodity' => $key],
            ['alert_pct' => $pct, 'alert_dir' => $data['alert_dir'] ?? 'both', 'alert_last_period' => null]);

        return back()->with('ok', $pct === null ? 'Preisalarm ausgeschaltet.' : 'Preisalarm gespeichert: Sie bekommen eine E-Mail, sobald ein neuer Monatswert die Schwelle erreicht.');
    }

    public function ai()
    {
        $g = \App\Modules\FreshRadar\Ai\AiGroups::get('rohstoffe');
        $fns = [];
        foreach (\App\Modules\FreshRadar\Ai\AiGroups::functions('rohstoffe') as $fn) {
            $fns[$fn] = \App\Modules\FreshRadar\Models\AiRun::where('group', 'rohstoffe')->where('function', $fn)->where('status', 'ok')->latest('started_at')->first();
        }

        return view('commodity.ai', [
            'groups' => [['key' => 'rohstoffe', 'name' => $g['name'], 'functions' => $fns]],
            'names' => collect(config('commodities.items'))->map(fn ($i) => $i['name'])->all(),
            'aiOff' => ! \App\Modules\FreshRadar\Models\AiSwitch::enabled('commodity'), 'radarKey' => 'commodity',
        ]);
    }

    public function export(Request $request, string $format, \App\Modules\CommodityRadar\Services\CommodityExport $export)
    {
        $market = Market::current();
        $name = 'rohstoffe-lage-'.strtolower($market).'-'.now('Europe/Vienna')->format('Y-m-d').'.'.$format;
        $headers = ['Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store'];
        $usd = $request->query('w') === 'usd';

        return $format === 'csv'
            ? response($export->csv($market, $request->user()->id, $usd), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8'])
            : response($export->pdf($market, $request->user()->id, $request->user()->name ?: $request->user()->email, $usd), 200, $headers + ['Content-Type' => 'application/pdf']);
    }

    public function explain()
    {
        return view('commodity.explain', ['radarKey' => 'commodity']);
    }
}
