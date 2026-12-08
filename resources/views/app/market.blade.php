@extends('layouts.app', ['title' => 'Markt & Relevanz'])
@php
    $eur = fn ($v) => $v >= 1e6 ? number_format($v / 1e6, 1, ',', '.').' Mio. €' : number_format($v / 1e3, 0, ',', '.').' Tsd. €';
    $t = fn ($v) => $v >= 1000 ? number_format($v / 1000, 1, ',', '.').' Tsd. t' : number_format($v, 0, ',', '.').' t';
    $hcol = ['niedrig' => '#248A3D', 'mittel' => '#B38600', 'hoch' => '#C0261E'];
    $ym = fn ($p) => \Illuminate\Support\Carbon::createFromFormat('Y-m', $p)->locale('de')->translatedFormat('M Y');
    $withData = $rows->filter(fn ($r) => isset($r['imports']['eur']))->count();
@endphp
@section('content')
<h1 class="page">Markt &amp; Relevanz</h1>
<p class="sub">Wie groß ist eine Sorte für uns, woher kommt sie, und wie viel davon wächst im Inland? Nur Anzeige – diese Zahlen sind <strong>nicht im Score</strong>.</p>

<div class="seg" role="tablist" aria-label="Sortierung">
    <span class="note" style="margin-right:6px">Sortieren nach</span>
    @foreach (['import' => 'Importwert', 'share' => 'Inlandsanteil', 'hhi' => 'Konzentration', 'name' => 'Name'] as $k => $l)
        <a href="{{ route('app.market', ['sort' => $k]) }}" @class(['on' => $sort === $k])>{{ $l }}</a>
    @endforeach
</div>

<div class="list">
@foreach ($rows as $r)
    @php($p = $r['product'])
    <a class="row market" href="{{ route('app.product', $p->key) }}">
        <div class="who"><b>{{ trim(($p->icon ?? '').' '.$p->name_de) }}</b><small>{{ $p->family }}</small></div>

        <div class="cell"><small>Importwert (12 Monate)</small>
            @if (isset($r['imports']['eur']))<b>{{ $eur($r['imports']['eur']) }}</b>
                <small>{{ isset($r['imports']['tons']) ? $t($r['imports']['tons']) : 'Menge: '.$r['imports']['gap_qty'] }} · {{ $ym($r['imports']['from']) }}–{{ $ym($r['imports']['to']) }}</small>
            @else<span class="gap">Datenlücke</span><small>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['imports']['gap']) }}</small>@endif</div>

        <div class="cell"><small>AT-Ernte</small>
            @if (isset($r['harvest']['t']))<b>{{ $t($r['harvest']['t']) }}</b><small>Ernte {{ $r['harvest']['year'] }}</small>
            @else<span class="gap">Datenlücke</span><small>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['harvest']['gap']) }}</small>@endif</div>

        <div class="cell"><small>Inlandsanteil am Angebot</small>
            @if (isset($r['share']['value']))
                <b>{{ number_format($r['share']['value'] * 100, 0, ',', '.') }} %</b>
                <div class="bar"><i style="width:{{ round($r['share']['value'] * 100) }}%;background:#0071E3"></i></div>
            @else<span class="gap">Datenlücke</span><small>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['share']['gap'] ?? '') }}</small>@endif</div>

        <div class="cell"><small>Herkunftskonzentration</small>
            @if (isset($r['hhi']['label']))
                <b style="color:{{ $hcol[$r['hhi']['label']] }}">{{ ucfirst($r['hhi']['label']) }}</b>
                <small>{{ $r['hhi']['partners'] }} Länder · @foreach (array_slice($r['hhi']['top'], 0, 2, true) as $iso => $sh){{ \App\Modules\FreshRadar\Risk\Labels::flag($iso) }} {{ round($sh * 100) }} %{{ ! $loop->last ? ' · ' : '' }}@endforeach</small>
            @else<span class="gap">Datenlücke</span><small>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['hhi']['gap']) }}</small>@endif</div>
    </a>
@endforeach
</div>

<div class="panel" style="margin-top:28px"><strong>So lesen Sie diese Seite</strong>
    <ul style="line-height:1.7;margin:8px 0 0;padding-left:1.2rem">
        <li><strong>Importwert und -menge:</strong> Einfuhren {{ \App\Support\Market::profile()['name'] === 'Österreich' ? 'Österreichs' : (\App\Support\Market::current() === 'DE' ? 'Deutschlands' : 'der Schweiz') }} der letzten 12 vollständig gemeldeten Monate ({{ \App\Support\Market::current() === 'CH' ? 'Schweizer Zollverwaltung' : 'Eurostat Comext' }}). Der jüngste Monat ist oft erst teilweise gemeldet und zählt dann nicht mit.</li>
        <li><strong>Inlandsanteil am Angebot</strong> = Inlandsernte ({{ \App\Support\Market::current() }}) ÷ (Inlandsernte + Importmenge). Eine <em>Näherung</em>: Exporte und Lagerbestände sind nicht abgezogen, Ernte- und Importzeitraum können abweichen.</li>
        <li><strong>Konzentration:</strong> Je weniger Herkunftsländer den Import tragen, desto höher (HHI). Niedrig unter {{ config('freshradar_methodik.market.hhi_mid') }}, hoch ab {{ config('freshradar_methodik.market.hhi_high') }}.</li>
        <li>Verbraucherpanel- und Kassendaten (POS) liegen nicht vor – die Marktgröße ist eine Näherung, keine Umsatzmessung.</li>
        <li>Importe und Ernte stammen aus amtlichen Statistiken. Wo etwas fehlt, steht „Datenlücke“ mit Grund.</li>
    </ul></div>
@endsection
