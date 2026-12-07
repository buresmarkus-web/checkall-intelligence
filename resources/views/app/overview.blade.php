@extends('layouts.app')
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $urgColor = ['now' => '#C0261E', 'high' => '#C93400', 'data' => '#6E6E73', 'watch' => '#B38600', 'normal' => '#248A3D'];
@endphp
@section('content')
<h1 class="page">Obst &amp; Gemüse</h1>
<p class="sub">Aktuelle Lage und dauerhafte Anfälligkeit aller {{ $rows->count() ?: '' }} beobachteten Sorten – mit Quelle und Stand.</p>

@if ($counts->isEmpty())
    <div class="panel">Noch keine Berechnung vorhanden.</div>
@else
    <div class="cards">
        @foreach (Labels::LEVEL as $k => $label)
            <div class="card"><b style="color:{{ Labels::LEVEL_COLOR[$k] }}">{{ $counts[$k] ?? 0 }}</b><span>{{ $label }}</span></div>
        @endforeach
    </div>
    <p class="note">Stand {{ \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna')->format('d.m.Y H:i') }} · Methodik {{ $rows->first()['r']['methodology'] ?? '–' }}</p>

    <form class="tools" method="get" id="f">
        @if ($cat)<input type="hidden" name="kategorie" value="{{ $cat }}">@endif @if ($merk)<input type="hidden" name="merkliste" value="1">@endif
        <input type="search" name="q" value="{{ $q }}" placeholder="Sorte suchen" aria-label="Sorte suchen">
        <div class="seg">
            @foreach ([null => 'Alle', 'obst' => 'Obst', 'gemuese' => 'Gemüse'] as $k => $l)
                <a href="{{ route('app.overview', array_filter(['kategorie' => $k, 'q' => $q, 'merkliste' => $merk ? 1 : null])) }}" @class(['on' => ($cat ?: null) === $k])>{{ $l }}</a>
            @endforeach
        </div>
        <div class="seg"><a href="{{ route('app.overview', array_filter(['kategorie' => $cat, 'q' => $q, 'merkliste' => $merk ? null : 1])) }}" @class(['on' => $merk])>★ Meine Merkliste</a></div>
    </form>

    <div class="list">
    @forelse ($rows as $x)
        @php($r = $x['r'])
        @php($u = $r['urgency'] ?? 'data')
        <a class="row" href="{{ route('app.product', $x['product']->key) }}">
            <div class="who"><b>{{ trim(($x['product']->icon ?? '').' '.$x['product']->name_de) }}</b><small>{{ $x['product']->family }}</small></div>
            <div class="state">@include('partials.level-chip', ['level' => $r['level'] ?? 'unclear']) @include('partials.trend', ['trend' => $trends[$x['product']->id] ?? null])<small>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['headline'] ?? '') }}</small></div>
            <div class="cell"><small>Herkunft jetzt</small>
                @if (! empty($r['region']))<b>{{ Labels::flag($r['region']['country'] ?? null) }} {{ $r['region']['label'] }}</b>@else<b>–</b>@endif</div>
            <div class="cell"><small>Wichtigkeit · Anfälligkeit</small><b>{{ Labels::IMPACT[$r['impact']['level'] ?? ''] ?? '–' }} · {{ ucfirst($r['vulnerability']['label'] ?? '–') }}</b></div>
            <div class="act"><span class="chip" style="background:{{ $urgColor[$u] ?? '#6E6E73' }}18;color:{{ $urgColor[$u] ?? '#6E6E73' }}">{{ Labels::URGENCY[$u] ?? '–' }}</span></div>
        </a>
    @empty
        <div class="row"><div class="who"><b>{{ $merk ? 'Deine Merkliste ist leer – auf einer Sorte „Merken“ wählen.' : 'Keine Sorte gefunden.' }}</b></div></div>
    @endforelse
    </div>

    @if (! empty($climate['enso']) || ! empty($climate['chokepoints']))
        <h2 style="margin:40px 0 12px">Klima und Seewege <span class="note" style="font-weight:400">(Referenz, nicht im Score)</span></h2>
        <div class="panel">
            @if (! empty($climate['enso']))
                <p style="margin:0 0 10px"><strong>El Niño / La Niña (NOAA):</strong>
                    {{ $climate['enso']['phase'] === 'neutral' ? 'neutral' : $climate['enso']['phase'].' '.$climate['enso']['level'] }}
                    (Index {{ number_format($climate['enso']['value'], 2, ',', '.') }}, {{ $climate['enso']['season'] }} {{ $climate['enso']['year'] }}) · abgerufen {{ $climate['enso']['asof'] }}</p>
            @endif
            @if (! empty($climate['chokepoints']))
                <div style="overflow-x:auto"><table style="min-width:560px">
                    <thead><tr><th>Seeweg</th><th>Durchfahrten/Tag (7 Tage)</th><th>vs. 28 Tage davor</th><th>vs. Vorjahr</th><th>Stand</th></tr></thead>
                    <tbody>
                    @foreach ($climate['chokepoints'] as $c)
                        <tr style="{{ $c['flag'] ? 'color:#C0261E;font-weight:600' : '' }}">
                            <td>{{ $c['label'] }}{{ $c['flag'] ? ' ⚠︎ auffällig' : '' }}</td>
                            <td>{{ number_format($c['avg7'], 1, ',', '.') }}</td>
                            <td>{{ $c['dev28'] === null ? 'Datenlücke' : ($c['dev28'] > 0 ? '+' : '').number_format($c['dev28'], 1, ',', '.').' %' }}</td>
                            <td>{{ $c['dev_year'] === null ? 'Datenlücke' : ($c['dev_year'] > 0 ? '+' : '').number_format($c['dev_year'], 1, ',', '.').' %' }}</td>
                            <td>{{ $c['day'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                <p class="note">Quelle: IMF PortWatch (Satelliten-AIS, geschätzt, ca. 1 Woche Verzug), nicht Zolldaten.</p>
            @endif
        </div>
    @endif
    <div class="panel" style="margin-top:24px"><strong>So lesen Sie die Übersicht</strong>
        <ul style="line-height:1.7;margin:8px 0 0;padding-left:1.2rem">
            <li><strong>Lage jetzt</strong>: aktuelle Signale (Wetterwarnungen, Katastrophen-Ereignisse, Kostenanstieg). „Unklar“ heißt: Es fehlen Daten, deshalb keine Entwarnung.</li>
            <li><strong>Anfälligkeit</strong>: dauerhafte Eigenschaft (wenige Lieferländer, weiter Weg, kurze Haltbarkeit).</li>
            <li><strong>Wichtigkeit</strong>: Näherung aus Marktgröße, Herkunftskonzentration, Saison und Alternativen – keine Umsatzmessung.</li>
            <li><strong>Handlung</strong> verbindet Lage und Wichtigkeit.</li>
        </ul></div>
@endif
@endsection
