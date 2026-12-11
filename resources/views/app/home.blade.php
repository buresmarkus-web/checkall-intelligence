@extends('layouts.app', ['title' => 'Ihre Radare'])
@section('content')
<h1 class="page">Ihre Radare</h1>
@if ($denied)<div class="panel" style="margin-bottom:18px"><strong>{{ $denied }}</strong></div>@endif
@if ($noneOpen)<div class="panel" style="margin-bottom:18px">Für Ihr Konto ist noch kein Radar freigeschaltet. Bitte wenden Sie sich an den Administrator.</div>
@else<p class="sub">Wählen Sie den Bereich, den Sie beobachten möchten.</p>@endif
@if ($steps)
<h2 class="sec">{{ __('Erste Schritte') }}</h2>
<div class="panel" style="margin-bottom:22px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px">
    @foreach ($steps as $i => $st)
        <a href="{{ $st['url'] }}" style="color:inherit;display:flex;gap:12px;align-items:flex-start;{{ $st['done'] ? 'opacity:.55' : '' }}">
            <span style="flex:none;width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:600;font-size:14px;{{ $st['done'] ? 'background:#34A853;color:#fff' : 'background:var(--bg);border:1.5px solid var(--line)' }}">{{ $st['done'] ? '✓' : $i + 1 }}</span>
            <span><strong>{{ __($st['title']) }}</strong><br><span class="note">{{ __($st['text']) }}</span></span>
        </a>
    @endforeach
    </div>
</div>
@endif
@if (! empty($quality))
<div class="panel" style="margin-bottom:18px;border-left:4px solid #B25E00"><strong>{{ $quality['count'] }} {{ $quality['count'] === 1 ? 'Eintrag braucht' : 'Einträge brauchen' }}</strong> Ihre Aufmerksamkeit – bei Lieferanten oder Strecken passt etwas nicht oder fehlt. Zahlen und Lage stimmen erst, wenn das korrigiert ist. <a href="{{ $quality['url'] }}" style="color:var(--accent)">Jetzt prüfen ›</a></div>
@endif
@if ($overview)
<h2 class="sec">{{ __('Gesamtlage') }}</h2>
<div class="panel" style="margin-bottom:22px">
@foreach ($overview as $s)
    <div style="padding:12px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><strong><a href="{{ route($s['home']) }}" style="color:inherit">{{ $s['label'] }}</a></strong>
            @foreach (['critical', 'elevated', 'watch', 'stable'] as $lv)
                @if (! empty($s['counts'][$lv]))<span class="note">{{ $s['counts'][$lv] }}× {{ \App\Modules\FreshRadar\Risk\Labels::LEVEL[$lv] }}</span>@endif
            @endforeach
            @if ($s['total'] === 0 && $s['radar'] === 'supplier')<span class="note">Noch keine Lieferanten eingetragen · <a href="{{ route('supplier.list') }}" style="color:var(--accent)">Eintragen oder aus Excel importieren ›</a></span>
            @elseif ($s['total'] === 0)<span class="note">{{ __('Datenlücke') }}: noch keine Berechnung</span>@endif
            @if ($s['asof'])<span class="note">· Stand {{ \Illuminate\Support\Carbon::parse($s['asof'])->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</span>@endif</div>
        @forelse ($s['top'] as $t)
            <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">@include('partials.level-chip', ['level' => $t['level']]) <strong>{{ $t['name'] }}</strong> <span class="note">{{ $t['text'] }}</span></div>
        @empty
            @if ($s['total'] > 0)
                <div class="note" style="margin-top:4px">
                    @if ($s['gaps'] >= $s['total']){{ __('Noch keine Bewertung möglich (Datenlücke) – das ist keine Entwarnung.') }}
                    @else{{ __('Aktuell nichts, das eine Handlung verlangt.') }}@if ($s['gaps'] > 0) · {{ $s['gaps'] }}× Datenlücke @endif
                    @endif
                </div>
            @endif
        @endforelse
        @if ($s['more'] > 0)<div class="note" style="margin-top:4px"><a href="{{ route($s['home']) }}" style="color:var(--accent)">+ {{ $s['more'] }} weitere ›</a></div>@endif
        @if (! empty($s['docs']))
            <div style="margin-top:8px"><span class="note" style="font-weight:600">Ihre Nachweise:</span>
            @foreach (array_slice($s['docs'], 0, 2) as $d)<div class="note">{{ $d }}</div>@endforeach
            @if (count($s['docs']) > 2)<div class="note"><a href="{{ route('supplier.list') }}" style="color:var(--accent)">+ {{ count($s['docs']) - 2 }} weitere ›</a></div>@endif</div>
        @endif
    </div>
@endforeach
</div>
@endif
@if ($economy)
<h2 class="sec">{{ __('Wirtschaftslage') }} <span class="note" style="font-weight:400;font-size:15px">· {{ $economyMarket }}</span></h2>
<div class="panel" style="margin-bottom:22px">
@foreach ($economy as $e)
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;padding:9px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
        <span><strong>{{ $e['name'] }}</strong>@if ($e['last'] !== null) <span class="note">· {{ number_format($e['last'], 1, ',', '.') }}@if ($e['kind'] === 'index') (Index)@endif, {{ $e['kind'] === 'index' ? ($e['pct3'] > 0 ? '+' : '').number_format($e['pct3'], 1, ',', '.').' % in 3 Monaten' : ($e['abs3'] > 0 ? '+' : '').number_format($e['abs3'], 1, ',', '.').' Punkte in 3 Monaten' }}</span>@else<span class="note"> · {{ __('Datenlücke') }}</span>@endif</span>
        <span>@include('partials.level-chip', ['level' => $e['level']])@if (! empty($e['chance']))<span class="note"> ↗</span>@endif</span>
    </div>
@endforeach
    <p class="note" style="margin:12px 0 0">{{ __('Amtliche Monatsdaten (Eurostat), etwa 1 Monat Verzug. Fallende Werte = Abschwung-Signal; keine Prognose. „Unklar“ heißt: zu wenig Daten, keine Entwarnung.') }}</p>
</div>
@endif
<div class="tiles">
@foreach ($radars as $r)
    @php($on = $r['status'] !== 'planned' && ! empty($r['home']))
    @if ($on)<a class="tile" href="{{ route($r['home']) }}">@else<div class="tile off">@endif
        <x-radar-icon :icon="$r['icon']" :from="$r['from']" :to="$r['to']" :size="64" />
        <div><h3>{{ $r['subtitle'] }}</h3><p>{{ $on ? 'Öffnen ›' : 'In Planung' }}</p></div>
    @if ($on)</a>@else</div>@endif
@endforeach
</div>
@endsection
