<?php

namespace App\Filament\Pages;

use App\Modules\FreshRadar\Ai\AiRunner;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Services\Credentials;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** KI-Einschätzung je Warengruppe: Achtung, Ausblick, Nachrichten – nur mit Beleg, nie im Score. */
class KiEinschaetzung extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'KI-Einschätzung';

    protected static ?int $navigationSort = 2;

    protected static string|\UnitEnum|null $navigationGroup = 'Obst & Gemüse';

    protected static ?string $slug = 'ki-einschaetzung';

    protected string $view = 'filament.pages.ki-einschaetzung';

    public function getTitle(): string
    {
        return 'KI-Einschätzung';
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

    /** @return list<array{key:string,name:string,functions:array<string,?AiRun>}> */
    public function groups(): array
    {
        $out = [];
        foreach (config('freshradar_ki.groups') as $key => $g) {
            $fns = [];
            foreach (array_keys(config('freshradar_ki.functions')) as $fn) {
                // letzter erfolgreicher Lauf zählt für die Anzeige; Fehler zeigt der Hinweis darunter
                $fns[$fn] = [
                    'ok' => AiRun::where('group', $key)->where('function', $fn)->where('status', 'ok')->latest('started_at')->first(),
                    'last' => AiRun::where('group', $key)->where('function', $fn)->latest('started_at')->first(),
                ];
            }
            $out[] = ['key' => $key, 'name' => $g['name'], 'functions' => $fns];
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
        foreach (array_keys(config('freshradar_ki.groups')) as $g) {
            if ($group !== null && $g !== $group) {
                continue;
            }
            foreach (array_keys(config('freshradar_ki.functions')) as $fn) {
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
        $this->results[] = ['label' => config('freshradar_ki.groups')[$g]['name'].' – '.config('freshradar_ki.functions')[$fn]['label'], 'status' => $r['status'], 'message' => $r['message']];
        if ($r['status'] === 'budget') {
            $this->queue = [];   // Tagesbudget erreicht: der Rest wird nicht mehr gestartet
        }
        if ($this->queue === []) {
            $ok = collect($this->results)->where('status', 'ok')->count();
            $n = Notification::make()->title("KI-Läufe beendet: $ok von {$this->total} erfolgreich")->body(collect($this->results)->where('status', '!=', 'ok')->pluck('message')->filter()->unique()->take(2)->implode(' · ') ?: null);
            $ok === $this->total ? $n->success()->send() : $n->warning()->send();
        }
    }

    public function start(string $group, string $function): void
    {
        if (! isset(config('freshradar_ki.groups')[$group], config('freshradar_ki.functions')[$function])) {
            return;
        }
        $r = app(AiRunner::class)->run($group, $function, force: true);
        $n = Notification::make()->title(config('freshradar_ki.groups')[$group]['name'].' – '.config('freshradar_ki.functions')[$function]['label'])->body($r['message'] ?: null);
        $r['status'] === 'ok' ? $n->success()->send() : $n->danger()->send();
    }
}
