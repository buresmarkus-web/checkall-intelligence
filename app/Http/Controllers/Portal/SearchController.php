<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\LogisticsRadar\Models\LogisticsRoute;
use App\Modules\LogisticsRadar\Services\LogisticsNodes;
use App\Support\Radars;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Globale Suche über alles, was das Konto sehen darf: Sorten, Rohstoffe, Energieträger, Verkehrsträger, Knoten und eigene Strecken. */
class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $u = $request->user();
        $radars = Radars::of($u);
        $groups = [];
        if (mb_strlen($q) >= 2) {
            $hit = fn (string $name) => Str::contains(Str::lower($name), Str::lower($q));
            $add = function (string $title, array $items) use (&$groups) {
                if ($items) {
                    $groups[] = ['title' => $title, 'items' => array_slice($items, 0, 12)];
                }
            };
            if (in_array('fresh', $radars, true)) {
                $add('Obst & Gemüse', collect(Product::displayNames(true)->all())->filter(fn ($n) => $hit($n))->map(fn ($n, $k) => ['name' => $n, 'url' => route('app.product', $k)])->values()->all());
            }
            if (in_array('commodity', $radars, true)) {
                $add('Rohstoffe', collect(config('commodities.items'))->filter(fn ($i) => $hit($i['name']))->map(fn ($i, $k) => ['name' => $i['name'], 'url' => route('commodity.show', $k)])->values()->all());
            }
            if (in_array('energy', $radars, true)) {
                $add('Energie', collect(config('energyradar_methodik.carriers'))->filter(fn ($c) => $hit($c['name']))->map(fn ($c) => ['name' => $c['name'], 'url' => route('energy.carriers')])->values()->all());
            }
            if (in_array('supplier', $radars, true)) {
                $add('Meine Lieferanten', \App\Modules\SupplierRadar\Models\Supplier::where('user_id', $u->id)->get()->filter(fn ($s) => $hit($s->name))->map(fn ($s) => ['name' => $s->name, 'url' => route('supplier.list')])->values()->all());
                $add('Länder', collect(config('supplier.countries'))->filter(fn ($n) => $hit($n))->map(fn ($n, $iso) => ['name' => $n, 'url' => route('supplier.countries', ['land' => $iso])])->values()->all());
            }
            if (in_array('logistics', $radars, true)) {
                $add('Verkehrsträger', collect(config('logisticsradar_methodik.modes'))->filter(fn ($m) => $hit($m['name']))->map(fn ($m) => ['name' => $m['name'], 'url' => route('logistics.modes')])->values()->all());
                $add('Stationen (Szenario)', collect(app(LogisticsNodes::class)->all())->filter(fn ($n) => $hit($n['name']))->map(fn ($n) => ['name' => $n['name'], 'url' => route('logistics.scenario', ['knoten' => $n['key']])])->values()->all());
                $add('Meine Strecken', LogisticsRoute::where('user_id', $u->id)->get()->filter(fn ($r) => $hit($r->name))->map(fn ($r) => ['name' => $r->name, 'url' => route('logistics.routes')])->values()->all());
            }
        }

        return view('app.search', ['q' => $q, 'groups' => $groups]);
    }
}
