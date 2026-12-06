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

    <form class="tools" method="get">
        <input type="search" name="q" value="{{ $q }}" placeholder="Sorte suchen">
        <select name="kategorie" onchange="this.form.submit()">
            <option value="">Obst und Gemüse</option>
            <option value="obst" @selected($cat === 'obst')>Obst</option>
            <option value="gemuese" @selected($cat === 'gemuese')>Gemüse</option>
        </select>
        <button class="btn" type="submit">Anzeigen</button>
    </form>

    <div class="tablewrap"><table>
        <thead><tr><th>Sorte</th><th>Lage jetzt</th><th>Anfälligkeit</th><th>Herkunft jetzt</th><th>Wichtigkeit</th><th>Handlung</th><th>Datenlage</th></tr></thead>
        <tbody>
        @forelse ($rows as $x)
            @php($r = $x['r'])
            <tr>
                <td><a href="{{ route('app.product', $x['product']->key) }}" style="color:var(--accent);font-weight:600">{{ trim(($x['product']->icon ?? '').' '.$x['product']->name_de) }}</a><small>{{ $x['product']->family }}</small></td>
                <td>@include('partials.level-chip', ['level' => $r['level'] ?? 'unclear'])
                    @if (($r['level'] ?? '') !== 'unclear' && ($r['score'] ?? null) !== null)<small>Lage-Wert {{ round($r['score']) }} von 100</small>@endif
                    <small>{{ $r['headline'] ?? '' }}</small></td>
                <td>{{ ucfirst($r['vulnerability']['label'] ?? '–') }}</td>
                <td>@if (! empty($r['region'])){{ Labels::flag($r['region']['country'] ?? null) }} {{ $r['region']['label'] }}<small>{{ ($r['region']['type'] ?? '') === 'at' ? 'Österreich (Saison)' : 'Import' }}</small>@else –@endif</td>
                <td>{{ Labels::IMPACT[$r['impact']['level'] ?? ''] ?? '–' }}</td>
                <td><span class="chip" style="background:{{ $urgColor[$r['urgency'] ?? 'data'] ?? '#6E6E73' }}18;color:{{ $urgColor[$r['urgency'] ?? 'data'] ?? '#6E6E73' }}">{{ Labels::URGENCY[$r['urgency'] ?? ''] ?? '–' }}</span></td>
                <td>{{ ($r['coverage'] ?? 0) >= .9 ? 'Hoch' : (($r['coverage'] ?? 0) >= .6 ? 'Mittel' : 'Eingeschränkt') }}</td>
            </tr>
        @empty
            <tr><td colspan="7">Keine Sorte gefunden.</td></tr>
        @endforelse
        </tbody>
    </table></div>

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
