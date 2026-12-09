<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\FreshRadar\Models\Observation;
use Illuminate\Support\Collection;

/** Liest die gemessenen Werte des LogisticsRadars (neueste je Messort). Ein Wert, der älter ist als die erlaubte Frist der Quelle oder eine Lücke ist, gilt nicht. */
class LogisticsBoard
{
    /** @return Collection<string,Observation> neueste gültige Beobachtung je Messort (Schlüssel = subject_key) */
    public function latest(string $source, string $type): Collection
    {
        $max = (int) config("freshradar.sources.$source.max_age_minutes", 1440);

        return Observation::where('source_key', $source)->where('subject_type', $type)->orderByDesc('fetched_at')->orderByDesc('id')->get()->unique('subject_key')
            ->filter(fn ($o) => $o->status === 'ok' && $o->value !== null && $o->fetched_at && $o->fetched_at->gt(now()->subMinutes($max)))->keyBy('subject_key');
    }

    /** @return list<array<string,mixed>> */
    public function ports(): array
    {
        return $this->latest('portwatch_ports', 'port')->map(fn ($o) => $o->payload + ['id' => $o->subject_key, 'fetched' => $o->fetched_at])->values()->all();
    }

    /** @return list<array<string,mixed>> */
    public function gauges(): array
    {
        return $this->latest('pegelonline', 'gauge')->map(fn ($o) => $o->payload + ['key' => $o->subject_key, 'value' => $o->value, 'fetched' => $o->fetched_at])->values()->all();
    }

    /** @return list<array<string,mixed>> */
    public function roads(): array
    {
        return $this->latest('autobahn_api', 'road')->map(fn ($o) => ['road' => $o->subject_key, 'fetched' => $o->fetched_at] + $o->payload)->values()->all();
    }

    /** @return list<array<string,mixed>> */
    public function airports(): array
    {
        return $this->latest('aviationweather', 'airport')->map(fn ($o) => $o->payload + ['fetched' => $o->fetched_at])->values()->all();
    }

    /** Höchste amtliche Warnstufe (0–3) im Land des Marktes; null = keine Daten (Land ohne Feed oder nicht abgerufen). */
    public function alarmSeverity(string $market): ?int
    {
        $max = (int) config('freshradar.sources.meteoalarm.max_age_minutes', 360);
        $o = Observation::where('source_key', 'meteoalarm')->where('subject_type', 'country')->where('subject_key', $market)->where('metric', 'warning_max_severity')->orderByDesc('fetched_at')->orderByDesc('id')->first();

        return $o && $o->status === 'ok' && $o->value !== null && $o->fetched_at->gt(now()->subMinutes($max)) ? (int) $o->value : null;
    }

    public function fetchedAt(): ?\Illuminate\Support\Carbon
    {
        $t = Observation::whereIn('source_key', ['portwatch_ports', 'pegelonline', 'autobahn_api', 'aviationweather'])->where('status', 'ok')->max('fetched_at');

        return $t ? \Illuminate\Support\Carbon::parse($t) : null;
    }
}
