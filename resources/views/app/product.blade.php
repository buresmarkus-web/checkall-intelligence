@extends('layouts.app', ['title' => $product->name_de])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $level = $r['level'] ?? 'unclear';
    $col = Labels::LEVEL_COLOR[$level] ?? '#6E6E73';
    $groups = ['acute' => 'Aktuelle Signale', 'structural' => 'Anfälligkeit – dauerhafte Eigenschaften'];
    $tabs = ['ueberblick' => 'Überblick', 'einkauf' => 'Einkauf', 'dispo' => 'Disposition', 'qs' => 'Qualität'];
    $months = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
    $season = $product->seasonMonths();
    $thisMonth = (int) now('Europe/Vienna')->format('n');
@endphp
@section('content')
<a class="back" href="{{ route('app.overview') }}">‹ Alle Sorten</a>
<h1 class="page" style="margin-top:12px">{{ trim(($product->icon ?? '').' '.$product->name_de) }}</h1>
<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;margin-bottom:20px">
    <span class="sub" style="margin:0">{{ $product->family }}</span>
    <form method="post" action="{{ route('app.watch', $product->key) }}">@csrf<button class="watchbtn {{ $watching ? 'on' : '' }}" type="submit">{{ $watching ? '★ Auf der Merkliste' : '☆ Merken' }}</button></form>
</div>

@if (! $r)
    <div class="panel">Für diese Sorte liegt noch keine Berechnung vor.</div>
