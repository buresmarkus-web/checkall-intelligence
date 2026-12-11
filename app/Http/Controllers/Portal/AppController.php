<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Services\DecisionBoard;
use App\Modules\FreshRadar\Models\Action;
use App\Modules\FreshRadar\Models\Watch;
use App\Modules\FreshRadar\Services\MarketBoard;
use App\Modules\FreshRadar\Services\ScenarioService;
use App\Modules\FreshRadar\Services\ReferenceData;
use App\Modules\FreshRadar\Services\TrendService;
use App\Modules\FreshRadar\Services\RegionBoard;
use App\Modules\FreshRadar\Services\WeatherBoard;
use App\Modules\FreshRadar\Services\WeatherMap;
use Illuminate\Http\Request;

/** Benutzerseite (Lesezugriff). Alle angemeldeten Benutzer sehen derzeit alle Dashboards; Einschränkungen folgen später. */
class AppController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        $all = collect(config('radars'));
        // Verfügbare Radare nur, wenn freigeschaltet; geplante Radare bleiben als Vorschau sichtbar.
        $allowed = $all->filter(fn ($r) => $r['status'] === 'planned' || $user->canSeeRadar($r['key']))->values();
        $open = $allowed->filter(fn ($r) => $r['status'] !== 'planned' && ! empty($r['home']));
        // Genau ein freigeschaltetes Radar: direkt dorthin, sonst Auswahl.
        if ($open->count() === 1) {
            return redirect()->route($open->first()['home']);
        }

        return view('app.home', ['economy' => $open->isEmpty() ? [] : app(\App\Modules\EconomyRadar\Services\EconomyBoard::class)->economy($user->marketKeys()[0] ?? config('markets.default', 'AT')), 'economyMarket' => config('markets.markets.'.($user->marketKeys()[0] ?? config('markets.default', 'AT')).'.name'), 'steps' => $open->isEmpty() ? [] : $this->firstSteps($user), 'quality' => $open->isEmpty() ? [] : $this->quality($user), 'overview' => $open->isEmpty() ? [] : app(\App\Support\WeeklyBriefing::class)->overview($user), 'radars' => $allowed, 'noneOpen' => $open->isEmpty(), 'denied' => session('radar_denied')]);
    }

    /** Hinweise zur Datenqualität der eigenen Lieferanten/Strecken (nur für Konten mit den Radaren): Anzahl und Link zur ersten betroffenen Liste. @return array{count:int,url:string}|array{} */
    private function quality(\App\Models\User $u): array
    {
        $sup = $u->canSeeRadar('supplier');
        $log = $u->canSeeRadar('logistics');
        if (! $sup && ! $log) {
            return [];
        }
        $f = array_filter(app(\App\Modules\SupplierRadar\Services\DataQuality::class)->forUser($u->id), fn ($x) => ($x['kind'] === 'supplier' && $sup) || ($x['kind'] === 'route' && $log));
        if ($f === []) {
            return [];
        }
        $first = reset($f);

        return ['count' => count($f), 'url' => $first['kind'] === 'supplier' ? route('supplier.list') : route('logistics.routes')];
    }

    /** „Erste Schritte“ für neue Konten: drei Schritte mit Haken; verschwindet, sobald alles erledigt ist. @return list<array{done:bool,title:string,text:string,url:string}> */
    private function firstSteps(\App\Models\User $u): array
    {
        $mine = \App\Modules\FreshRadar\Models\Watch::where('user_id', $u->id)->exists()
            || \App\Modules\CommodityRadar\Models\CommodityWatch::where('user_id', $u->id)->exists()
            || \App\Modules\LogisticsRadar\Models\LogisticsRoute::where('user_id', $u->id)->exists()
            || \App\Modules\SupplierRadar\Models\Supplier::where('user_id', $u->id)->exists();
        $alert = \App\Models\LevelAlert::where('user_id', $u->id)->exists() || \App\Modules\CommodityRadar\Models\CommodityWatch::where('user_id', $u->id)->whereNotNull('alert_pct')->exists();
        $steps = [
            ['done' => $mine, 'title' => 'Das Wichtige auswählen',
                'text' => $u->canSeeRadar('logistics') ? 'Legen Sie Ihre erste Strecke an.' : ($u->canSeeRadar('supplier') ? 'Tragen Sie Ihre Lieferanten ein – oder laden Sie sie aus einer Excel-Liste hoch.' : 'Merken Sie sich Sorten oder Rohstoffe, die für Sie zählen.'),
                'url' => $u->canSeeRadar('logistics') ? route('logistics.routes') : ($u->canSeeRadar('supplier') ? route('supplier.list') : ($u->canSeeRadar('commodity') ? route('commodity.list') : route('app.overview')))],
            ['done' => $alert, 'title' => 'Alarm einstellen', 'text' => 'Wir schreiben Ihnen, sobald die Lage eine Stufe erreicht.', 'url' => route('app.alerts')],
            ['done' => $u->briefingRadars() !== [], 'title' => 'Wochenbriefing wählen', 'text' => 'Montags eine kurze Zusammenfassung per E-Mail.', 'url' => route('app.alerts').'#briefing'],
        ];

        return collect($steps)->every(fn ($s) => $s['done']) ? [] : $steps;
    }

    public function today(Request $request, DecisionBoard $board, TrendService $trend, WeatherBoard $weather)
    {
        $rows = $board->rows();
        $snap = $trend->snapshots();
        $byId = $rows->keyBy(fn ($x) => $x['product']->id);
        $changes = collect($trend->changes())->filter(fn ($c) => $byId->has($c['product_id']))->map(fn ($c) => $c + ['row' => $byId[$c['product_id']]])->values();

        $warnings = collect($weather->countries())->filter(fn ($c) => $c['kind'] !== 'gap' && ($c['rank'] ?? 0) >= 1)->values();
        $chokepoints = collect(app(ReferenceData::class)->climate()['chokepoints'])->where('flag', true)->values();

        $ai = [];
        foreach (\App\Modules\FreshRadar\Models\AiSwitch::enabled('fresh') ? array_keys(config('freshradar_ki.groups')) : [] as $g) {
            $run = AiRun::where('group', $g)->where('function', 'achtung')->where('status', 'ok')->latest('started_at')->first();
            foreach ($run?->items ?? [] as $it) {
                $ai[] = $it + ['_at' => $run->started_at];
            }
        }
        $names = Product::displayNames();
        $prio = ['hoch' => 0, 'mittel' => 1, 'niedrig' => 2];
        usort($ai, fn ($a, $b) => ($prio[$a['priority'] ?? 'niedrig'] ?? 2) <=> ($prio[$b['priority'] ?? 'niedrig'] ?? 2));

        // Warum „Unklar“? Fehlende akute Dimensionen je Sorte zählen, mit häufigstem Grund.
        $why = [];
        foreach ($rows->where(fn ($x) => ($x['r']['level'] ?? '') === 'unclear') as $x) {
            foreach ($x['r']['dimensions'] ?? [] as $d) {
                if (($d['group'] ?? '') === 'acute' && $d['score'] === null) {
                    $why[$d['label']]['n'] = ($why[$d['label']]['n'] ?? 0) + 1;
                    $why[$d['label']]['reasons'][$d['text']] = ($why[$d['label']]['reasons'][$d['text']] ?? 0) + 1;
                }
            }
        }
        foreach ($why as &$w) {
            arsort($w['reasons']);
            $w['top'] = array_key_first($w['reasons']);
        }
        unset($w);
        uasort($why, fn ($a, $b) => $b['n'] <=> $a['n']);

        $act = $rows->filter(fn ($x) => in_array($x['r']['urgency'] ?? '', ['now', 'high'], true))->take(5);

        return view('app.today', [
            'basis' => app(\App\Modules\FreshRadar\Services\DataBasis::class)->summary(),
            'mine' => $rows->filter(fn ($x) => in_array($x['product']->key, $this->watched($request), true))->values(), 'trendSvc' => $trend,
            'openActions' => Action::ofRadar()->visibleTo($request->user()->id)->where('status', '!=', 'done')->count(),
            'rows' => $rows, 'snap' => $snap, 'changes' => $changes, 'act' => $act, 'warnings' => $warnings, 'chokepoints' => $chokepoints,
            'ai' => array_slice($ai, 0, 5), 'names' => $names, 'why' => $why,
            'counts' => $rows->groupBy(fn ($x) => $x['r']['level'] ?? 'unclear')->map->count(),
            'staleSources' => \App\Modules\FreshRadar\Models\SourceStatus::all()->filter(fn ($s) => \App\Modules\FreshRadar\Models\SourceStatus::isConnectable($s->key) && in_array($s->health(), ['stale', 'error'], true))->pluck('key')->all(),
        ]);
    }

    public function overview(Request $request, DecisionBoard $board)
    {
        $rows = $board->rows();
        $q = trim((string) $request->query('q', ''));
        $cat = $request->query('kategorie');
        $list = $rows
            ->when($q !== '', fn ($c) => $c->filter(fn ($x) => mb_stripos($x['product']->name_de, $q) !== false))
            ->when(in_array($cat, ['obst', 'gemuese'], true), fn ($c) => $c->filter(fn ($x) => $x['product']->category === $cat))
            ->when($request->boolean('merkliste'), fn ($c) => $c->filter(fn ($x) => in_array($x['product']->key, $this->watched($request), true)));
        $counts = $rows->groupBy(fn ($x) => $x['r']['level'] ?? 'unclear')->map->count();
        $at = $rows->first()['at'] ?? null;

        $trend = app(TrendService::class);

        return view('app.overview', [
            'rows' => $list->values(), 'counts' => $counts, 'at' => $at, 'q' => $q, 'cat' => $cat, 'merk' => $request->boolean('merkliste'), 'watched' => $this->watched($request),
            'trends' => $list->mapWithKeys(fn ($x) => [$x['product']->id => $trend->trend($x['product']->id)])->all(),
            'climate' => app(ReferenceData::class)->climate(),
        ]);
    }

    public function decisions(Request $request, DecisionBoard $board)
    {
        $role = $request->query('rolle');
        $role = array_key_exists($role, DecisionBoard::ROLES) ? $role : null;

        return view('app.decisions', ['groups' => $board->grouped($role), 'role' => $role, 'roles' => DecisionBoard::ROLES, 'at' => Score::max('calculated_at')]);
    }

    public function decisionsExport(Request $request, string $format, \App\Modules\FreshRadar\Services\DecisionExport $export)
    {
        $role = $request->query('rolle');
        $role = array_key_exists($role, DecisionBoard::ROLES) ? $role : null;
        $name = 'entscheidungen-'.($role ?? 'alle').'-'.strtolower(\App\Support\Market::current()).'-'.now('Europe/Vienna')->format('Y-m-d').'.'.$format;
        $headers = ['Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store'];

        return $format === 'csv'
            ? response($export->csv($role), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8'])
            : response($export->pdf($role, $request->user()->name ?: $request->user()->email), 200, $headers + ['Content-Type' => 'application/pdf']);
    }

    public function regions(RegionBoard $regions)
    {
        return view('app.regions', ['countries' => $regions->countries(), 'at' => Score::max('calculated_at')]);
    }

    public function season(Request $request)
    {
        $cat = in_array($request->query('kategorie'), ['obst', 'gemuese'], true) ? $request->query('kategorie') : null;
        $products = Product::where('active', true)->when($cat, fn ($q) => $q->where('category', $cat))->orderBy('category')->orderBy('family')->orderBy('name_de')->get();

        return view('app.season', ['groups' => $products->groupBy('family'), 'cat' => $cat, 'month' => (int) now('Europe/Vienna')->format('n')]);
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

        return view('app.weather', ['dwd' => app(\App\Modules\FreshRadar\Services\DwdBoard::class)->states(), 'countries' => $weather->countries(), 'map' => $map->build($m, $when, $val), 'sel' => ['karte' => $m, 'zeit' => $when, 'wert' => $val]]);
    }

    public function product(Request $request, string $key)
    {
        $p = Product::where('key', $key)->where('active', true)->with('alternatives')->firstOrFail();
        $s = Score::where('product_id', $p->id)->latest('calculated_at')->first();
        $r = $s ? (is_array($s->result) ? $s->result : (json_decode($s->result, true) ?: [])) : [];
        $tab = in_array($request->query('rolle'), ['einkauf', 'dispo', 'qs'], true) ? $request->query('rolle') : 'ueberblick';
        $reference = $r ? app(ReferenceData::class)->forProduct($p, $r) : [];
        $only = fn (array $titles) => array_values(array_filter($reference, fn ($x) => collect($titles)->contains(fn ($t) => str_starts_with($x['title'], $t))));
        $label = $r['region']['label'] ?? null;
        $iso = $r['region']['country'] ?? null;
        $dims = collect($r['dimensions'] ?? [])->keyBy('key');
        $extra = [];

        if ($tab === 'einkauf') {
            $extra = [
                'dims' => $dims->only(['prices', 'import'])->all(),
                'refs' => $only(['Großhandelspreis', 'EU-Preismeldung', 'Verbraucherpreisindex', 'Großhandelspreisindex']),
                'market' => app(MarketBoard::class)->rows()->firstWhere(fn ($x) => $x['product']->id === $p->id),
                'banana' => $p->key === 'banane' ? $this->banana() : null,
                'ble' => \App\Modules\FreshRadar\Models\Observation::where('source_key', 'ble_marktpreise')->where('subject_key', $p->key)->where('status', 'ok')
                    ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->orderByDesc('period')->first(),
            ];
        } elseif ($tab === 'dispo') {
            $fc = $label ? \App\Modules\FreshRadar\Models\Observation::where('source_key', 'open_meteo')->where('subject_key', $label)->where('status', 'ok')->first() : null;
            $extra = [
                'dims' => $dims->only(['weather', 'events', 'logistics'])->all(),
                'refs' => $only(['Klima-Treiber', 'EU-Agrarmeteorologie', 'Wetterwarnungen Region']),
                'forecast' => $fc,
                'diesel' => $this->diesel(),
                'chokepoints' => app(ReferenceData::class)->climate()['chokepoints'],
                'transit' => $this->jsonRef('transit_referenz'),
            ];
        } elseif ($tab === 'qs') {
            $rasff = $iso ? \App\Modules\FreshRadar\Models\Observation::where('source_key', 'rasff')->where('subject_key', $iso)->where('status', 'ok')->first() : null;
            $extra = [
                'dims' => $dims->only(['quality'])->all(),
                'rasff' => $rasff,
                'rasffSplit' => $rasff ? app(\App\Modules\FreshRadar\Services\RasffMatcher::class)->split($p->key, $rasff->payload['items'] ?? []) : null,
                'eppo' => $r ? (array) (($s->input['eppo'] ?? null)) : [],
                'regs' => $this->jsonRef('regulatorik_referenz'),
            ];
        }

        return view('app.product', [
            'product' => $p, 'r' => $r, 'at' => $s?->calculated_at, 'tab' => $tab, 'extra' => $extra,
            'trend' => app(TrendService::class)->trend($p->id), 'series' => app(TrendService::class)->series()[$p->id] ?? [],
            'reference' => $reference,
            'watching' => in_array($p->key, $this->watched($request), true),
            'actions' => Action::ofRadar()->visibleTo($request->user()->id)->where('product_key', $p->key)->where('status', '!=', 'done')->with('user')->latest()->get(),
        ]);
    }

    /** @return list<array<string,mixed>> kuratierte Referenzliste (Quelle steht im Eintrag) */
    /** Dieselpreis AT (Oil Bulletin): neueste Woche und Veränderung zur Woche 4 davor; null bei Datenlücke. */
    private function diesel(): ?array
    {
        $rows = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'oil_bulletin')->where('market', \App\Support\Market::current())->where('metric', 'diesel_eur_per_1000l')
            ->where('status', 'ok')->orderByDesc('period')->limit(5)->get();
        if ($rows->isEmpty()) {
            return null;
        }
        $latest = (float) $rows->first()->value;
        $old = $rows->count() >= 5 ? (float) $rows->last()->value : null;

        return ['latest' => $latest, 'period' => $rows->first()->period, 'weeks' => 4,
            'change' => $old ? round(($latest / $old - 1) * 100, 1) : null];
    }

    /** Weltmarktpreis Bananen (IMF): neuester Monat, Veränderung zum Vormonat und zum Vorjahresmonat; null bei Datenlücke. */
    private function banana(): ?array
    {
        $rows = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'imf_banana')->where('status', 'ok')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->orderByDesc('period')->get()->keyBy('period');
        if ($rows->isEmpty()) {
            return null;
        }
        $latest = $rows->first();
        $pct = function (?string $period) use ($rows, $latest) {
            $o = $period ? $rows->get($period) : null;

            return $o && $o->value > 0 ? round(($latest->value / $o->value - 1) * 100, 1) : null;
        };
        $d = \Illuminate\Support\Carbon::parse($latest->period.'-01');

        return ['value' => (float) $latest->value, 'period' => $latest->period, 'fetched' => $latest->fetched_at,
            'mom' => $pct($d->copy()->subMonth()->format('Y-m')), 'yoy' => $pct($d->copy()->subYear()->format('Y-m'))];
    }

    private function jsonRef(string $name): array
    {
        return (array) json_decode((string) @file_get_contents(database_path("data/freshradar/$name.json")), true);
    }

    /** @return list<string> Sorten-Schlüssel der Merkliste des angemeldeten Benutzers */
    private function watched(Request $request): array
    {
        return Watch::where('user_id', $request->user()->id)->pluck('product_key')->all();
    }

    public function toggleWatch(Request $request, string $key)
    {
        Product::where('key', $key)->where('active', true)->firstOrFail();
        $w = Watch::where('user_id', $request->user()->id)->where('product_key', $key);
        $w->exists() ? $w->delete() : Watch::create(['user_id' => $request->user()->id, 'product_key' => $key]);

        return back();
    }

    public function scenario(Request $request, ScenarioService $svc)
    {
        $iso = strtoupper((string) $request->query('land', ''));
        $countries = $svc->countries();
        $valid = collect($countries)->contains('iso', $iso);

        return view('app.scenario', ['countries' => $countries, 'iso' => $valid ? $iso : null, 'result' => $valid ? $svc->run($iso) : null]);
    }

    public function actions(Request $request)
    {
        $me = $request->user()->id;
        $status = array_key_exists($request->query('status'), Action::STATUS) ? $request->query('status') : null;
        $list = Action::ofRadar()->visibleTo($me)->with('user')->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', 'done'))
            ->orderByRaw('due_date is null')->orderBy('due_date')->get();

        return view('app.actions', ['list' => $list, 'status' => $status, 'products' => Product::displayNames(true), 'preselect' => $request->query('produkt'), 'me' => $me]);
    }

    public function actionStore(Request $request)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'product_key' => ['nullable', 'string', 'exists:fresh_products,key'],
            'owner' => ['nullable', 'string', 'max:80'], 'due_date' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:1000'], 'shared' => ['nullable', 'boolean'],
        ]);
        Action::create($d + ['user_id' => $request->user()->id, 'shared' => $request->boolean('shared'), 'status' => 'open']);

        return redirect()->route('app.actions')->with('ok', 'Maßnahme angelegt.');
    }

    public function actionStatus(Request $request, Action $action)
    {
        $this->authorizeAction($request, $action);
        $to = $request->validate(['status' => ['required', 'in:open,doing,done']])['status'];
        $action->update(['status' => $to]);

        return back();
    }

    public function actionDelete(Request $request, Action $action)
    {
        abort_unless($action->user_id === $request->user()->id, 403);   // löschen darf nur der Verfasser
        $action->delete();

        return back();
    }

    /** Status ändern darf, wer die Maßnahme sehen darf (eigene oder geteilte). */
    private function authorizeAction(Request $request, Action $action): void
    {
        abort_unless($action->user_id === $request->user()->id || $action->shared, 403);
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

        return view('app.ai', ['groups' => $groups, 'names' => Product::displayNames(), 'aiOff' => ! \App\Modules\FreshRadar\Models\AiSwitch::enabled('fresh')]);
    }
}
