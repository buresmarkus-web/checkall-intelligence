@extends('layouts.app', ['title' => $item['name'].' – Rohstoffe'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $ymLabel = fn ($p) => \Illuminate\Support\Carbon::createFromFormat('Y-m', $p)->locale('de')->translatedFormat('F Y');
    $series = $item['gap'] ? [] : array_slice($item['series'], -$years * 12, null, true);
@endphp
@section('content')
<p class="note" style="margin:8px 0 14px"><a href="{{ route('commodity.list', ['gruppe' => $item['group']]) }}" style="color:var(--accent)">‹ {{ $groups[$item['group']] }}</a></p>
<h1 class="page">{{ $item['name'] }}</h1>
@include('commodity.partials.toolbar')
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif
@if ($errors->any())<div class="panel" style="color:var(--red)">{{ $errors->first() }}</div>@endif

<div class="panel" style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between">
    <div><strong>{{ __('Meine Rohstoffe') }}</strong><br><span class="note">{{ $watch ? 'Auf Ihrer Liste'.($watch->cost_share !== null ? ' · Anteil an Ihren Materialkosten: '.number_format($watch->cost_share, 2, ',', '.').' %' : ' · ohne Kostenanteil') : 'Nicht auf Ihrer Liste.' }}</span></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        @if ($watch)
        <form method="post" action="{{ route('commodity.share', $item['key']) }}" style="display:flex;gap:6px;align-items:center">@csrf
            <input type="text" name="cost_share" inputmode="decimal" value="{{ $watch->cost_share !== null ? number_format($watch->cost_share, 2, ',', '') : '' }}" placeholder="Anteil in %" aria-label="Anteil an den Materialkosten in Prozent" style="width:120px;border:1px solid var(--line);border-radius:999px;padding:7px 14px;font:inherit">
            <button class="linkbtn" type="submit">{{ __('Speichern') }}</button></form>
        @endif
        <form method="post" action="{{ route('commodity.watch', $item['key']) }}">@csrf<button type="submit" class="linkbtn" style="font-weight:600">{{ $watch ? 'Entfernen' : 'Zu Meine Rohstoffe' }}</button></form>
    </div>
</div>

<div class="panel" style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between">
    <div><strong>{{ __('Preisalarm per E-Mail') }}</strong><br><span class="note">Die Preise sind Monatswerte: Sie bekommen höchstens eine Mail je neuem Monatswert, wenn die Preisänderung zum Vormonat Ihre Schwelle erreicht.</span></div>
    @include('commodity.partials.alert-form', ['key' => $item['key'], 'w' => $watch])
</div>

@if ($item['gap'])
    <div class="panel"><strong>{{ __('Datenlücke') }}</strong> – {{ $item['reason'] }}. Wir zeigen keinen geschätzten Wert.</div>
@else
<div class="panel">
    <div style="display:flex;gap:34px;flex-wrap:wrap;margin-bottom:10px">
        <div><span class="note">Monatsdurchschnitt {{ $ymLabel($item['period']) }}</span><br><span style="font-size:36px;letter-spacing:-.03em">@include('commodity.partials.price', ['i' => $item])</span></div>
        <div><span class="note">{{ __('zum Vormonat') }}</span><br><span style="font-size:24px">@include('commodity.partials.chg', ['pct' => $item['m1']])</span></div>
        <div><span class="note">{{ __('zu 3 Monaten') }}</span><br><span style="font-size:24px">@include('commodity.partials.chg', ['pct' => $item['m3']])</span></div>
        <div><span class="note">{{ __('zum Vorjahr') }}</span><br><span style="font-size:24px">@include('commodity.partials.chg', ['pct' => $item['y1']])</span></div>
    </div>
    <div class="seg" style="margin:6px 0 10px">@foreach ([1, 3, 5, 10] as $j)<a href="{{ request()->fullUrlWithQuery(['j' => $j]) }}" @class(['on' => $years === $j])>{{ $j }} {{ $j === 1 ? 'Jahr' : 'Jahre' }}</a>@endforeach</div>
    @include('commodity.partials.line-chart', ['series' => $series, 'currency' => $item['currency'], 'per' => $item['per']])
    <p class="note" style="margin:8px 0 0">Monatsdurchschnitte{{ $item['currency'] !== $item['asked'] ? ' – der Wechselkurs für den letzten Monat liegt nicht vor, deshalb in US-Dollar' : '' }}. @if ($isAdmin) · Quelle: Weltbank Pink Sheet; abgerufen {{ $fetched?->timezone('Europe/Vienna')->format('d.m.Y H:i') }}@endif</p>
</div>
@endif

<h2 class="sec">Lage (Methodik {{ $lage['methodology'] }})</h2>
<div class="en-cards">@include('energy.partials.lage-card', ['r' => $lage + ['name' => $item['name']], 'noVuln' => true])</div>

@php($v = $lage['vulnerability'])
<h2 class="sec">Woher kommt {{ $item['name'] }}?</h2>
<div class="panel">
    @if ($v['level'] === null && ! isset($origin['top']))
        <p style="margin:0"><strong>{{ __('Datenlücke') }}</strong> – {{ preg_replace('/^Datenlücke: /', '', $v['text']) }}.</p>
    @else
        @if ($v['level'] === null)
        <p style="margin-top:0"><strong>{{ __('Nicht aussagekräftig') }}</strong> <span class="note">– {{ preg_replace('/^Datenlücke: /', '', $v['text']) }}.</span></p>
        @else
        <p style="margin-top:0">@include('partials.level-chip', ['level' => ['high' => 'critical', 'mid' => 'watch', 'low' => 'stable'][$v['level']]]) <strong>Abhängigkeit {{ $v['label'] }}</strong> <span class="note">– {{ preg_replace('/^Abhängigkeit \w+: /u', '', $v['text']) }}</span></p>
        @endif
        @foreach ($origin['top'] as $iso => $share)
            <div style="display:flex;align-items:center;gap:12px;margin:6px 0"><span style="width:150px">{{ \App\Modules\CommodityRadar\Services\CommodityBoard::countryName($iso) }}</span>
                <div class="bar" style="flex:1;margin:0"><i style="width:{{ round($share * 100) }}%;background:var(--accent)"></i></div><span style="width:48px;text-align:right">{{ $share * 100 < 0.5 ? '< 1' : number_format($share * 100, 0, ',', '.') }} %</span></div>
        @endforeach
        <p class="note" style="margin:10px 0 0">Importe nach {{ $profile['name'] }}, letzte {{ $origin['months'] }} Monate (bis {{ $origin['to'] }}), nach <strong>{{ __('Lieferland laut Zoll') }}</strong>: Bei Käufen innerhalb der EU ist das das Versandland, nicht immer das Land, in dem der Rohstoff gewonnen wurde. Die Abhängigkeit ist dauerhaft und fließt nicht in die Lage ein.</p>
    @endif
</div>
@if ($lage['opportunity'])<div class="panel" style="margin-top:12px"><strong>{{ __('Einkaufschance:') }}</strong> {{ $lage['opportunity'] }}. <span class="note">{{ __('Fallende Preise senken die Lage nicht.') }}</span></div>@endif
@endsection
