<?php

namespace App\Modules\EnergyRadar\Services;

use App\Modules\EnergyRadar\Risk\EnergyEngine;
use App\Modules\FreshRadar\Services\ReferenceData;

/** Baut die Eingaben der Energie-Engine aus den gemessenen Werten (EnergyBoard) und liefert Lage je Energieträger. */
class EnergyAssessment
{
    public function __construct(private EnergyBoard $board, private ReferenceData $reference) {}

    /** @return array{carriers:array<string,array>,opportunities:list<array{carrier:string,text:string}>,version:string} */
    public function forMarket(string $market): array
    {
        $engine = new EnergyEngine(config('energyradar_methodik'));
        $power = $this->board->power($market);
        $mix = $this->board->mix($market);
        $brent = $this->board->commodity('brent');
        $gas = $this->board->commodity('gas_eu');
        $diesel = $this->board->diesel($market);
        $outlook = $this->board->outlook($market);
        $flags = $this->chokepoints();

        $import = $mix && ($mix['load_mw'] ?? 0) > 0 && $mix['net_import_mw'] !== null ? round($mix['net_import_mw'] / $mix['load_mw'] * 100, 1) : null;
        $peak = $power && ($power['week_avg'] ?? 0) > 0 && $power['max'] !== null ? $power['max'] / $power['week_avg'] : null;

        $inputs = [
            'strom' => ['week_pct' => $power['week'] ?? null, 'peak_ratio' => $peak, 'import_share_pct' => $import, 'outlook' => $outlook ? array_intersect_key($outlook, array_flip(['coverage_pct', 'ref_pct', 'lowest_pct', 'hours'])) : null],
            'gas' => ['month_pct' => $gas['prev'] ?? null, 'year_pct' => $gas['year'] ?? null, 'chokepoints' => $flags],
            'oel' => ['brent_30d_pct' => $brent['m30'] ?? null, 'diesel_week_pct' => $diesel['prev'] ?? null, 'chokepoints' => $flags],
        ];
        $carriers = [];
        $opps = [];
        foreach ($inputs as $key => $in) {
            $carriers[$key] = $engine->assess($key, $in, $market) + ['input' => $in, 'vulnerability' => $engine->vulnerability($key, $this->dependency($market, $key))];
            foreach ($carriers[$key]['opportunities'] as $t) {
                $opps[] = ['carrier' => $carriers[$key]['name'], 'text' => $t];
            }
        }

        return ['carriers' => $carriers, 'opportunities' => $opps, 'version' => config('energyradar_methodik.version')];
    }

    /** @return ?array{pct:?float,year:?string,gap:?string} jüngste Importabhängigkeit des Energieträgers im Markt; null = nie abgerufen */
    private function dependency(string $market, string $carrier): ?array
    {
        $o = \App\Modules\FreshRadar\Models\Observation::where('source_key', 'eurostat_energy_dep')->where('market', $market)->where('subject_key', $carrier)->orderByDesc('fetched_at')->orderByDesc('id')->first();
        if (! $o) {
            return null;
        }

        return $o->status === 'ok' && $o->value !== null ? ['pct' => (float) $o->value, 'year' => $o->period] : ['gap' => $o->gap_reason ?: 'keine Angabe'];
    }

    /** Markierte Seewege (deutsche Namen) oder null, wenn gar keine Seewege-Daten vorliegen. */
    private function chokepoints(): ?array
    {
        $points = $this->reference->climate()['chokepoints'];
        if ($points === []) {
            return null;
        }

        return array_values(array_map(fn ($p) => $p['label'], array_filter($points, fn ($p) => ! empty($p['flag']))));
    }
}
