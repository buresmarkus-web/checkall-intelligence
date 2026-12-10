@extends('layouts.app', ['title' => 'Energie – Heute'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $stand = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->timezone('Europe/Vienna')->format('d.m.Y H:i') : '–';
    $price = fn ($c) => $c ? ($c['value'] >= 100 ? $fmt($c['value'], 0) : $fmt($c['value'], 1)) : null;
@endphp
@section('content')
<h1 class="page">Heute · {{ $profile['name'] }}</h1>
<p class="sub">Strompreis, Erzeugung und Weltmarkt auf einen Blick. Jede Zahl mit Stand; wo es keine Daten gibt, steht „Datenlücke“.</p>
@include('partials.legend')

<h2 class="sec" style="margin-top:8px">{{ __('Lage je Energieträger') }}</h2>
<p class="note" style="margin-top:-6px">Export für {{ $profile['name'] }}: <a href="{{ route('energy.export', 'pdf') }}" style="color:var(--accent)">PDF</a> · <a href="{{ route('energy.export', 'csv') }}" style="color:var(--accent)">{{ __('CSV (Excel)') }}</a></p>
<div class="en-cards">@foreach ($lage['carriers'] as $r)@include('energy.partials.lage-card', ['r' => $r])@endforeach</div>
<p class="note" style="margin-top:8px">Methodik {{ $lage['version'] }} · <a href="{{ route('energy.explain') }}" style="color:var(--accent)">{{ __('So wird bewertet') }}</a> · Wasserkraft, Wind, Photovoltaik, Biomasse, Kohle, Atom und CO₂ werden noch nicht bewertet, sondern nur gemessen.</p>

<h2 class="sec">{{ __('Was ist neu seit gestern?') }}</h2>
@php
    $kind = ['worse' => ['Schlechter', '#C0261E'], 'urgency' => ['Handlung geändert', '#C93400'], 'data' => ['Datenlage geändert', '#6E6E73'], 'better' => ['Besser', '#248A3D']];
@endphp
<div class="panel">
    @if (! $trend['ref'])
        <span class="note">Noch kein Vergleichsstand. Die Änderungen erscheinen, sobald es eine Berechnung gibt, die mindestens 20 Stunden zurückliegt.</span>
    @elseif ($trend['changes'] === [])
        Kein Energieträger hat Stufe oder Handlung gewechselt <span class="note">(verglichen mit {{ $trend['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }})</span>.
    @else
        <ul style="margin:0;padding-left:20px">@foreach ($trend['changes'] as $c)<li><strong>{{ $c['name'] }}:</strong> <span class="chip" style="background:{{ $kind[$c['kind']][1] }}18;color:{{ $kind[$c['kind']][1] }}">{{ $kind[$c['kind']][0] }}</span> {{ $c['text'] }}</li>@endforeach</ul>
        <p class="note" style="margin-bottom:0">Verglichen mit {{ $trend['ref']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
    @endif
</div>

@if ($lage['opportunities'])
<h2 class="sec">{{ __('Einkaufschancen') }}</h2>
<div class="panel"><ul style="margin:0;padding-left:20px">@foreach ($lage['opportunities'] as $o)<li><strong>{{ $o['carrier'] }}:</strong> {{ $o['text'] }}</li>@endforeach</ul>
    <p class="note" style="margin-bottom:0">Fallende Preise senken die Lage nicht, sie sind eine Gelegenheit zum Einkauf.</p></div>
@endif

<h2 class="sec">{{ __('Kennzahlen') }}</h2>

<div class="en-tiles">
    @if ($power)
        <div class="en-tile"><span class="k">{{ __('Strom Day-Ahead, Tagesschnitt') }}</span><span class="v">{{ $fmt($power['value'], 0) }} <small>€/MWh</small></span>
            <span class="d">@include('energy.partials.chg', ['pct' => $power['day'], 'label' => 'zu gestern'])</span></div>
    @else
        <div class="en-tile gap"><span class="k">{{ __('Strom Day-Ahead') }}</span><span class="v">{{ __('Datenlücke') }}</span><span class="d note">{{ __('Für diesen Markt liegt gerade kein Preis vor.') }}</span></div>
    @endif
    @if ($mix && $mix['renewable'] !== null)
        <div class="en-tile"><span class="k">{{ __('Erneuerbaren-Anteil am Verbrauch') }}</span><span class="v">{{ $fmt($mix['renewable'], 0) }} <small>%</small></span><span class="d note">Stand {{ $mix['at'] ? $mix['at']->timezone('Europe/Vienna')->format('H:i') : '–' }} Uhr</span></div>
    @else
        <div class="en-tile gap"><span class="k">{{ __('Erneuerbaren-Anteil') }}</span><span class="v">{{ __('Datenlücke') }}</span></div>
    @endif
    @if ($brent)
        <div class="en-tile"><span class="k">{{ __('Rohöl Brent') }}</span><span class="v">{{ $price($brent) }} <small>$/Fass</small></span><span class="d">@include('energy.partials.chg', ['pct' => $brent['prev'], 'label' => 'zum '.$brent['prev_label']])</span></div>
    @else
        <div class="en-tile gap"><span class="k">{{ __('Rohöl Brent') }}</span><span class="v">{{ __('Datenlücke') }}</span></div>
    @endif
    @if ($diesel)
        <div class="en-tile"><span class="k">Diesel {{ $profile['short'] }}</span><span class="v">{{ $fmt($diesel['value'], 0) }} <small>€/1.000 l</small></span><span class="d">@include('energy.partials.chg', ['pct' => $diesel['prev'], 'label' => 'zur Vorwoche'])</span></div>
    @else
        <div class="en-tile gap"><span class="k">Diesel {{ $profile['short'] }}</span><span class="v">{{ __('Datenlücke') }}</span><span class="d note">{{ $market === 'CH' ? 'Für die Schweiz gibt es keine offene Preisreihe.' : 'Aktuell kein Wert.' }}</span></div>
    @endif
    <div class="en-tile gap"><span class="k">{{ __('Gasspeicher EU') }}</span><span class="v">{{ __('Datenlücke') }}</span><span class="d note">Anbindung folgt.</span></div>
    <div class="en-tile gap"><span class="k">{{ __('CO₂-Preis (EU)') }}</span><span class="v">{{ __('Datenlücke') }}</span><span class="d note">{{ __('Keine freie Tagesquelle.') }}</span></div>
</div>

<h2 class="sec">{{ __('Strompreis heute und morgen') }}</h2>
<div class="panel">
    @if ($power)
        @include('energy.partials.price-chart', ['points' => $power['points'], 'tomorrow' => $power['tomorrow']])
        <p class="note" style="margin-top:8px">Tagesschnitt {{ $fmt($power['value'], 0) }} €/MWh · niedrigster Stundenwert {{ $power['min'] !== null ? $fmt($power['min'], 0) : '–' }} · höchster {{ $power['max'] !== null ? $fmt($power['max'], 0) : '–' }}
            @if ($power['week_avg'] !== null) · Schnitt der letzten 7 Tage {{ $fmt($power['week_avg'], 0) }}@endif · Stand {{ $stand($power['fetched']) }}</p>
    @else
        <p><strong>{{ __('Datenlücke') }}</strong> – für {{ $profile['name'] }} liegt gerade kein Strompreis vor.</p>
    @endif
</div>

<h2 class="sec">{{ __('Ausblick Wind und Sonne') }}</h2>
<div class="panel">
    @if ($outlook && $outlook['hours'] >= config('energyradar_methodik.potential.min_hours'))
        <p style="margin-top:0">In den nächsten <strong>{{ $outlook['hours'] }} Stunden</strong> ({{ $outlook['from']->timezone('Europe/Vienna')->format('d.m. H:i') }} bis {{ $outlook['until']->timezone('Europe/Vienna')->format('d.m. H:i') }}) decken Wind und Sonne voraussichtlich <strong>{{ $fmt($outlook['coverage_pct'], 0) }} %</strong> des Stromverbrauchs.
        @if ($outlook['ref_pct'] !== null)In den letzten 7 Tagen waren es zur gleichen Tageszeit <strong>{{ $fmt($outlook['ref_pct'], 0) }} %</strong>.@else<span class="note"> {{ __('Vergleichswert der letzten 7 Tage: Datenlücke.') }}</span>@endif</p>
        @if ($outlook['lowest_pct'] !== null)<p class="note" style="margin-bottom:0">Schwächstes 6-Stunden-Fenster: {{ $fmt($outlook['lowest_pct'], 0) }} % Deckung. Prognose, keine Messung; Stand {{ $stand($outlook['fetched']) }}.</p>@endif
    @elseif ($outlook)
        <p style="margin:0"><strong>{{ __('Datenlücke') }}</strong> – die Prognose reicht für {{ $profile['name'] }} gerade nur {{ $outlook['hours'] }} Stunden voraus (nötig sind {{ config('energyradar_methodik.potential.min_hours') }}). Sie wird mehrmals täglich erneuert.</p>
    @else
        <p style="margin:0"><strong>{{ __('Datenlücke') }}</strong> – für {{ $profile['name'] }} liegt gerade keine vollständige Wind- und Sonnenprognose vor.</p>
    @endif
</div>

<h2 class="sec">{{ __('Woher der Strom gerade kommt') }}</h2>
<div class="panel">
    @if ($mix)
        <div class="en-mix" role="img" aria-label="Erzeugungsmix">@foreach ($mix['rows'] as $r)<i style="width:{{ $r['share'] }}%;background:{{ $r['color'] }}" title="{{ $r['label'] }} {{ $fmt($r['share'], 1) }} %"></i>@endforeach</div>
        <div class="en-legend">@foreach ($mix['rows'] as $r)<span><i style="background:{{ $r['color'] }}"></i>{{ $r['label'] }} <strong>{{ $r['share'] < 0.5 ? '< 1' : $fmt($r['share'], 0) }} %</strong></span>@endforeach</div>
        <p class="note" style="margin-top:10px">Erzeugung gesamt {{ $fmt($mix['total_mw'] / 1000, 1) }} GW
            @if ($mix['load_mw'] !== null) · Verbrauch {{ $fmt($mix['load_mw'] / 1000, 1) }} GW @endif
            @if ($mix['net_import_mw'] !== null) · Austausch mit dem Ausland {{ $mix['net_import_mw'] >= 0 ? 'Import' : 'Export' }} {{ $fmt(abs($mix['net_import_mw']) / 1000, 1) }} GW @endif
            · Stand {{ $mix['at'] ? $mix['at']->timezone('Europe/Vienna')->format('d.m.Y H:i') : '–' }}</p>
    @else
        <p><strong>{{ __('Datenlücke') }}</strong> {{ __('– der Erzeugungsmix liegt gerade nicht vor.') }}</p>
    @endif
</div>

<h2 class="sec">{{ __('Preise im Überblick') }}</h2>
<div class="panel en-scroll">
    <table class="en-table">
        <thead><tr><th>{{ __('Preis') }}</th><th class="num">{{ __('Aktuell') }}</th><th class="num">{{ __('zur Vorperiode') }}</th><th class="num">{{ __('zum Vorjahr') }}</th><th>{{ __('Verlauf') }}</th><th>{{ __('Takt · Stand') }}</th></tr></thead>
        <tbody>
        @php
            $rows = [
                ['Strom Base '.$profile['short'], $power ? $fmt($power['value'], 0) : null, '€/MWh', $power['day'] ?? null, 'Vortag', $power['year'] ?? null, $power['daily'] ?? [], 'täglich', ($power ? 'Stand '.$stand($power['fetched']) : null), 'Energy-Charts'],
                ['Brent (Welt)', $price($brent), '$/Fass', $brent['prev'] ?? null, $brent['prev_label'] ?? '', $brent['year'] ?? null, $brent['series'] ?? [], $brent['cadence'] ?? '', $brent['stand'] ?? null, 'FRED / EIA'],
                ['Erdgas (EU)', $price($gas), '$/MMBtu', $gas['prev'] ?? null, $gas['prev_label'] ?? '', $gas['year'] ?? null, $gas['series'] ?? [], $gas['cadence'] ?? '', $gas['stand'] ?? null, 'FRED / IMF'],
                ['Kohle (Welt)', $price($coal), '$/t', $coal['prev'] ?? null, $coal['prev_label'] ?? '', $coal['year'] ?? null, $coal['series'] ?? [], $coal['cadence'] ?? '', $coal['stand'] ?? null, 'FRED / IMF'],
                ['Uran (Welt)', $price($uranium), '$/lb', $uranium['prev'] ?? null, $uranium['prev_label'] ?? '', $uranium['year'] ?? null, $uranium['series'] ?? [], $uranium['cadence'] ?? '', $uranium['stand'] ?? null, 'FRED / IMF'],
                ['Diesel '.$profile['short'], $diesel ? $fmt($diesel['value'], 0) : null, '€/1.000 l', $diesel['prev'] ?? null, $diesel['prev_label'] ?? '', $diesel['year'] ?? null, $diesel['series'] ?? [], $diesel['cadence'] ?? '', $diesel['stand'] ?? null, 'EU Oil Bulletin'],
            ];
        @endphp
        @foreach ($rows as [$name, $val, $unit, $prev, $prevLabel, $yoy, $series, $cad, $fetched, $src])
            <tr>
                <td><strong>{{ $name }}</strong></td>
                @if ($val !== null)
                    <td class="num"><strong>{{ $val }}</strong> <small class="note">{{ $unit }}</small></td>
                    <td class="num">@include('energy.partials.chg', ['pct' => $prev, 'label' => $prevLabel])</td>
                    <td class="num">@include('energy.partials.chg', ['pct' => $yoy])</td>
                    <td>@include('energy.partials.spark', ['series' => $series])</td>
                    <td class="note">{{ $cad }} · {{ $fetched }}@if ($isAdmin)<br>{{ $src }}@endif</td>
                @else
                    <td class="num" colspan="4"><strong style="color:var(--muted)">{{ __('Datenlücke') }}</strong></td>
                    <td class="note">{{ __('kein aktueller Wert') }}</td>
                @endif
            </tr>
        @endforeach
        <tr><td><strong>{{ __('CO₂ (EU-Zertifikat)') }}</strong></td><td class="num" colspan="4"><strong style="color:var(--muted)">{{ __('Datenlücke') }}</strong></td><td class="note">{{ __('keine freie Tagesquelle') }}</td></tr>
        <tr><td><strong>{{ __('Terminpreise Strom') }}</strong></td><td class="num" colspan="4"><strong style="color:var(--muted)">{{ __('Datenlücke') }}</strong></td><td class="note">{{ __('nur über kostenpflichtigen Feed') }}</td></tr>
        </tbody>
    </table>
    <p class="note" style="margin-top:10px">Vorperiode: Vortag (täglich), Vorwoche (wöchentlich), Vormonat (monatlich). Strom: „zum Vorjahr“ vergleicht den 7-Tage-Schnitt mit dem der gleichen Woche des Vorjahres. Ein „–“ heißt: keine Vergleichsbasis, nicht „unverändert“.</p>
</div>

@if (count($compare) > 1)
<h2 class="sec">{{ __('DACH im Vergleich') }}</h2>
<div class="panel en-scroll">
    <table class="en-table">
        <thead><tr><th>{{ __('Markt') }}</th><th class="num">{{ __('Strom Day-Ahead') }}</th><th class="num">{{ __('zu gestern') }}</th><th class="num">{{ __('Erneuerbaren-Anteil') }}</th><th>{{ __('größte Erzeugungsart') }}</th></tr></thead>
        <tbody>
        @foreach ($compare as $k => $c)
            <tr @if ($k === $market) style="font-weight:600" @endif>
                <td><a href="{{ request()->fullUrlWithQuery(['markt' => $k]) }}" style="color:inherit">{{ config("markets.markets.$k.flag") }} {{ config("markets.markets.$k.name") }}</a></td>
                @if ($c['power'])
                    <td class="num">{{ $fmt($c['power']['value'], 0) }} <small class="note">€/MWh</small></td>
                    <td class="num">@include('energy.partials.chg', ['pct' => $c['power']['day']])</td>
                @else
                    <td class="num" colspan="2"><span style="color:var(--muted)">{{ __('Datenlücke') }}</span></td>
                @endif
                <td class="num">{{ $c['mix'] && $c['mix']['renewable'] !== null ? $fmt($c['mix']['renewable'], 0).' %' : 'Datenlücke' }}</td>
                <td>{{ $c['mix'] && $c['mix']['rows'] ? $c['mix']['rows'][0]['label'].' ('.$fmt($c['mix']['rows'][0]['share'], 0).' %)' : 'Datenlücke' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
