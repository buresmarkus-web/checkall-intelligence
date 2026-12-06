@extends('layouts.app', ['title' => 'Wetter'])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $colors = Labels::LEVEL_COLOR;
@endphp
@section('content')
<h1 class="page">Wetter</h1>
<p class="sub">Wetterlage in den Ländern, aus denen unsere Ware gerade kommt. Amtliche Warnungen, wo es sie gibt – sonst eine Vorhersage, klar als <strong>nicht amtlich</strong> gekennzeichnet.</p>

@forelse ($countries as $c)
    @php($col = $colors[$c['level'] ?? 'unclear'] ?? '#6E6E73')
    <section class="panel">
        <div class="head">
            <h2>{{ Labels::flag($c['iso']) }} {{ $c['name'] }}</h2>
            @if ($c['kind'] === 'gap')<span class="chip" style="background:#6E6E7318;color:#6E6E73">Datenlücke</span>
            @else<span class="chip" style="background:{{ $col }}18;color:{{ $col }}">{{ $c['label'] }}</span>@endif
        </div>

        @if ($c['kind'] === 'official')
            <p>@if ($c['active'] > 0){{ $c['active'] }} aktive Warnung(en){{ ! empty($c['types']) ? ': '.implode(', ', array_slice($c['types'], 0, 5)) : '' }}.@else Zurzeit keine gültigen Wetterwarnungen.@endif
                @if ($c['next48'] > 0) Weitere {{ $c['next48'] }} in den nächsten 48 Stunden.@endif</p>
            @if (! empty($c['areas']) && $c['active'] > 0)<p class="note">Gebiete: {{ implode(', ', $c['areas']) }}</p>@endif
        @elseif ($c['kind'] === 'forecast')
            <div class="fc">
            @foreach ($c['regions'] as $r)
                @if (isset($r['gap']))
                    <div class="fcrow"><b>{{ $r['label'] }}</b><span class="gap">Datenlücke · {{ $r['gap'] }}</span></div>
                @else
                    <div class="fcrow"><b>{{ $r['label'] }}</b>
                        <span>{{ number_format($r['tmin'], 0, ',', '.') }} bis {{ number_format($r['tmax'], 0, ',', '.') }} °C · Wind bis {{ $r['wind_kmh'] }} km/h
                            @if ($r['frost'] > 0) · <b style="color:#0071E3">Frost an {{ $r['frost'] }} Tag(en)</b>@endif
                            @if ($r['heat'] > 0) · <b style="color:#C93400">Hitze ≥ 35 °C an {{ $r['heat'] }} Tag(en)</b>@endif</span></div>
                @endif
            @endforeach
            </div>
            <p class="note">Vorhersage für 7 Tage, nicht amtlich. Für dieses Land liefert MeteoAlarm keine Warnungen.</p>
        @else
            <p class="gap">{{ $c['text'] }}</p>
        @endif

        @if (! empty($c['regional']))
            <div class="fc" style="margin-top:8px">
            @foreach ($c['regional'] as $g)
                <div class="fcrow"><b>{{ $g['municipality'] }}</b><span>{{ $g['count'] > 0 ? $g['count'].' regionale Warnung(en)'.($g['texts'] ? ': '.implode(' · ', $g['texts']) : '') : 'keine regionalen Warnungen' }}</span></div>
            @endforeach
            </div>
            <p class="note">Regional: GeoSphere Austria (ergänzend, nicht im Score).</p>
        @endif

        <p class="note" style="margin-top:10px">Quelle: {{ $c['source'] ?? '' }}@if (! empty($c['asof'])) · Stand {{ $c['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@endif</p>
        <div class="prodchips" style="margin-top:8px">
            @foreach ($c['products'] as $p)<a href="{{ route('app.product', $p->key) }}">{{ $p->name_de }}</a>@endforeach
        </div>
    </section>
@empty
    <div class="panel">Noch keine Berechnung vorhanden.</div>
@endforelse

<div class="panel"><strong>Noch nicht enthalten</strong>
    <p class="note" style="margin:6px 0 0">Beobachtetes Wetter der letzten Wochen und Wetterkarten sind nicht angebunden (kostenlose Quelle dafür ist noch offen). Hier steht nur, was belegt ist.</p></div>
@endsection
