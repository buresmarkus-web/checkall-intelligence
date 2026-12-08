<?php

namespace App\Filament\Pages;

use App\Modules\FreshRadar\Ai\AiGroups;
use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Services\Credentials;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** KI-Einschätzung je Warengruppe: Achtung, Ausblick, Nachrichten – nur mit Beleg, nie im Score. */
class KiEinschaetzung extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'KI & Kosten (alle)';

    protected static ?int $navigationSort = 3;

    protected static string|\UnitEnum|null $navigationGroup = 'Plattform';

    protected static ?string $slug = 'ki-einschaetzung';

    protected string $view = 'filament.pages.ki-einschaetzung';

    /** Bereich-Filter ('' = alle Bereiche). */
    #[Url(as: 'radar')]
    public string $radar = '';

    public function getTitle(): string
    {
        return 'KI-Einschätzung'.($this->radar !== '' ? ' – '.\App\Support\Radars::label($this->radar) : '');
    }

    public function updatedRadar(): void
    {
        if ($this->radar !== '' && ! isset(config('freshradar_ki.radars')[$this->radar])) {
            $this->radar = '';
        }
        $this->queue = [];
    }

    /** @return array<string,string> Bereiche für die Filter-Knöpfe */
    public function filterOptions(): array
    {
        return collect(config('freshradar_ki.radars'))->map(fn ($r, $k) => \App\Support\Radars::label($k))->all();
    }

    public function hasKey(): bool
    {
        return Credentials::has('anthropic');
    }

    /** @return array{spent:float,budget:float,model:string} */
    public function budget(): array
    {
        return ['spent' => app(AiRunner::class)->spentToday(), 'budget' => (float) config('freshradar_ki.daily_budget_eur'), 'model' => (string) config('freshradar_ki.model')];
    }

    /** @return list<array{radar:string,name:string,on:bool,spent:float,budget:float}> KI je Bereich: Schalter und Verbrauch heute */
    public function radars(): array
    {
        $runner = app(AiRunner::class);

        return collect(config('freshradar_ki.radars'))->when($this->radar !== '', fn ($c) => $c->only([$this->radar]))->map(fn ($r, $key) => [
            'radar' => $key, 'name' => $r['name'], 'on' => AiSwitch::enabled($key), 'spent' => $runner->spentToday($key), 'budget' => (float) $r['budget_eur'],
            'groups' => count(AiGroups::ofRadar($key)),
        ])->values()->all();
    }

    /** KI eines Bereichs ein- oder ausschalten (ausgeschaltet = keine Anfragen, keine Kosten). */
    public function toggle(string $radar): void
    {
        if (! isset(config('freshradar_ki.radars')[$radar])) {
            return;
        }
        $on = ! AiSwitch::enabled($radar);
        AiSwitch::set($radar, $on);
        Notification::make()->title('KI '.AiGroups::radarName($radar).($on ? ' eingeschaltet' : ' ausgeschaltet'))->body($on ? 'Die automatischen Läufe starten wieder.' : 'Es entstehen keine KI-Kosten mehr; bereits erzeugte Texte werden Kunden nicht mehr gezeigt.')->success()->send();
    }

    /** @return list<array{key:string,name:string,radar:string,functions:array<string,mixed>}> */
    public function groups(): array
    {
        $out = [];
        foreach (AiGroups::all() as $key => $g) {
            if ($this->radar !== '' && $g['radar'] !== $this->radar) {
                continue;
            }
            $fns = [];
            foreach (AiGroups::functions($key) as $fn) {
                // letzter erfolgreicher Lauf zählt für die Anzeige; Fehler zeigt der Hinweis darunter
                $fns[$fn] = [
                    'ok' => AiRun::where('group', $key)->where('function', $fn)->where('status', 'ok')->latest('started_at')->first(),
                    'last' => AiRun::where('group', $key)->where('function', $fn)->latest('started_at')->first(),
                ];
            }
            $out[] = ['key' => $key, 'name' => $g['name'], 'radar' => $g['radar'], 'functions' => $fns];
        }

        return $out;
    }

    /** @return array<string,array{cost:float,runs:int,searches:int}> Verbrauch heute und 7 Tage */
    public function usage(): array
    {
        $day = now('Europe/Vienna')->startOfDay()->utc();
        $res = [];
        foreach (['Heute' => $day, 'Letzte 7 Tage' => now()->subDays(7)] as $label => $from) {
            $q = AiRun::where('started_at', '>=', $from)->where('status', 'ok');
            $res[$label] = ['cost' => round((float) $q->sum('cost_eur'), 3), 'runs' => (int) $q->count(), 'searches' => (int) $q->sum('web_searches')];
        }

        return $res;
    }

    /** Warteschlange für „Alle erzeugen“ / „Gruppe erzeugen“: ein Lauf je Anfrage, damit keine Zeitüberschreitung beim Hoster entsteht. */
    public array $queue = [];

    public int $total = 0;

    public array $results = [];

    public function startAll(?string $group = null): void
    {
        $this->queue = [];
        $this->results = [];
        foreach (array_keys(AiGroups::all()) as $g) {
            if ($group !== null && $g !== $group) {
                continue;
            }
            if ($this->radar !== '' && AiGroups::radar($g) !== $this->radar) {
                continue;   // Filter: nur dieser Bereich
            }
            if ($group === null && ! AiSwitch::enabled(AiGroups::radar($g))) {
                continue;   // ausgeschaltete Bereiche nicht in die Warteschlange
            }
            foreach (AiGroups::functions($g) as $fn) {
                $this->queue[] = [$g, $fn];
            }
        }
        $this->total = count($this->queue);
    }

    public function runNext(): void
    {
        $job = array_shift($this->queue);
        if ($job === null) {
            return;
        }
        [$g, $fn] = $job;
        $r = app(AiRunner::class)->run($g, $fn, force: true);
        $this->results[] = ['label' => AiGroups::get($g)['name'].' – '.config('freshradar_ki.functions')[$fn]['label'], 'status' => $r['status'], 'message' => $r['message']];
        if ($r['status'] === 'budget') {
            // Bereichs-Budget erreicht: übrige Läufe dieses Bereichs entfallen, andere Bereiche laufen weiter; Gesamtbudget stoppt alles.
            $total = app(AiRunner::class)->spentToday() >= (float) config('freshradar_ki.daily_budget_eur');
            $radar = AiGroups::radar($g);
            $this->queue = $total ? [] : array_values(array_filter($this->queue, fn ($j) => AiGroups::radar($j[0]) !== $radar));
        }
        if ($this->queue === []) {
            $ok = collect($this->results)->where('status', 'ok')->count();
            $n = Notification::make()->title("KI-Läufe beendet: $ok von {$this->total} erfolgreich")->body(collect($this->results)->where('status', '!=', 'ok')->pluck('message')->filter()->unique()->take(2)->implode(' · ') ?: null);
            $ok === $this->total ? $n->success()->send() : $n->warning()->send();
        }
    }

    public function start(string $group, string $function): void
    {
        if (AiGroups::get($group) === null || ! in_array($function, AiGroups::functions($group), true)) {
            return;
        }
        $r = app(AiRunner::class)->run($group, $function, force: true);
        $n = Notification::make()->title(AiGroups::get($group)['name'].' – '.config('freshradar_ki.functions')[$function]['label'])->body($r['message'] ?: null);
        $r['status'] === 'ok' ? $n->success()->send() : $n->danger()->send();
    }
}
