<?php

namespace App\Modules\FreshRadar\Services;

use App\Modules\FreshRadar\Ai\AiGroups;
use App\Modules\FreshRadar\Models\AiRun;
use App\Modules\FreshRadar\Models\AiSwitch;
use App\Modules\FreshRadar\Models\Country;
use App\Modules\FreshRadar\Models\Observation;
use App\Support\Radars;
use Illuminate\Support\Carbon;

/**
 * Wetterkarte Europa: Temperatur und Niederschlag je Ort (Vorhersage, nicht im Score) und wichtige Meldungen als Pins.
 * Pins kommen nur aus belegten Quellen: amtliche Warnungen (MeteoAlarm), Ereignisse (GDACS), Schnellwarnungen (RASFF), auffälliger Schiffsverkehr (PortWatch).
 * Nachrichten mit Quellenbeleg (KI-Läufe) stehen ohne Pin darunter, weil ihnen kein fester Ort zugeordnet ist.
 */
class EuropeWeatherMap
{
    public const SEVERITY_LABEL = ['gelb' => 'Hinweis', 'orange' => 'Wichtig', 'rot' => 'Kritisch'];

    public const SEVERITY_COLOR = ['gelb' => '#F2B400', 'orange' => '#F07F1A', 'rot' => '#D63A2F'];

    private const RANK = ['gelb' => 1, 'orange' => 2, 'rot' => 3];

    public function __construct(private WeatherMap $weather) {}

    /** @return array<string,mixed> */
    public function build(string $when, string $value, bool $withPins = true, array $radars = ['fresh', 'energy', 'commodity', 'logistics']): array
    {
        $proj = MapProjection::load('europe');
        $obs = Observation::where('source_key', 'open_meteo_europe')->where('metric', 'forecast14d')->get()->keyBy('subject_key');
        $bins = WeatherMap::SCALE[$value][$when];
        $points = [];
        foreach (config('wetter_europa.places') as $key => [$name, $iso, $lat, $lon]) {
            $xy = $proj->point($lat, $lon);
            if ($xy === null) {
                continue;
            }
            $o = $obs[$key] ?? null;
            $v = $o && $o->status === 'ok' ? $this->weather->value($o->payload, $when, $value) : null;
            $points[] = ['label' => $name, 'x' => $xy[0], 'y' => $xy[1], 'value' => $v, 'gap' => $v === null ? ($o?->gap_reason ?? 'noch nicht abgerufen') : null,
                'color' => $v === null ? '#C7C7CC' : WeatherMap::COLORS[$value][$this->weather->bin($v, $bins)]];
        }
        $last = Observation::where('source_key', 'open_meteo_europe')->where('metric', 'forecast14d')->max('fetched_at');
        $pins = $withPins ? $this->pins($proj) : [];

        return ['proj' => $proj, 'points' => $points, 'withData' => collect($points)->whereNotNull('value')->count(), 'legend' => $this->weather->legend($value, $bins),
            'unit' => $value === 'regen' ? 'mm' : '°C', 'asof' => $last ? Carbon::parse($last)->timezone('Europe/Vienna') : null,
            'plan' => ($obs->first(fn ($o) => $o->status === 'ok')?->payload['plan'] ?? null), 'pins' => $pins, 'news' => $this->news($radars)];
    }

