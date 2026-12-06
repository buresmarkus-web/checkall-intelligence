@extends('layouts.app', ['title' => 'Ausfall-Szenario'])
@php use App\Modules\FreshRadar\Risk\Labels; @endphp
@section('content')
<a class="back" href="{{ route('app.regions') }}">‹ Regionen</a>
<h1 class="page" style="margin-top:12px">Ausfall-Szenario</h1>
<p class="sub">Was, wenn ein Herkunftsland ausfällt – etwa durch Wetter, Streik oder Grenzsperre? Welche Sorten sind betroffen, und gibt es einen Ausweich?</p>

<form class="tools" method="get">
    <select name="land" onchange="this.form.submit()" aria-label="Land wählen" style="padding:10px 18px;border-radius:999px;border:0;background:#EDEDF0;font:inherit">
        <option value="">Land wählen …</option>
        @foreach ($countries as $c)<option value="{{ $c['iso'] }}" @selected($iso === $c['iso'])>{{ Labels::flag($c['iso']) }} {{ $c['name'] }} ({{ $c['direct'] }} Sorten aktuell)</option>@endforeach
    </select>
    <noscript><button class="btn" type="submit">Anzeigen</button></noscript>
</form>

@if (! $result)
    <div class="panel">Wähle ein Land. Es stehen die Länder zur Auswahl, aus denen gerade Ware kommt.</div>
@else
    @php($sum = $result['summary'])
    <div class="cards">
        <div class="card"><b>{{ $sum['direct'] }}</b><span>Sorten direkt betroffen</span></div>
        <div class="card"><b>{{ $sum['partial'] }}</b><span>Sorten teilweise (ab {{ round(\App\Modules\FreshRadar\Services\ScenarioService::PARTNER_SHARE * 100) }} % Importanteil)</span></div>
        <div class="card"><b style="color:{{ $sum['no_alt'] > 0 ? '#C0261E' : '#248A3D' }}">{{ $sum['no_alt'] }}</b><span>ohne Ausweichregion</span></div>
        <div class="card"><b>{{ $sum['high'] }}</b><span>davon hohe Wichtigkeit</span></div>
    </div>
    <div class="list">
    @forelse ($result['rows'] as $x)
        @php($p = $x['product'])
        <a class="row" href="{{ route('app.product', ['key' => $p->key, 'rolle' => 'einkauf']) }}" style="grid-template-columns:minmax(170px,1.1fr) minmax(150px,.9fr) minmax(120px,.7fr) minmax(260px,2fr)">
            <div class="who"><b>{{ trim(($p->icon ?? '').' '.$p->name_de) }}</b><small>{{ $p->family }}</small></div>
            <div class="cell"><small>Betroffenheit</small><b>{{ $x['kind'] === 'direct' ? 'Direkt (aktuelle Herkunft)' : 'Teilweise · '.round($x['share'] * 100).' % Import' }}</b></div>
            <div class="cell"><small>Wichtigkeit</small><b>{{ Labels::IMPACT[$x['impact'] ?? ''] ?? '–' }}</b></div>
            <div class="cell"><small>Ausweichregionen (andere Länder)</small>
                @if ($x['no_alt'])<b style="color:#C0261E">Keine hinterlegt</b>
                @else<b>{{ $x['alternatives']->take(4)->map(fn ($a) => Labels::flag($a->country_iso2).' '.$a->label)->implode(' · ') }}</b>@endif</div>
        </a>
    @empty
        <div class="row"><div class="who"><b>Keine Sorte hängt aktuell wesentlich an diesem Land.</b></div></div>
    @endforelse
    </div>
    <p class="note" style="margin-top:14px">Direkt = das Land ist aktuell die Herkunftsregion. Teilweise = das Land trägt mindestens {{ round(\App\Modules\FreshRadar\Services\ScenarioService::PARTNER_SHARE * 100) }} % der Importe (Eurostat Comext, letzte vollständige Monate). Ausweichregionen sind redaktionell hinterlegt (Stammdaten) – <strong>keine Zusage zu Verfügbarkeit, Preis oder Qualität</strong>. Stand der Berechnung siehe „Heute“.</p>
@endif
@endsection