@else
    <div class="hero2" style="background:{{ $col }}14">
        <div class="big" style="color:{{ $col }}">{{ __(Labels::LEVEL[$level]) }}@if ($level !== 'unclear' && ($r['score'] ?? null) !== null)<span style="font-size:20px;font-weight:500;color:var(--muted)"> · Lage-Wert {{ round($r['score']) }} von 100</span>@endif</div>
        <p class="headline">{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['headline'] ?? '') }}</p>
        <div class="trendrow">@include('partials.trend', ['trend' => $trend]) <span class="note">{{ $trend['label'] }}</span><span class="sparkbox">@include('partials.spark', ['series' => $series])</span><span class="note">Lage-Wert, letzte 7 Tage</span></div>
        @if (! empty($r['region_note']))<p class="note" style="margin:10px 0 0">ℹ️ {{ $r['region_note'] }}</p>@endif
    </div>
    <div class="stats">
        <div class="stat"><small>Handlung</small><b>{{ Labels::URGENCY[$r['urgency'] ?? ''] ?? '–' }}</b></div>
        <div class="stat"><small>Wichtigkeit</small><b>{{ Labels::IMPACT[$r['impact']['level'] ?? ''] ?? '–' }}</b> <small style="display:inline">{{ $r['impact']['score'] ?? '' }}/100</small></div>
        <div class="stat"><small>Anfälligkeit</small><b>{{ ucfirst($r['vulnerability']['label'] ?? '–') }}</b></div>
        <div class="stat"><small>Herkunft jetzt</small><b>@if (! empty($r['region'])){{ Labels::flag($r['region']['country'] ?? null) }} {{ $r['region']['label'] }}@else – @endif</b></div>
    </div>

    @include('partials.chain', ['r' => $r])

    <div class="seg" role="tablist" aria-label="Sicht" style="margin-top:18px">
        @foreach ($tabs as $k => $l)<a href="{{ route('app.product', ['key' => $product->key, 'rolle' => $k === 'ueberblick' ? null : $k]) }}" @class(['on' => $tab === $k])>{{ $l }}</a>@endforeach
    </div>

    @if ($tab === 'ueberblick')
        @if (! empty($r['positives']))
            <div class="good"><strong style="color:#1C6B30">Gute Nachrichten</strong>
                <ul>@foreach ($r['positives'] as $pp)<li>{{ $pp }}</li>@endforeach</ul></div>
        @endif
        @foreach ($groups as $g => $title)
            <h2 class="sec">{{ $title }}</h2>
            <div class="dimgrid">
            @foreach (collect($r['dimensions'] ?? [])->where('group', $g) as $d)@include('partials.dim', ['d' => $d])@endforeach
            </div>
        @endforeach
        @if (! empty($reference))
            <h2 class="sec">Weitere Informationen <span class="note" style="font-weight:400">(Referenz, nicht im Score)</span></h2>
            <div class="refs">@foreach ($reference as $x)@include('partials.ref', ['ref' => $x])@endforeach</div>
        @endif

    @elseif ($tab === 'einkauf')
        <p class="note">Sicht für den Einkauf: Preise, Marktanteile, Alternativen und Saison.</p>
        @if (! empty($r['opportunities']))
            <div class="good"><strong style="color:#1C6B30">Einkaufschancen</strong>
                <ul>@foreach ($r['opportunities'] as $pp)<li>{{ $pp }}</li>@endforeach</ul>
                <p class="note" style="margin:6px 0 0">Fallende Preise verändern den Risiko-Score nicht – sie sagen nichts über die Verfügbarkeit.</p></div>
        @endif
        <h2 class="sec">Preise</h2>
        <div class="dimgrid">@foreach ($extra['dims'] as $d)@include('partials.dim', ['d' => $d])@endforeach</div>
        @if (! empty($extra['refs']))<div class="refs" style="margin-top:12px">@foreach ($extra['refs'] as $x)@include('partials.ref', ['ref' => $x])@endforeach</div>
        @else<div class="panel" style="margin-top:12px"><span class="gap">Datenlücke</span> <span class="note">– für diese Sorte liegen keine Preisangaben vor.</span></div>@endif

        <h2 class="sec">Großhandel Deutschland <span class="note" style="font-weight:400">(BLE, wöchentlich)</span></h2>
        @php($ble = $extra['ble'] ?? null)
        <div class="panel">
        @if (! $ble)
            <span class="gap">Datenlücke</span> <span class="note">– für diese Sorte liegt kein aktueller Großhandelspreis vor.</span>
        @else
            @php($u = ($ble->payload['unit'] ?? 'kg') === 'stueck' ? 'Stück' : 'kg')
            <p style="margin:0 0 8px"><b style="font-size:20px">{{ number_format($ble->value / 100, 2, ',', '.') }} €</b> <span class="note">je {{ $u }} · Durchschnitt der gemeldeten Sorten und Größen · {{ str_replace('-W', ' KW ', $ble->period) }}</span></p>
            @foreach ($ble->payload['origins'] ?? [] as $o)
                <p style="margin:0 0 4px">{{ $o['origin'] }} <span class="note">· {{ number_format($o['price'] / 100, 2, ',', '.') }} € je {{ $u }}
                    · Vorwoche {{ $o['vw_pct'] === null ? 'Datenlücke' : (($o['vw_pct'] > 0 ? '+' : '').number_format($o['vw_pct'], 1, ',', '.').' %') }}
                    · Vorjahr {{ $o['vj_pct'] === null ? 'Datenlücke' : (($o['vj_pct'] > 0 ? '+' : '').number_format($o['vj_pct'], 1, ',', '.').' %') }}</span></p>
            @endforeach
            <p class="note" style="margin:8px 0 0">Quelle: BLE Marktpreisbericht Obst &amp; Gemüse (Großmärkte Frankfurt, Hamburg, München, Berlin), Stand {{ $ble->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}. Preise im deutschen Großhandel, nicht für Österreich; Veränderung nur aus vergleichbaren Meldungen. Kein Teil des Risiko-Scores.</p>
        @endif
        </div>

        @if (! empty($extra['banana']) || $product->key === 'banane')
            @php($bn = $extra['banana'] ?? null)
            <h2 class="sec">Weltmarktpreis Bananen <span class="note" style="font-weight:400">(IMF, monatlich)</span></h2>
            <div class="panel">
            @if (! $bn)
                <span class="gap">Datenlücke</span> <span class="note">– Bananenpreis noch nicht abgerufen.</span>
            @else
                <p style="margin:0 0 4px"><b style="font-size:20px">{{ number_format($bn['value'], 0, ',', '.') }} $</b> <span class="note">je Tonne · {{ \Illuminate\Support\Carbon::parse($bn['period'].'-01')->locale('de')->translatedFormat('F Y') }}</span></p>
                <p style="margin:0">Vormonat {{ $bn['mom'] === null ? 'Datenlücke' : (($bn['mom'] > 0 ? '+' : '').number_format($bn['mom'], 1, ',', '.').' %') }} · Vorjahresmonat {{ $bn['yoy'] === null ? 'Datenlücke' : (($bn['yoy'] > 0 ? '+' : '').number_format($bn['yoy'], 1, ',', '.').' %') }}</p>
                <p class="note" style="margin:6px 0 0">Quelle: IMF Primary Commodity Prices über FRED, Weltmarktpreis (US-Dollar), Stand {{ $bn['fetched']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}. Der Wert kommt mit gut einem Monat Verzug. Kein Teil des Risiko-Scores.</p>
            @endif
            </div>
        @endif

        <h2 class="sec">Markt und Herkunft</h2>
        @php($m = $extra['market'] ?? null)
        <div class="stats">
            <div class="stat"><small>Importwert (12 Monate)</small><b>@if (isset($m['imports']['eur'])){{ number_format($m['imports']['eur'] / 1e6, 1, ',', '.') }} Mio. €@else<span class="gap">Datenlücke</span>@endif</b></div>
            <div class="stat"><small>Inlandsanteil am Angebot</small><b>@if (isset($m['share']['value'])){{ round($m['share']['value'] * 100) }} %@else<span class="gap">Datenlücke</span>@endif</b></div>
            <div class="stat"><small>Herkunftskonzentration</small><b>@if (isset($m['hhi']['label'])){{ ucfirst($m['hhi']['label']) }}@else<span class="gap">Datenlücke</span>@endif</b></div>
        </div>

        <h2 class="sec">Alternativen bei Ausfall</h2>
        <div class="panel">
        @if ($product->alternatives->isEmpty())
            <span class="gap">Datenlücke</span> <span class="note">– keine Ausweichregionen hinterlegt.</span>
        @else
            <div class="prodchips">@foreach ($product->alternatives as $a)<a style="cursor:default">{{ \App\Modules\FreshRadar\Risk\Labels::flag($a->country_iso2) }} {{ $a->label }}</a>@endforeach</div>
            <p class="note" style="margin:10px 0 0">Redaktionell hinterlegte Ausweichregionen (Stammdaten), keine Verfügbarkeitszusage. Aktuelle Wetterlage dort: <a href="{{ route('app.weather') }}" style="color:var(--accent)">Wetterkarte</a>.</p>
        @endif
        </div>

        <h2 class="sec">Saison in {{ \App\Support\Market::profile()['name'] }}</h2>
        <div class="panel">
        @if (empty($season))<span class="note">Reine Importware – keine heimische Saison.</span>
        @else
            <div class="months">@foreach ($months as $i => $ml)<span @class(['on' => in_array($i + 1, $season), 'now' => $i + 1 === $thisMonth])>{{ $ml }}</span>@endforeach</div>
            <p class="note" style="margin:8px 0 0">Blau = heimische Saison (Stammdaten){{ $product->storable ? ', Lagerware' : '' }}. Rahmen = aktueller Monat.@if (\App\Support\Market::current() !== 'AT') Für {{ \App\Support\Market::profile()['name'] }} vorerst wie in Österreich angenommen (Startwert).@endif</p>
        @endif
        </div>

    @elseif ($tab === 'dispo')
        <p class="note">Sicht für die Disposition: Wetter, Ereignisse, Transportweg und Seewege.</p>
        <h2 class="sec">Lage entlang der Lieferkette</h2>
        <div class="dimgrid">@foreach ($extra['dims'] as $d)@include('partials.dim', ['d' => $d])@endforeach</div>

        <h2 class="sec">Wetter in der Herkunftsregion – 14 Tage</h2>
        @php($fc = $extra['forecast'])
        @if (! $fc)
            <div class="panel"><span class="gap">Datenlücke</span> <span class="note">– keine Vorhersage für {{ $r['region']['label'] ?? 'diese Region' }} abgerufen.</span></div>
        @else
            @php($pl = $fc->payload)
            @php($maxRain = max(5, max($pl['precip'])))
            <div class="panel">
                <svg viewBox="0 0 280 90" class="fc14" role="img" aria-label="Regen und Höchsttemperatur, 14 Tage">
                    @foreach ($pl['precip'] as $i => $mm)<rect x="{{ $i * 20 + 3 }}" y="{{ 60 - $mm / $maxRain * 56 }}" width="14" height="{{ max(0.5, $mm / $maxRain * 56) }}" rx="3" fill="#6FA8EE"><title>{{ $pl['days'][$i] ?? '' }}: {{ number_format($mm, 1, ',', '.') }} mm, {{ round($pl['tmin'][$i]) }}–{{ round($pl['tmax'][$i]) }} °C</title></rect>
                    <text x="{{ $i * 20 + 10 }}" y="74" text-anchor="middle" font-size="8" fill="#6E6E73">{{ isset($pl['days'][$i]) ? \Illuminate\Support\Carbon::parse($pl['days'][$i])->format('d') : '' }}</text>
                    <text x="{{ $i * 20 + 10 }}" y="86" text-anchor="middle" font-size="8" fill="#C93400">{{ round($pl['tmax'][$i]) }}°</text>@endforeach
                </svg>
                <p class="note" style="margin:6px 0 0">Balken = Regen (mm, größter {{ number_format(max($pl['precip']), 1, ',', '.') }} mm), darunter Tag im Monat und Höchsttemperatur. Summe 14 Tage: {{ number_format($pl['precip14'], 1, ',', '.') }} mm. Vorhersage (Modell, Open-Meteo.com), keine Messung · Stand {{ $fc->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
            </div>
        @endif

        @if (! empty($extra['refs']))<div class="refs" style="margin-top:12px">@foreach ($extra['refs'] as $x)@include('partials.ref', ['ref' => $x])@endforeach</div>@endif

        <h2 class="sec">Dieselpreis {{ \App\Support\Market::profile()['name'] }}</h2>
        @php($dz = $extra['diesel'] ?? null)
        <div class="panel">
        @if (! $dz)
            <span class="gap">Datenlücke</span> <span class="note">– {{ \App\Support\Market::profile()['unavailable']['diesel'] ?? 'Dieselpreis noch nicht abgerufen.' }}</span>
        @else
            <p style="margin:0 0 4px"><b style="font-size:20px">{{ number_format($dz['latest'], 0, ',', '.') }} €</b> <span class="note">je 1.000 Liter inkl. Steuern · Woche {{ \Illuminate\Support\Carbon::parse($dz['period'])->format('d.m.Y') }}</span></p>
            @if ($dz['change'] !== null)
                <p style="margin:0">{{ $dz['change'] > 0 ? '+' : '' }}{{ number_format($dz['change'], 1, ',', '.') }} % gegenüber {{ $dz['weeks'] }} Wochen davor{{ $dz['change'] <= config('freshradar_methodik.prices.opportunity.diesel_drop_pct') ? ' – Transportkosten sinken' : ($dz['change'] >= 5 ? ' – Transportkosten steigen' : '') }}</p>
            @endif
            <p class="note" style="margin:6px 0 0">Quelle: EU-Kommission, Weekly Oil Bulletin (wöchentlich). Der Anstieg über 4 Wochen fließt mit halbem Gewicht in „Preise &amp; Kosten“ ein; ein Rückgang verändert den Score nicht.</p>
        @endif
        </div>

        <h2 class="sec">Seewege</h2>
        <div class="panel">
        @forelse ($extra['chokepoints'] as $c)
            <p style="margin:0 0 6px;{{ $c['flag'] ? 'color:#C0261E;font-weight:600' : '' }}">{{ $c['label'] }}{{ $c['flag'] ? ' ⚠︎ auffällig' : '' }} <span class="note" style="font-weight:400">· {{ number_format($c['avg7'], 1, ',', '.') }} Durchfahrten/Tag · {{ $c['dev28'] === null ? 'Datenlücke' : ($c['dev28'] > 0 ? '+' : '').number_format($c['dev28'], 1, ',', '.').' % zu 28 Tagen davor' }}</span></p>
        @empty
            <span class="gap">Datenlücke</span> <span class="note">– Seewege noch nicht abgerufen.</span>
        @endforelse
            <p class="note" style="margin:6px 0 0">Quelle: IMF PortWatch, ca. 1 Woche Verzug. Gilt für Übersee-Ware; Landwege (Brenner u. a.) siehe Hinweise unten.</p>
        </div>

        @if (! empty($extra['transit']))
            <h2 class="sec">Transit-Hinweise <span class="note" style="font-weight:400">(kuratiert)</span></h2>
            <div class="refs">@foreach ($extra['transit'] as $t)<div class="dim"><b style="font-size:16px">{{ $t['titel'] ?? '' }}</b><p>{{ $t['beschreibung'] ?? '' }}</p>@if (! empty($t['quelle']))<div class="src">Quelle: <a href="{{ $t['quelle'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Internetseite</a></div>@endif</div>@endforeach</div>
        @endif

    @else
        <p class="note">Sicht für das Qualitätsmanagement: Haltbarkeit, Warnmeldungen und Pflanzenschutz.</p>
        <h2 class="sec">Qualität und Haltbarkeit</h2>
        <div class="dimgrid">@foreach ($extra['dims'] as $d)@include('partials.dim', ['d' => $d])@endforeach</div>
        <div class="stats" style="margin-top:12px">
            <div class="stat"><small>Haltbarkeit</small><b>{{ ucfirst($product->durability ?? '–') }}</b></div>
            <div class="stat"><small>Lagerware</small><b>{{ $product->storable ? 'Ja' : 'Nein' }}</b></div>
        </div>

        <h2 class="sec">Lebensmittelwarnungen (RASFF)</h2>
        @php($ra = $extra['rasff'])
        <div class="panel">
        @if (! $ra)
            <span class="gap">Datenlücke</span> <span class="note">– Lebensmittelwarnungen noch nicht abgerufen oder kein Herkunftsland.</span>
        @else
            @php($sp = $extra['rasffSplit'])
            @if (isset($ra->payload['items']))
                <p style="margin:0 0 8px"><b>{{ count($sp['mine']) }} Meldung(en) zu {{ $product->name_de }}</b> aus {{ $r['region']['country_name'] ?? '' }} in den letzten 30 Tagen
                    <span class="note">· dazu {{ $sp['other'] }} weitere Meldung(en) für das Land (andere Sorten, Obst/Gemüse/Nüsse)</span></p>
                @forelse ($sp['mine'] as $n)
                    <p style="margin:0 0 6px;font-size:15px">{{ $n['subject'] }} <span class="note">· {{ $n['reference'] }} · {{ $n['date'] }}</span></p>
                @empty
                    <p class="note" style="margin:0 0 6px">Keine Meldung, die dieser Sorte zugeordnet werden kann.</p>
                @endforelse
                <p class="note" style="margin:6px 0 0">Zuordnung über die Begriffe im Meldungstitel (redaktionelle Liste, Titel englisch) – eine Meldung ohne Sortenbegriff erscheint hier nicht. Quelle: EU-Schnellwarnsystem RASFF · Stand {{ $ra->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
            @else
                <p style="margin:0 0 8px"><b>{{ $ra->value }} Meldung(en)</b> für {{ $r['region']['country_name'] ?? '' }} in den letzten 30 Tagen (Obst, Gemüse, Nüsse). <span class="note">Nur dem Land zugeordnet, nicht dieser Sorte – die Zuordnung zur Sorte erscheint nach dem nächsten Abruf.</span></p>
                @foreach ($ra->payload['latest'] ?? [] as $n)
                    <p style="margin:0 0 6px;font-size:15px">{{ $n['subject'] }} <span class="note">· {{ $n['reference'] }} · {{ $n['date'] }}</span></p>
                @endforeach
                <p class="note" style="margin:6px 0 0">Quelle: EU-Schnellwarnsystem RASFF · Stand {{ $ra->fetched_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
            @endif
        @endif
        </div>

        <h2 class="sec">Pflanzenschutz (EPPO)</h2>
        @php($e = $extra['eppo'])
        <div class="panel">
        @if (empty($e) || isset($e['gap']))
            <span class="gap">Datenlücke</span> <span class="note">– {{ \App\Modules\FreshRadar\Risk\Labels::neutral($e['gap'] ?? 'Pflanzenschutzdaten noch nicht abgerufen') }}</span>
        @else
            <p style="margin:0">{{ $e['count'] ?? 0 }} neu regulierte(r) Schädling(e) in den letzten 2 Jahren{{ ! empty($e['names']) ? ': '.implode(', ', array_slice($e['names'], 0, 5)) : '' }}.</p>
            <p class="note" style="margin:6px 0 0">Quelle: EPPO Global Database · Stand {{ $e['asof'] ?? '–' }}. Das ist eine Regulierungsliste, kein aktueller Befall.</p>
        @endif
        </div>

        @if (! empty($extra['regs']))
            <h2 class="sec">Regelwerk und Handel <span class="note" style="font-weight:400">(kuratiert)</span></h2>
            <div class="refs">@foreach ($extra['regs'] as $t)<div class="dim"><b style="font-size:16px">{{ $t['titel'] ?? '' }}</b><p>{{ $t['beschreibung'] ?? '' }}</p><div class="src">{{ $t['datum'] ?? '' }}@if (! empty($t['quelle'])) · <a href="{{ $t['quelle'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Quelle</a>@endif</div></div>@endforeach</div>
        @endif
    @endif

    <h2 class="sec">Maßnahmen</h2>
    <div class="panel">
    @forelse ($actions as $a)
        <p style="margin:0 0 8px"><b>{{ $a->title }}</b> <span class="note">· {{ \App\Modules\FreshRadar\Models\Action::STATUS[$a->status] }}{{ $a->owner ? ' · '.$a->owner : '' }}{{ $a->due_date ? ' · bis '.$a->due_date->format('d.m.Y') : '' }}{{ $a->shared ? ' · geteilt von '.($a->user->name ?? '–') : '' }}</span></p>
    @empty
        <span class="note">Keine offenen Maßnahmen zu dieser Sorte.</span>
    @endforelse
        <p style="margin:8px 0 0"><a href="{{ route('app.actions', ['produkt' => $product->key]) }}#neu" style="color:var(--accent)">Maßnahme anlegen ›</a></p>
    </div>

    <p class="note" style="margin-top:28px">Methodik {{ $r['methodology'] ?? '–' }} · berechnet {{ $at ? \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna')->format('d.m.Y H:i') : '–' }} · Datenlage {{ $r['coverage_label'] ?? '–' }} ({{ round(($r['coverage'] ?? 0) * 100) }} %). {{ $r['impact']['note'] ?? '' }}</p>
@endif
@endsection
