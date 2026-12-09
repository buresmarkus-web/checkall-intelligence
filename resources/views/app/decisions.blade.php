@extends('layouts.app')
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $meta = [
        'now' => ['#C0261E', 'Jetzt klären: aktuelle Signale bei einer wichtigen Sorte.'],
        'high' => ['#C93400', 'Heute im Blick behalten und Alternativen vorbereiten.'],
        'data' => ['#6E6E73', 'Hier fehlen Daten – keine Entwarnung, bitte Lage prüfen.'],
        'watch' => ['#B38600', 'Auffälligkeiten ohne akuten Handlungsbedarf.'],
        'normal' => ['#248A3D', 'Keine auffälligen Signale.'],
    ];
@endphp
@section('content')
<h1 class="page">Entscheidungen</h1>
<p class="sub">Alle Sorten nach Handlungsbedarf – aus aktueller Lage und Wichtigkeit. Oben steht, was zuerst geprüft werden sollte.</p>

<form class="tools" method="get">
    <a class="chip" style="background:{{ $role ? '#F5F5F7' : '#0071E3' }};color:{{ $role ? '#1D1D1F' : '#fff' }}" href="{{ route('app.decisions') }}">Alle</a>
    @foreach ($roles as $k => $label)
        <a class="chip" style="background:{{ $role === $k ? '#0071E3' : '#F5F5F7' }};color:{{ $role === $k ? '#fff' : '#1D1D1F' }}" href="{{ route('app.decisions', ['rolle' => $k]) }}">{{ $label }}</a>
    @endforeach
    <span style="flex:1"></span>
    <a class="chip" style="background:#0071E3;color:#fff" href="{{ route('app.decisions.export', ['format' => 'pdf', 'rolle' => $role]) }}">PDF-Bericht</a>
    <a class="chip" style="background:var(--surface);color:#1D1D1F" href="{{ route('app.decisions.export', ['format' => 'csv', 'rolle' => $role]) }}">Excel (CSV)</a>
</form>
<p class="note">Die Rolle ergibt sich aus dem stärksten Treiber: Importabhängigkeit und Preise = Einkauf · Logistik, Wetter und Ereignisse = Disposition · Qualität = Qualitätsmanagement.
@if ($at) Stand {{ \Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@endif</p>

@forelse (array_filter($groups, fn ($g) => $g->isNotEmpty()) as $urg => $items)
    <section class="col">
        <h2 style="color:{{ $meta[$urg][0] }}">{{ __(Labels::URGENCY[$urg]) }} <span class="note" style="font-weight:400">· {{ $items->count() }}</span></h2>
        <p class="hint">{{ $meta[$urg][1] }}</p>
        <div class="grid">
        @foreach ($items as $x)
            @php($r = $x['r'])
            <a class="item" href="{{ route('app.product', $x['product']->key) }}">
                <h3><span class="dot" style="background:{{ $meta[$urg][0] }}"></span>{{ trim(($x['product']->icon ?? '').' '.$x['product']->name_de) }}</h3>
                <div>@include('partials.level-chip', ['level' => $r['level'] ?? 'unclear'])
                    <span class="meta"> Wichtigkeit {{ Labels::IMPACT[$r['impact']['level'] ?? ''] ?? '–' }} · Anfälligkeit {{ $r['vulnerability']['label'] ?? '–' }}</span></div>
                <p>{{ \App\Modules\FreshRadar\Risk\Labels::neutral($r['headline'] ?? '') }}</p>
                @foreach (array_slice($r['drivers'] ?? [], 0, 2) as $d)<p class="meta">• {{ $d['label'] }}: {{ \App\Modules\FreshRadar\Risk\Labels::neutral($d['text']) }}</p>@endforeach
                <p class="meta">
                    @if ($x['role']) Zuständig: {{ $roles[$x['role']] }} · @endif
                    @if (! empty($r['region'])) Herkunft jetzt: {{ Labels::flag($r['region']['country'] ?? null) }} {{ $r['region']['label'] }}@endif
                </p>
            </a>
        @endforeach
        </div>
    </section>
@empty
    <div class="panel">{{ $role ? 'Für diese Rolle gibt es derzeit keine Sorte mit Handlungsbedarf oder Auffälligkeit.' : 'Noch keine Berechnung vorhanden.' }}</div>
@endforelse
@endsection
