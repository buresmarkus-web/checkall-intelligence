<?php

namespace App\Modules\SupplierRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Models\SourceStatus;
use App\Modules\LogisticsRadar\Services\LogisticsBoard;

/** Liest die Messwerte je Land für das SupplierRadar. Alles, was veraltet ist oder fehlt, ist null (= Datenlücke). */
class SupplierBoard
{
    /** @var SourceStatus|false|null Status der Quelle GDACS (einmal je Anfrage gelesen) */
    private $gdacsStatus = null;

    /** @var SourceStatus|false|null Status der Quelle USGS (einmal je Anfrage gelesen) */
    private $quakeStatus = null;

    private function latest(string $source, string $metric, string $iso): ?Observation
    {
        $max = (int) config("freshradar.sources.$source.max_age_minutes", 1440);
        $o = Observation::where('source_key', $source)->where('subject_type', 'country')->where('subject_key', $iso)->where('metric', $metric)->orderByDesc('fetched_at')->orderByDesc('id')->first();

        return $o && $o->status === 'ok' && $o->value !== null && $o->fetched_at && $o->fetched_at->gt(now()->subMinutes($max)) ? $o : null;
    }

    /** GDACS: kein Eintrag ist ein gültiges Ergebnis, solange die Quelle zuletzt erfolgreich abgerufen wurde. */
    public function gdacs(string $iso): ?array
    {
        $st = $this->gdacsStatus ??= SourceStatus::find('gdacs') ?? false;
        if (! $st || ! $st->last_ok_at || $st->last_ok_at->lt(now()->subMinutes((int) config('freshradar.sources.gdacs.max_age_minutes', 720)))) {
            return null;
        }
        $events = Observation::where('source_key', 'gdacs')->where('subject_type', 'country')->where('subject_key', $iso)->where('metric', 'gdacs_alert')->where('status', 'ok')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->get();
        $level = $events->isEmpty() ? 0 : ((int) $events->max('value') >= 2 ? 3 : 2);

        return ['level' => $level, 'events' => $events->map(fn ($e) => (string) ($e->payload['name'] ?? ''))->filter()->unique()->values()->all()];
    }

    /** Stärkstes Erdbeben der letzten 7 Tage im Land (USGS, ab Magnitude 4,5); 0 = keines. null = Quelle nicht frisch (dann zählt nur GDACS). */
    public function quake(string $iso): ?array
    {
        $st = $this->quakeStatus ??= SourceStatus::find('usgs_quakes') ?? false;
        if (! $st || ! $st->last_ok_at || $st->last_ok_at->lt(now()->subMinutes((int) config('freshradar.sources.usgs_quakes.max_age_minutes', 360)))) {
            return null;
        }
        $o = Observation::where('source_key', 'usgs_quakes')->where('subject_type', 'country')->where('subject_key', $iso)->where('metric', 'quake_max_mag')->where('status', 'ok')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))->orderByDesc('fetched_at')->first();

        return ['mag' => $o ? (float) $o->value : 0.0, 'place' => $o->payload['place'] ?? null];
    }

    public function meteoalarm(string $iso): ?int
    {
        return app(LogisticsBoard::class)->alarmSeverity($iso);
    }

    public function travel(string $iso): ?array
    {
        $o = $this->latest('travel_warnings', 'travel_warning', $iso);

        return $o ? ['value' => (int) $o->value, 'fetched' => $o->fetched_at, 'effective' => $o->payload['effective'] ?? null] : null;
    }

    public function stability(string $iso): ?array
    {
        $o = $this->latest('governance_wgi', 'political_stability', $iso);

        return $o ? ['value' => (float) $o->value, 'year' => (int) ($o->payload['year'] ?? $o->period), 'fetched' => $o->fetched_at] : null;
    }

    /** Rechtsstaat und Korruptionskontrolle (beide nötig, sonst Datenlücke). */
    public function governance(string $iso): ?array
    {
        $rl = $this->latest('governance_wgi', 'rule_of_law', $iso);
        $cc = $this->latest('governance_wgi', 'corruption_control', $iso);

        return $rl && $cc ? ['rule_of_law' => (float) $rl->value, 'corruption_control' => (float) $cc->value, 'year' => (int) ($rl->payload['year'] ?? $rl->period)] : null;
    }

    /** Logistics Performance Index der Weltbank (1–5), nur Anzeige. */
    public function lpi(string $iso): ?array
    {
        $o = $this->latest('governance_wgi', 'lpi', $iso);

        return $o ? ['value' => (float) $o->value, 'year' => (int) ($o->payload['year'] ?? $o->period)] : null;
    }

    public function sanctions(string $iso): ?array
    {
        $o = $this->latest('sanctions_eu', 'sanctions_regime', $iso);

        return $o ? ['regime' => $o->value >= 1, 'entries' => (int) ($o->payload['entries'] ?? 0), 'programmes' => $o->payload['programmes'] ?? [], 'fetched' => $o->fetched_at] : null;
    }

    public function fetchedAt(): ?\Illuminate\Support\Carbon
    {
        $t = Observation::whereIn('source_key', ['travel_warnings', 'governance_wgi', 'sanctions_eu', 'gdacs'])->where('status', 'ok')->max('fetched_at');

        return $t ? \Illuminate\Support\Carbon::parse($t) : null;
    }
}
