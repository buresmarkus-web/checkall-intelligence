@extends('layouts.app', ['title' => 'Meine Alarme'])
@php
    use App\Models\LevelAlert;
    use App\Support\Radars;
@endphp
@section('content')
<h1 class="page">{{ __('Meine Alarme') }}</h1>
<p class="sub">Sie bekommen eine E-Mail, sobald die Lage eines Eintrags die gewählte Stufe erreicht – ohne dass Sie nachsehen müssen.</p>
@if (session('ok'))<div class="panel" style="color:#1C6B30">{{ session('ok') }}</div>@endif

<div class="panel">
    <p style="margin:0">{{ __('Sie wählen einen Eintrag und eine Stufe. Der Alarm kommt einmal, wenn die Lage diese Stufe erreicht – erst wieder, nachdem sie zwischendurch darunter lag.') }}</p>
    <p class="note" style="margin:8px 0 0">{{ __('„Unklar“ löst nichts aus (weder Alarm noch Entwarnung). Rohstoffpreise sind Monatswerte; dort ändert sich die Lage meist nur einmal im Monat.') }}</p>
</div>

@if (\App\Models\PlatformSetting::briefingEnabled())
<h2 class="sec" id="briefing">{{ __('Wochenbriefing') }}</h2>
<form method="post" action="{{ route('app.alerts.briefing') }}" class="panel">@csrf
    <p style="margin:0 0 10px">Eine kurze Zusammenfassung pro Woche per E-Mail. Wählen Sie, für welche Bereiche Sie sie erhalten möchten:</p>
    <div style="display:flex;gap:18px;flex-wrap:wrap">
        @foreach ($radars as $r)
            <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="radars[]" value="{{ $r }}" @checked(in_array($r, (array) auth()->user()->briefing_radars, true)) style="width:auto" onchange="this.form.submit()"> {{ \App\Support\Radars::label($r) }}</label>
        @endforeach
    </div>
    @if (count(auth()->user()->marketKeys()) > 1)
        <input type="hidden" name="markets_sent" value="1">
        <p style="margin:16px 0 8px">Für welche Märkte? Sie bekommen je Markt eine eigene E-Mail (ohne Auswahl nur für {{ config('markets.markets.'.auth()->user()->marketKeys()[0].'.name') }}):</p>
        <div style="display:flex;gap:18px;flex-wrap:wrap">
            @foreach (auth()->user()->marketKeys() as $mk)
                <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="markets[]" value="{{ $mk }}" @checked(in_array($mk, auth()->user()->briefingMarkets(), true)) style="width:auto" onchange="this.form.submit()"> {{ config('markets.markets.'.$mk.'.name', $mk) }}</label>
            @endforeach
        </div>
    @endif
    <p class="note" style="margin:10px 0 0">Ohne Haken in allen Bereichen bekommen Sie kein Wochenbriefing. Jederzeit änderbar.</p>
    <noscript><button class="linkbtn" type="submit">Speichern</button></noscript>
</form>
@endif

<h2 class="sec">{{ __('Neuer Alarm') }}</h2>
@if ($radars === [])
    <div class="panel">{{ __('Für Ihr Konto ist noch kein Radar freigeschaltet.') }}</div>
@else
<form method="post" action="{{ route('app.alerts.store') }}" class="panel formgrid">
    @csrf
    <label>Bereich und Eintrag
        <select name="target" id="target" required onchange="var v=this.value.split('|');this.form.radar.value=v[0];this.form.subject.value=v[1]">
            <option value="">{{ __('– bitte wählen –') }}</option>
            @foreach ($subjects as $radar => $names)
                <optgroup label="{{ Radars::label($radar) }}">@foreach ($names as $k => $n)<option value="{{ $radar }}|{{ $k }}">{{ $n }}</option>@endforeach</optgroup>
            @endforeach
        </select></label>
    <input type="hidden" name="radar" value=""><input type="hidden" name="subject" value="">
    <label>{{ __('Alarm ab Stufe') }}<select name="min_level">@foreach (LevelAlert::LEVELS as $k => $l)<option value="{{ $k }}" @selected($k === 'elevated')>{{ $l }}</option>@endforeach</select></label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">{{ __('Alarm anlegen') }}</button></div>
</form>
<noscript><p class="note">{{ __('Bitte aktivieren Sie JavaScript, um den Eintrag zu wählen.') }}</p></noscript>
@endif

<h2 class="sec">{{ __('Meine Alarme') }}</h2>
<div class="list">
@forelse ($alerts as $a)
    @php($name = $subjects[$a->radar][$a->subject] ?? $a->subject)
    <div class="row" style="grid-template-columns:minmax(200px,2fr) minmax(140px,1fr) minmax(140px,1fr) auto">
        <div class="who"><b>{{ $name }}</b><small>{{ Radars::label($a->radar) }}</small></div>
        <div class="cell"><small>{{ __('Alarm ab') }}</small><b>{{ LevelAlert::LEVELS[$a->min_level] }}</b></div>
        <div class="cell"><small>{{ __('Zuletzt gesendet') }}</small><b>{{ $a->last_sent_at?->timezone('Europe/Vienna')->format('d.m.Y H:i') ?? 'noch nie' }}</b>@if (! $a->armed)<small>{{ __('wieder scharf, sobald die Lage darunter liegt') }}</small>@endif</div>
        <form method="post" action="{{ route('app.alerts.delete', $a) }}" onsubmit="return confirm('Alarm löschen?')">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="color:#C0261E">{{ __('Löschen') }}</button></form>
    </div>
@empty
    <p class="note" style="margin:0">{{ __('Noch keine Lage-Alarme.') }}</p>
@endforelse
</div>
@if ($priceAlerts > 0 || in_array('commodity', $radars, true))
    <p class="note" style="margin-top:14px">Preisalarme für Rohstoffe ({{ $priceAlerts }} aktiv) stellen Sie bei <a href="{{ route('commodity.today') }}" style="color:var(--accent)">{{ __('Meine Rohstoffe') }}</a> ein.</p>
@endif
@endsection
