<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\EnergyRadar\Services\EnergyBoard;
use App\Modules\FreshRadar\Services\MapProjection;
use App\Modules\FreshRadar\Services\ReferenceData;
use App\Modules\LogisticsRadar\Services\LogisticsAssessment;
use App\Modules\LogisticsRadar\Services\LogisticsBoard;
use App\Modules\LogisticsRadar\Services\LogisticsTrend;
use App\Support\Market;
use Illuminate\Http\Request;

class LogisticsController extends Controller
{
    private const STATUS_COLOR = ['ok' => '#34A853', 'watch' => '#F2B400', 'high' => '#F07F1A', 'crit' => '#D63A2F', 'gap' => '#B0B0B8'];

    public function today(Request $request, LogisticsAssessment $assessment, LogisticsBoard $board, LogisticsTrend $trend, ReferenceData $reference, EnergyBoard $energy)
    {
        $market = Market::current();
        $names = collect(config('logisticsradar_methodik.modes'))->map(fn ($m) => $m['name'])->all();

        return view('logistics.today', [
            'market' => $market, 'lage' => $assessment->forMarket($market), 'trend' => $trend->changes($market, $names), 'nodes' => $this->nodes($board, $reference),
            'fuel' => $this->fuel($request, $energy), 'proj' => MapProjection::load('europe'), 'asof' => $board->fetchedAt(), 'colors' => self::STATUS_COLOR, 'radarKey' => 'logistics',
        ]);
    }

    /** Treibstoff (Querschnitt): Diesel je Markt des Kontos und Rohöl Brent. Fehlt ein Wert, bleibt er eine Datenlücke. @return array{diesel:list<array<string,mixed>>,brent:?array} */
    private function fuel(Request $request, EnergyBoard $energy): array
    {
        $diesel = [];
        foreach ($request->user()->marketKeys() as $m) {
            $diesel[] = ['market' => $m, 'name' => config("markets.markets.$m.name"), 'flag' => config("markets.markets.$m.flag"), 'd' => $energy->diesel($m)];
        }

        return ['diesel' => $diesel, 'brent' => $energy->commodity('brent')];
    }

    public function modes(LogisticsBoard $board, EnergyBoard $energy, ReferenceData $reference)
    {
        $market = Market::current();

        return view('logistics.modes', [
            'market' => $market, 'ports' => collect($board->ports())->sortBy('name')->values()->all(), 'gauges' => $board->gauges(), 'roads' => $board->roads(), 'airports' => collect($board->airports())->sortBy('name')->values()->all(),
            'chokepoints' => $reference->climate()['chokepoints'], 'diesel' => $energy->diesel($market), 'alarm' => $board->alarmSeverity($market), 'radarKey' => 'logistics',
        ]);
    }

    public function explain()
    {
        return view('logistics.explain', ['radarKey' => 'logistics']);
    }

    /** Knoten für die Karte: Häfen, Pegel, Engstellen mit Status (nur, was gemessen ist; fehlende Werte = grau). @return list<array<string,mixed>> */
    private function nodes(LogisticsBoard $board, ReferenceData $reference): array
    {
        $proj = MapProjection::load('europe');
        $out = [];
        $add = function (string $type, string $name, ?float $lat, ?float $lon, string $status, string $text) use (&$out, $proj) {
            $xy = $lat !== null && $lon !== null ? $proj->point($lat, $lon) : null;
            $xy && $out[] = ['type' => $type, 'name' => $name, 'x' => $xy[0], 'y' => $xy[1], 'status' => $status, 'text' => $text];
        };
        $coords = config('logistics.port_coords');
        foreach ($board->ports() as $p) {
            [$lat, $lon] = $coords[$p['id']] ?? [null, null];
            $add('hafen', $p['name'], $lat, $lon, ! empty($p['flag']) ? 'high' : 'ok', number_format($p['avg7'], 0, ',', '.').' Anläufe/Tag (7-Tage-Schnitt), '.($p['dev28_pct'] === null ? 'kein Vergleich' : ($p['dev28_pct'] > 0 ? '+' : '').number_format($p['dev28_pct'], 1, ',', '.').' % zu den 28 Tagen davor'));
        }
        foreach ($board->gauges() as $g) {
            $status = 'gap';
            if ($g['scored']) {
                $status = ($g['state_hw'] ?? '') === 'high' ? 'crit' : ($g['water'] === 'RHEIN' && $g['glw'] ? ($g['value'] / $g['glw'] < 0.85 ? 'high' : ($g['value'] < $g['glw'] ? 'watch' : 'ok')) : ($g['state'] === 'low' ? 'watch' : 'ok'));
            }
            $add('pegel', $g['name'].' ('.($g['water'] === 'RHEIN' ? 'Rhein' : 'Donau').')', $g['lat'] !== null ? (float) $g['lat'] : null, $g['lon'] !== null ? (float) $g['lon'] : null, $status,
                number_format($g['value'], 0, ',', '.').' cm'.($g['scored'] ? ', Einstufung: '.(['low' => 'niedrig', 'normal' => 'normal', 'high' => 'hoch'][$g['state']] ?? 'unbekannt') : ' (nur Anzeige, keine Einstufung)'));
        }
        foreach ($board->airports() as $a) {
            $status = ['VFR' => 'ok', 'MVFR' => 'watch', 'IFR' => 'high', 'LIFR' => 'crit'][$a['category']] ?? 'gap';
            $add('luft', $a['name'].' ('.$a['icao'].')', (float) $a['lat'], (float) $a['lon'], ! empty($a['restricted']) && $status === 'ok' ? 'high' : $status,
                'Flugkategorie '.$a['category'].', Sicht '.($a['visibility_mi'] ?? '–').' mi, Wind '.($a['wind_kt'] ?? '–').' kt'.($a['wx'] ? ', '.$a['wx'] : ''));
        }
        foreach ($reference->climate()['chokepoints'] as $c) {
            [$lat, $lon] = config('wetter_europa.chokepoints')[$c['label']] ?? [null, null];
            $add('enge', $c['label'], $lat, $lon, ! empty($c['flag']) ? 'high' : 'ok', ! empty($c['flag']) ? 'auffälliger Schiffsverkehr' : 'Verkehr wie üblich');
        }

        return $out;
    }
}
