@extends('layouts.app', ['title' => $product->name_de])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $level = $r['level'] ?? 'unclear';
    $col = Labels::LEVEL_COLOR[$level] ?? '#6E6E73';
    $shareColor = fn ($s) => $s === null ? '#C7C7CC' : ($s >= .75 ? '#C0261E' : ($s >= .5 ? '#C93400' : ($s >= .25 ? '#B38600' : '#248A3D')));
    $groups = ['acute' => 'Aktuelle Signale', 'structural' => 'Anfälligkeit – dauerhafte Eigenschaften'];
@endphp
@section('content')
<a class="back" href="{{ route('app.overview') }}">‹ Obst &amp; Gemüse</a>
<h1 class="page" style="margin-top:12px">{{ trim(($product->icon ?? '').' '.$product->name_de) }}</h1>
<p class="sub" style="margin-bottom:20px">{{ $product->family }}</p>

@if (! $r)
    <div class="panel">Für diese Sorte liegt noch keine Berechnung vor.</div>
@else
    <div class="hero2" style="background:{{ $col }}14">
        <div class="big" style="color:{{ $col }}">{{ Labels::LEVEL[$level] }}@if ($level !== 'unclear' && ($r['score'] ?? null) !== null)<span style="font-size:20px;font-weight:500;color:var(--muted)"> · Lage-Wert {{ round($r['score']) }} von 100</span>@endif</div>
        <p class="headline">{{ $r['headline'] ?? '' }}</p>
        <div class="trendrow">@include('partials.trend', ['trend' => $trend]) <span class="note">{{ $trend['label'] }}</span><span class="sparkbox">@include('partials.spark', ['series' => $series])</span><span class="note">Lage-Wert, letzte 7 Tage</span></div>
        @if (! empty($r['region_note']))<p class="note" style="margin:10px 0 0">ℹ️ {{ $r['region_note'] }}</p>@endif
    </div>
    <div class="stats">
        <div class="stat"><small>Handlung</small><b>{{ Labels::URGENCY[$r['urgency'] ?? ''] ?? '–' }}</b></div>
        <div class="stat"><small>Wichtigkeit</small><b>{{ Labels::IMPACT[$r['impact']['level'] ?? ''] ?? '–' }}</b> <small style="display:inline">{{ $r['impact']['score'] ?? '' }}/100</small></div>
        <div class="stat"><small>Anfälligkeit</small><b>{{ ucfirst($r['vulnerability']['label'] ?? '–') }}</b></div>
        <div class="stat"><small>Herkunft jetzt</small><b>@if (! empty($r['region'])){{ Labels::flag($r['region']['country'] ?? null) }} {{ $r['region']['label'] }}@else – @endif</b></div>
    </div>

    @if (! empty($r['positives']))
        <div class="good"><strong style="color:#1C6B30">Gute Nachrichten</strong>
            <ul>@foreach ($r['positives'] as $p)<li>{{ $p }}</li>@endforeach</ul></div>
    @endif

    @foreach ($groups as $g => $title)
        <h2 class="sec">{{ $title }}</h2>
        <div class="dimgrid">
        @foreach (collect($r['dimensions'] ?? [])->where('group', $g) as $d)
            @php($share = $d['share'] ?? null)
            <div class="dim">
                <div class="top"><b>{{ $d['label'] }}</b>
                    <span style="color:{{ $shareColor($share) }};font-weight:600">{{ $d['score'] === null ? 'Datenlücke' : number_format($d['score'], 1, ',', '.').' von '.$d['max'] }}</span></div>
                <div class="bar"><i style="width:{{ round(($share ?? 0) * 100) }}%;background:{{ $shareColor($share) }}"></i></div>
                @if ($d['text'] !== '')<p>{{ $d['text'] }}@if ($d['status'] === 'partial') <span class="note">(teilweise belegt)</span>@endif</p>@endif
                @foreach ($d['missing'] ?? [] as $m)@if ($d['status'] !== 'gap')<p class="note" style="margin:2px 0">Fehlt noch: {{ $m }}</p>@endif @endforeach
                <div class="src">Quelle: {{ $d['source'] }}{{ ! empty($d['asof']) ? ' · Stand '.$d['asof'] : '' }}</div>
            </div>
        @endforeach
        </div>
    @endforeach

    @if (! empty($reference))
        <h2 class="sec">Weitere Informationen <span class="note" style="font-weight:400">(Referenz, nicht im Score)</span></h2>
        <div class="refs">
        @foreach ($reference as $ref)
            <div class="dim"><b style="font-size:16px">{{ $ref['title'] }}</b>
                <p>{{ $ref['text'] }}</p>
                <div class="src">Quelle: {{ $ref['source'] }}{{ ! empty($ref['asof']) ? ' · abgerufen '.$ref['asof'] : '' }}@if (! empty($ref['url'])) · <a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Internetseite</a>@endif</div>
                @if (! empty($ref['note']))<div class="src">{{ $ref['note'] }}</div>@endif
            </div>
        @endforeach
        </div>
    @endif

    <p class="note" style="margin-top:28px">Methodik {{ $r['methodology'] ?? '–' }} · berechnet {{ $at ? \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna')->format('d.m.Y H:i') : '–' }} · Datenlage {{ $r['coverage_label'] ?? '–' }} ({{ round(($r['coverage'] ?? 0) * 100) }} %). {{ $r['impact']['note'] ?? '' }}</p>
@endif
@endsection