    /** @return list<array{n:int,level:string,kind:string,text:string,source:string,asof:?Carbon,x:float,y:float,url:?string}> */
    public function pins(MapProjection $proj): array
    {
        $cfg = config('wetter_europa');
        $names = Country::pluck('name_de', 'iso2')->all();
        $name = fn (string $iso) => $names[$iso] ?? (class_exists(\Locale::class) ? (\Locale::getDisplayRegion('-'.$iso, 'de') ?: $iso) : $iso);   // Stammdaten zuerst, sonst Ländername aus der Systembibliothek
        $raw = [];
        $current = fn ($q) => $q->where('status', 'ok')->where(fn ($w) => $w->whereNull('valid_until')->orWhere('valid_until', '>', now()));

        foreach ($current(Observation::where('source_key', 'meteoalarm')->where('metric', 'warning_max_severity'))->get() as $o) {
            $lvl = $cfg['pins']['meteoalarm'][(int) $o->value] ?? null;
            if ($lvl === null || ! isset($cfg['anchors'][$o->subject_key])) {
                continue;
            }
            $types = implode(', ', array_slice((array) ($o->payload['types'] ?? []), 0, 3));
            $raw[] = ['level' => $lvl, 'kind' => 'Wetterwarnung', 'text' => 'Amtliche Wetterwarnung in '.$name($o->subject_key).($types !== '' ? ': '.$types : '').' ('.(int) ($o->payload['active_count'] ?? 0).' aktive Warnungen)',
                'source' => 'MeteoAlarm', 'asof' => $o->fetched_at, 'at' => $cfg['anchors'][$o->subject_key], 'url' => config('freshradar.sources.meteoalarm.website')];
        }
        foreach ($current(Observation::where('source_key', 'gdacs')->where('metric', 'gdacs_alert'))->get() as $o) {
            if (! isset($cfg['anchors'][$o->subject_key])) {
                continue;
            }
            $raw[] = ['level' => $o->value >= 2 ? 'rot' : 'orange', 'kind' => 'Ereignis', 'text' => trim(($o->payload['name'] ?? 'Ereignis').' – '.$name($o->subject_key)),
                'source' => 'GDACS', 'asof' => $o->fetched_at, 'at' => $cfg['anchors'][$o->subject_key], 'url' => $o->payload['report'] ?? config('freshradar.sources.gdacs.website')];
        }
        foreach ($current(Observation::where('source_key', 'rasff')->where('metric', 'rasff_30d_count'))->get() as $o) {
            if ($o->value < $cfg['pins']['rasff_min'] || ! isset($cfg['anchors'][$o->subject_key])) {
                continue;
            }
            $raw[] = ['level' => 'gelb', 'kind' => 'Schnellwarnung', 'text' => (int) $o->value.' Schnellwarnungen (RASFF) in 30 Tagen zu Ware aus '.$name($o->subject_key),
                'source' => 'RASFF', 'asof' => $o->fetched_at, 'at' => $cfg['anchors'][$o->subject_key], 'url' => config('freshradar.sources.rasff.website')];
        }
        foreach ($current(Observation::where('source_key', 'portwatch'))->get() as $o) {
            $label = $o->payload['label'] ?? null;
            if (empty($o->payload['flag']) || ! $label || ! isset($cfg['chokepoints'][$label])) {
                continue;
            }
            $raw[] = ['level' => 'gelb', 'kind' => 'Seeweg', 'text' => 'Auffälliger Schiffsverkehr: '.$label, 'source' => 'IMF PortWatch', 'asof' => $o->fetched_at, 'at' => $cfg['chokepoints'][$label], 'url' => config('freshradar.sources.portwatch.website')];
        }

        $pins = [];
        usort($raw, fn ($a, $b) => self::RANK[$b['level']] <=> self::RANK[$a['level']]);
        foreach ($raw as $r) {
            $xy = $proj->point($r['at'][0], $r['at'][1]);
            if ($xy === null) {
                continue;   // außerhalb des Kartenausschnitts: kein Pin (in der Liste der Meldungen würde der Ort fehlen)
            }
            $pins[] = ['n' => count($pins) + 1, 'level' => $r['level'], 'kind' => $r['kind'], 'text' => $r['text'], 'source' => $r['source'], 'asof' => $r['asof'], 'x' => $xy[0], 'y' => $xy[1], 'url' => $r['url']];
            if (count($pins) >= $cfg['pins']['max']) {
                break;
            }
        }

        return $pins;
    }

    /** Nachrichten mit Quellenbeleg aus den KI-Läufen der Bereiche, die der Kunde sehen darf (ohne Ort, daher ohne Pin). @return list<array<string,mixed>> */
    public function news(array $radars): array
    {
        $out = [];
        foreach (config('freshradar_ki.groups') + (array) config('freshradar_ki.energy_groups') + (array) config('freshradar_ki.commodity_groups') + (array) config('freshradar_ki.logistics_groups') + (array) config('freshradar_ki.supplier_groups') as $group => $g) {
            $radar = $g['radar'] ?? 'fresh';
            if (! in_array($radar, $radars, true) || ! AiSwitch::enabled($radar) || ! in_array('nachrichten', AiGroups::functions($group), true)) {
                continue;
            }
            $run = AiRun::where('group', $group)->where('function', 'nachrichten')->where('status', 'ok')->latest('started_at')->first();
            foreach ($run?->items ?? [] as $it) {
                if (! empty($it['title']) && ! empty($it['summary']) && ! empty($it['url'])) {
                    $out[] = ['title' => $it['title'], 'summary' => $it['summary'], 'url' => $it['url'], 'published' => $it['published'] ?? null, 'radar' => Radars::label($radar), 'at' => $run->started_at];
                }
            }
        }
        usort($out, fn ($a, $b) => $b['at'] <=> $a['at']);

        return array_slice($out, 0, 4);
    }
}
