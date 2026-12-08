<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\CommodityRadar\Services\CommodityBoard;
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

    public function today(Request $request, CommodityBoard $board)
    {
        $c = $this->ctx($request);
        $items = $board->items($c['cur']);

        return view('commodity.today', $c + ['items' => $items, 'indices' => $board->indices(), 'movers' => $board->movers($items), 'groups' => config('commodities.groups')]);
    }

    public function list(Request $request, CommodityBoard $board)
    {
        $c = $this->ctx($request);
        $group = array_key_exists($request->query('gruppe'), config('commodities.groups')) ? $request->query('gruppe') : null;
        $items = collect($board->items($c['cur']))->when($group, fn ($x) => $x->where('group', $group));

        return view('commodity.list', $c + ['items' => $items->all(), 'group' => $group, 'groups' => config('commodities.groups'), 'q' => trim((string) $request->query('q'))]);
    }

    public function show(Request $request, CommodityBoard $board, string $key)
    {
        $c = $this->ctx($request);
        $item = $board->one($key, $c['cur']);
        abort_if($item === null, 404);
        $years = in_array((int) $request->query('j'), [1, 3, 5, 10], true) ? (int) $request->query('j') : 5;

        return view('commodity.show', $c + ['item' => $item, 'years' => $years, 'groups' => config('commodities.groups'), 'fetched' => $board->fetchedAt()]);
    }

    public function explain()
    {
        return view('commodity.explain', ['radarKey' => 'commodity']);
    }
}
