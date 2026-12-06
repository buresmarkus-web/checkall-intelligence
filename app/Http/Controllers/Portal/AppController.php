<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Services\DecisionBoard;
use App\Modules\FreshRadar\Services\MarketBoard;
use App\Modules\FreshRadar\Services\ReferenceData;
use App\Modules\FreshRadar\Services\RegionBoard;
use App\Modules\FreshRadar\Services\WeatherBoard;
use App\Modules\FreshRadar\Services\WeatherMap;
use Illuminate\Http\Request;

/** Benutzerseite (Lesezugriff). Alle angemeldeten Benutzer sehen derzeit alle Dashboards; Einschränkungen folgen später. */
class AppController extends Controller
{
    public function home()
    {
        $available = collect(config('radars'))->where('status', 'available');
        // Nur eine Warengruppe verfügbar: direkt dorthin, sonst Auswahl.
        if ($available->count() === 1 && ! empty($available->first()['home'])) {
            return redirect()->route($available->first()['home']);
        }

        return view('app.home', ['radars' => collect(config('radars'))]);
    }

    public function overview(Request $request, DecisionBoard $board)
    {
        $rows = $board->rows();
        $q = trim((string) $request->query('q', ''));
        $cat = $request->query('kategorie');
        $list = $rows
            ->when($q !== '', fn ($c) => $c->filter(fn ($x) => mb_stripos($x['product']->name_de, $q) !== false))
            ->when(in_array($cat, ['obst', 'gemuese'], true), fn ($c) => $c->filter(fn ($x) => $x['product']->category === $cat));
        $counts = $rows->groupBy(fn ($x) => $x['r']['level'] ?? 'unclear')->map->count();
        $at = $rows->first()['at'] ?? null;

        return view('app.overview', [
            'rows' => $list->values(), 'counts' => $counts, 'at' => $at, 'q' => $q, 'cat' => $cat,
            'climate' => app(ReferenceData::class)->climate(),
        ]);
    }

    public function decisions(Request $request, DecisionBoard $board)
    {
        $role = $request->query('rolle');
        $role = array_key_exists($role, DecisionBoard::ROLES) ? $role : null;

        return view('app.decisions', ['groups' => $board->grouped($role), 'role' => $role, 'roles' => DecisionBoard::ROLES, 'at' => Score::max('calculated_at')]);
    }

    public function regions(RegionBoard $regions)
    {
        return view('app.regions', ['countries' => $regions->countries(), 'at' => Score::max('calculated_at')]);
    }

    public function market(Request $request, MarketBoard $market)
    {
        $sort = in_array($request->query('sort'), ['import', 'share', 'hhi', 'name'], true) ? $request->query('sort') : 'import';
        $rows = $market->rows();
        // Datenlücken stehen immer am Ende der jeweiligen Sortierung.
        $key = fn ($r) => match ($sort) {
            'share' => $r['share']['value'] ?? null,
            'hhi' => $r['hhi']['value'] ?? null,
            'name' => null,
            default => $r['imports']['eur'] ?? null,
        };
        if ($sort !== 'name') {
            $rows = $rows->sortBy(fn ($r) => $key($r) === null ? PHP_FLOAT_MAX : ($sort === 'share' ? $key($r) : -$key($r)))->values();
        }

        return view('app.market', ['rows' => $rows, 'sort' => $sort]);
    }

    public function weather(Request $request, WeatherBoard $weather, WeatherMap $map)
    {
        $m = array_key_exists($request->query('karte'), WeatherMap::MAPS) ? $request->query('karte') : 'europa';
        $when = array_key_exists($request->query('zeit'), WeatherMap::WHEN) ? $request->query('zeit') : '7';
        $val = array_key_exists($request->query('wert'), WeatherMap::VALUE) ? $request->query('wert') : 'regen';

        return view('app.weather', ['countries' => $weather->countries(), 'map' => $map->build($m, $when, $val), 'sel' => ['karte' => $m, 'zeit' => $when, 'wert' => $val]]);
    }

    public function product(string $key)
    {
        $p = Product::where('key', $key)->where('active', true)->firstOrFail();
        $s = Score::where('product_id', $p->id)->latest('calculated_at')->first();
        $r = $s ? (is_array($s->result) ? $s->result : (json_decode($s->result, true) ?: [])) : [];

        return view('app.product', [
            'product' => $p, 'r' => $r, 'at' => $s?->calculated_at,
            'reference' => $r ? app(ReferenceData::class)->forProduct($p, $r) : [],
        ]);
    }

    public function ai()
    {
        $groups = [];
        foreach (config('freshradar_ki.groups') as $key => $g) {
            $fns = [];
            foreach (array_keys(config('freshradar_ki.functions')) as $fn) {
                $fns[$fn] = AiRun::where('group', $key)->where('function', $fn)->where('status', 'ok')->latest('started_at')->first();
            }
            $groups[] = ['key' => $key, 'name' => $g['name'], 'functions' => $fns];
        }

        return view('app.ai', ['groups' => $groups, 'names' => Product::pluck('name_de', 'key')]);
    }
}
