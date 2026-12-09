<?php

namespace App\Modules\LogisticsRadar\Services;

use App\Modules\FreshRadar\Services\ReferenceData;

/**
 * Knoten des LogisticsRadars (Häfen, Engstellen, Pegel, Autobahnen, Flughäfen) mit Status und Text – für Karte und „Meine Routen“.
 * Status: ok | watch | high | crit | gap (gap = keine aktuellen Daten, nie „ok“). Schlüssel: „port:port446“, „choke:Suezkanal“, „gauge:RHEIN|KAUB“, „road:A3“, „airport:EDDF“.
 */
class LogisticsNodes
{
    public const MODE_OF = ['port' => 'see', 'choke' => 'see', 'gauge' => 'binnen', 'road' => 'strasse', 'airport' => 'luft'];

    public function __construct(private LogisticsBoard $board, private ReferenceData $reference) {}

    /** @return array<string,array<string,mixed>> Schlüssel => [key,type,name,status,text,lat,lon] */
    public function all(): array
    {
        $out = [];
        $add = function (string $type, string $id, string $name, string $status, string $text, ?float $lat = null, ?float $lon = null) use (&$out) {
            $out["$type:$id"] = ['key' => "$type:$id", 'type' => $type, 'name' => $name, 'status' => $status, 'text' => $text, 'lat' => $lat, 'lon' => $lon];
        };
        $gapNode = fn (string $type, string $id, string $name, ?array $co = null) => $add($type, $id, $name, 'gap', 'Datenlücke – aktuell keine Messwerte', $co[0] ?? null, $co[1] ?? null);

        $ports = collect($this->board->ports())->keyBy('id');
        foreach (config('logistics.ports') as $id => $name) {
            $co = config('logistics.port_coords')[$id] ?? [null, null];
            if ($p = $ports->get($id)) {
                $add('port', $id, $name, ! empty($p['flag']) ? 'high' : 'ok', number_format($p['avg7'], 0, ',', '.').' Anläufe/Tag (7-Tage-Schnitt), '.($p['dev28_pct'] === null ? 'kein Vergleich' : ($p['dev28_pct'] > 0 ? '+' : '').number_format($p['dev28_pct'], 1, ',', '.').' % zu den 28 Tagen davor'), $co[0], $co[1]);
            } else {
                $gapNode('port', $id, $name, $co);
            }
        }
        $points = collect($this->reference->climate()['chokepoints'])->keyBy('label');
        foreach (config('wetter_europa.chokepoints') as $label => $co) {
            if (! in_array($label, array_values(config('freshradar.sources.portwatch.chokepoints')), true)) {
                continue;
            }
            $c = $points->get($label);
            $c ? $add('choke', $label, $label, ! empty($c['flag']) ? 'high' : 'ok', ! empty($c['flag']) ? 'auffälliger Schiffsverkehr' : 'Verkehr wie üblich', $co[0], $co[1]) : $gapNode('choke', $label, $label, $co);
        }
        $gauges = collect($this->board->gauges())->keyBy('key');
        foreach (config('logistics.gauges') as $water => $list) {
            foreach ($list as $short => $g) {
                $label = $g[0].' ('.($water === 'RHEIN' ? 'Rhein' : 'Donau').')';
                $x = $gauges->get($water.'|'.$short);
                if (! $x) {
                    $gapNode('gauge', "$water|$short", $label, [$g[2] ?? null, $g[3] ?? null]);

                    continue;
                }
                $status = 'gap';
                if ($x['scored']) {
                    $status = ($x['state_hw'] ?? '') === 'high' ? 'crit' : ($water === 'RHEIN' && $x['glw'] ? ($x['value'] / $x['glw'] < 0.85 ? 'high' : ($x['value'] < $x['glw'] ? 'watch' : 'ok')) : ($x['state'] === 'low' ? 'watch' : 'ok'));
                }
                $add('gauge', "$water|$short", $label, $status, number_format($x['value'], 0, ',', '.').' cm'.($x['scored'] ? ', Einstufung: '.(['low' => 'niedrig', 'normal' => 'normal', 'high' => 'hoch'][$x['state']] ?? 'unbekannt') : ' (nur Anzeige, keine Einstufung)').(! empty($x['forecast']) ? '; Vorhersage '.number_format($x['forecast']['from'], 0, ',', '.').' → '.number_format($x['forecast']['to'], 0, ',', '.').' cm' : ''),
                    $x['lat'] !== null ? (float) $x['lat'] : null, $x['lon'] !== null ? (float) $x['lon'] : null);
            }
        }
        $roads = collect($this->board->roads())->keyBy('road');
        $t = config('logisticsradar_methodik.route_nodes.road');
        foreach (config('logistics.roads') as $road) {
            $r = $roads->get($road);
            if (! $r) {
                $gapNode('road', $road, $road);

                continue;
            }
            $status = ($r['closures'] >= $t['closures_high'] || $r['warnings'] >= $t['warnings_high']) ? 'high' : (($r['closures'] >= $t['closures_watch'] || $r['warnings'] >= $t['warnings_watch']) ? 'watch' : 'ok');
            $add('road', $road, $road, $status, $r['closures'].' Streckensperrung'.($r['closures'] === 1 ? '' : 'en').', '.$r['warnings'].' Verkehrsmeldung'.($r['warnings'] === 1 ? '' : 'en'));
        }
        $air = collect($this->board->airports())->keyBy('icao');
        foreach (config('logistics.airports') as $icao => [$name, $lat, $lon]) {
            $a = $air->get($icao);
            if (! $a) {
                $gapNode('airport', $icao, $name, [$lat, $lon]);

                continue;
            }
            $status = ['VFR' => 'ok', 'MVFR' => 'watch', 'IFR' => 'high', 'LIFR' => 'crit'][$a['category']] ?? 'gap';
            $add('airport', $icao, $name, ! empty($a['restricted']) && $status === 'ok' ? 'high' : $status,
                'Flugkategorie '.$a['category'].', Sicht '.($a['visibility_mi'] ?? '–').' mi, Wind '.($a['wind_kt'] ?? '–').' kt'.($a['wx'] ? ', '.$a['wx'] : ''), (float) $lat, (float) $lon);
        }

        return $out;
    }

    /** Knoten-Auswahl je Verkehrsträger für das Formular: Verkehrsträger => Schlüssel => Anzeigename. @return array<string,array<string,string>> */
    public function catalog(): array
    {
        $out = ['strasse' => [], 'schiene' => [], 'see' => [], 'binnen' => [], 'luft' => []];
        foreach ($this->all() as $k => $n) {
            $out[self::MODE_OF[$n['type']]][$k] = $n['name'];
        }

        return $out;
    }
}
