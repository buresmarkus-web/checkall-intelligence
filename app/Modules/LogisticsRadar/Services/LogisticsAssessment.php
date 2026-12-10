<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\EnergyRadar\Services\EnergyBoard;
use App\Modules\FreshRadar\Services\ReferenceData;
use App\Modules\LogisticsRadar\Risk\LogisticsEngine;

/** Baut die Eingaben der Engine aus den gemessenen Werten und liefert die Lage je Verkehrsträger für einen Markt. */
class LogisticsAssessment
{
    public function __construct(private LogisticsBoard $board, private EnergyBoard $energy, private ReferenceData $reference) {}

    public function engine(): LogisticsEngine
    {
        return new LogisticsEngine(config('logisticsradar_methodik'));
    }

    /** @return array{modes:array<string,array>,version:string} */
    public function forMarket(string $market): array
    {
        $engine = $this->engine();
        $impact = config('logisticsradar_methodik.impact_default');
        $out = [];
        foreach (array_keys(config('logisticsradar_methodik.modes')) as $mode) {
            $in = $this->input($mode, $market);
            $out[$mode] = $engine->assess($mode, $in, $impact) + ['input' => $in];
        }

        return ['modes' => $out, 'version' => config('logisticsradar_methodik.version')];
    }

    public function input(string $mode, string $market): array
    {
        return match ($mode) {
            'strasse' => $this->strasse($market),
            'see' => $this->see(),
            'binnen' => $this->binnen($market),
            'luft' => $this->luft(),
            default => [],
        };
    }

    private function strasse(string $market): array
    {
        $roads = $this->board->roads();
        $enough = count($roads) >= (int) ceil(count(config('logistics.roads')) / 2);   // weniger als die Hälfte der Straßen = keine belastbare Summe
        $diesel = $this->energy->diesel($market);

        return [
            'closures' => $enough ? array_sum(array_column($roads, 'closures')) : null,
            'warnings' => $enough ? array_sum(array_column($roads, 'warnings')) : null,
            'roads' => count($roads),
            'diesel_week_pct' => $diesel['prev'] ?? null,
            'alarm_severity' => $this->board->alarmSeverity($market),
            'dwd' => app(\App\Modules\FreshRadar\Services\DwdBoard::class)->summary(),   // amtliche Warnungen der deutschen Bundesländer (die Autobahn-Daten sind deutsch)
        ];
    }

    private function see(): array
    {
        $brent = $this->energy->commodity('brent');
        $ports = $this->board->ports();
        $flagged = array_values(array_filter($ports, fn ($p) => ! empty($p['flag'])));
        $points = $this->reference->climate()['chokepoints'];

        return [
            'brent_30d_pct' => $brent['m30'] ?? null,
            'ports_total' => count($ports), 'ports_flagged' => $ports ? count($flagged) : null, 'ports_names' => array_column($flagged, 'name'),
            'chokepoints_flagged' => $points === [] ? null : array_values(array_map(fn ($p) => $p['label'], array_filter($points, fn ($p) => ! empty($p['flag'])))),
        ];
    }

    private function luft(): array
    {
        $a = $this->board->airports();
        $restricted = array_values(array_filter($a, fn ($x) => ! empty($x['restricted'])));

        return ['airports_total' => count($a), 'airports_restricted' => count($restricted), 'airports_names' => array_column($restricted, 'name')];
    }

    private function binnen(string $market): array
    {
        $g = $this->board->gauges();
        $rhein = array_filter($g, fn ($x) => $x['water'] === 'RHEIN' && $x['scored'] && ! empty($x['glw']));
        $donau = array_filter($g, fn ($x) => $x['water'] === 'DONAU' && $x['scored']);
        $worst = null;
        foreach ($rhein as $x) {
            $r = $x['value'] / $x['glw'];
            if ($worst === null || $r < $worst['ratio']) {
                $worst = ['ratio' => round($r, 3), 'station' => $x['name']];
            }
        }

        return [
            'diesel_week_pct' => $this->energy->diesel($market)['prev'] ?? null,
            'rhein' => $worst ? $worst + ['high' => (bool) array_filter($rhein, fn ($x) => ($x['state_hw'] ?? '') === 'high'), 'count' => count($rhein)] : null,
            'donau' => $donau ? ['total' => count($donau), 'low' => count(array_filter($donau, fn ($x) => $x['state'] === 'low')), 'high' => (bool) array_filter($donau, fn ($x) => ($x['state_hw'] ?? '') === 'high')] : null,
        ];
    }
}
