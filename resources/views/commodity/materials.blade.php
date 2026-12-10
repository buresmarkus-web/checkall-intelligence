@extends('layouts.app', ['title' => 'Rohstoffe – Materialien'])
@php($imp = \App\Modules\FreshRadar\Risk\Labels::URGENCY)
@section('content')
<h1 class="page">Industriematerialien <span class="beta">Beta</span></h1>
<p class="sub">Wie entwickeln sich die Preise von Metallen, Kunststoffen, Chemie, Baustoffen und Co. in {{ $profile['name'] }}? Das sind amtliche Erzeugerpreise der Industrie – also das, was Hersteller tatsächlich verlangen. Methodik {{ $version }} · <a href="{{ route('commodity.explain') }}" style="color:var(--accent)">So wird bewertet</a></p>
<p class="note">Monats-Indizes (2021 = 100) mit etwa einem Monat Verzug – keine Tagespreise und keine Euro-Preise je Tonne. Steigende Preise sind das Risiko; fallende Preise zeigen wir getrennt als mögliche Einkaufschance.</p>

<div class="panel">
<div class="en-scroll"><table class="en-table">
    <thead><tr><th>Materialgruppe</th><th class="num">Index</th><th class="num">Monat</th><th class="num">3 Monate</th><th class="num">Jahr</th><th>Verlauf</th><th>Lage</th><th>Handlung</th></tr></thead>
    <tbody>
    @php($pct = fn ($v) => $v === null ? '–' : ($v > 0 ? '+' : '').number_format($v, 1, ',', '.').' %')
    @foreach ($rows as $r)
        <tr>
            <td><strong>{{ $r['name'] }}</strong>@if ($r['last_month'])<br><span class="note">Stand {{ $r['last_month'] }}</span>@endif</td>
            @if ($r['last'] === null)
                <td colspan="4" class="note">{{ $r['headline'] }}</td><td></td>
            @else
                <td class="num">{{ number_format($r['last'], 1, ',', '.') }}</td><td class="num">{{ $pct($r['pct1']) }}</td><td class="num">{{ $pct($r['pct3']) }}</td><td class="num">{{ $pct($r['pct12']) }}</td>
                <td>@php($s = $r['series'])@php($lo = $s ? min($s) : 0)@php($hi = $s ? max($s) : 0)<span class="sparkbox">@include('partials.spark', ['series' => $hi > $lo ? array_map(fn ($v) => ($v - $lo) / ($hi - $lo) * 100, $s) : []])</span></td>
            @endif
            <td>@include('partials.level-chip', ['level' => $r['level']])</td>
            <td>{{ $imp[$r['urgency']] }}@if (! empty($r['chance']))<br><span class="note" style="color:#248A3D">{{ $r['chance'] }}</span>@endif</td>
        </tr>
        @if ($r['level'] !== 'unclear' && $r['level'] !== 'stable')<tr><td colspan="8" class="note" style="border-top:0;padding-top:0">{{ $r['headline'] }}</td></tr>@endif
    @endforeach
    </tbody>
</table></div>
<p class="note" style="margin:10px 0 0">Quelle: Eurostat, Erzeugerpreise in der Industrie (amtliche Statistik), Branchen nach NACE. „Unklar“ heißt: zu wenig Verlauf oder Datenlücke – das ist keine Entwarnung. Schon heute nicht frei verfügbar: Tagespreise (Stahl, Schrott, Granulat, Chips).</p>
</div>
@endsection
