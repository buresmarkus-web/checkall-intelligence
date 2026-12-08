@extends('layouts.app', ['title' => 'Energie – Energieträger'])
@php
    $fmt = fn ($v, $d = 0) => number_format($v, $d, ',', '.');
    $price = fn ($c) => $c ? ($c['value'] >= 100 ? $fmt($c['value'], 0) : $fmt($c['value'], 1)) : null;
    $g = fn ($key) => $mix ? collect($mix['rows'])->firstWhere('key', $key) : null;
@endphp
@section('content')
<h1 class="page">Energieträger · {{ $profile['name'] }}</h1>
<p class="sub">Ein Blatt je Energieträger: was gerade gemessen wird und welche Rolle er spielt. Werte mit Datenlücke bleiben leer – es wird nichts geschätzt.</p>

<h2 class="sec" style="margin-top:8px">Bewertet (Methodik {{ $lage['version'] }})</h2>
<div class="en-cards">@foreach ($lage['carriers'] as $r)@include('energy.partials.lage-card', ['r' => $r])@endforeach</div>

<h2 class="sec">{{ __('Messwerte je Energieträger') }}</h2>
<div class="en-cards">
    <div class="en-card"><span class="tag">{{ __('Preis') }}</span><h3>{{ __('Strom') }}</h3>
        @if ($power)<div class="big">{{ $fmt($power['value'], 0) }} <small class="note">€/MWh</small></div>
            <div>@include('energy.partials.chg', ['pct' => $power['day'], 'label' => 'zu gestern']) · @include('energy.partials.chg', ['pct' => $power['week'], 'label' => 'zum 7-Tage-Schnitt'])</div>
            <p>Day-Ahead-Tagesschnitt in der Preiszone {{ $profile['name'] }}. Einkäufer sehen hier, ob heute teurer oder günstiger ist als üblich.</p>
        @else<div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div><p>{{ __('Für diesen Markt liegt gerade kein Strompreis vor.') }}</p>@endif
    </div>

    @foreach ([['hydro', 'Wasserkraft', 'Heimische, planbare Erzeugung (Lauf-, Speicher- und Pumpspeicherwerke). Fällt bei Trockenheit und Dürre.'], ['wind', 'Wind', 'Schwankt mit dem Wetter. Wenig Wind bei hohem Verbrauch treibt den Preis.'], ['solar', 'Photovoltaik', 'Stark am Tag, im Winter schwach. Mittags oft preisdämpfend.'], ['biomass', 'Biomasse', 'Gleichmäßige, steuerbare Erzeugung in kleinerem Umfang.']] as [$key, $name, $text])
        @php($row = $g($key))
        <div class="en-card"><span class="tag">{{ __('Erzeugung') }}</span><h3>{{ $name }}</h3>
            @if ($row)<div class="big">{{ $fmt($row['mw'] / 1000, 1) }} <small class="note">GW · {{ $fmt($row['share'], 0) }} % der Erzeugung</small></div>
            @elseif ($mix)<div class="big" style="color:var(--muted)">–</div><p>{{ __('Für diesen Markt meldet die Quelle gerade keine Erzeugung dieser Art.') }}</p>
            @else<div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div>@endif
            <p>{{ $text }}</p></div>
    @endforeach

    @php($gasRow = $g('gas'))
    <div class="en-card"><span class="tag">{{ __('Preis & Erzeugung') }}</span><h3>{{ __('Erdgas') }}</h3>
        @if ($gas)<div class="big">{{ $price($gas) }} <small class="note">$/MMBtu (EU, Monat)</small></div><div>@include('energy.partials.chg', ['pct' => $gas['prev'], 'label' => 'zum Vormonat']) · @include('energy.partials.chg', ['pct' => $gas['year'], 'label' => 'zum Vorjahr'])</div>
        @else<div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div>@endif
        <p>@if ($gasRow)Gaskraftwerke liefern gerade {{ $fmt($gasRow['share'], 0) }} % des Stroms ({{ $fmt($gasRow['mw'] / 1000, 1) }} GW). @endif Gasspeicher-Füllstand: <strong>{{ __('Datenlücke') }}</strong> (Anbindung folgt). Der Gaspreis setzt häufig den Strompreis.</p></div>

    <div class="en-card"><span class="tag">{{ __('Preis') }}</span><h3>{{ __('Öl & Treibstoffe') }}</h3>
        @if ($brent)<div class="big">{{ $price($brent) }} <small class="note">$/Fass Brent</small></div><div>@include('energy.partials.chg', ['pct' => $brent['prev'], 'label' => 'zum '.$brent['prev_label']]) · @include('energy.partials.chg', ['pct' => $brent['year'], 'label' => 'zum Vorjahr'])</div>
        @else<div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div>@endif
        <p>Diesel {{ $profile['short'] }}: @if ($diesel)<strong>{{ $fmt($diesel['value'], 0) }} €/1.000 l</strong> (@include('energy.partials.chg', ['pct' => $diesel['prev'], 'label' => 'zur Vorwoche'])).@else<strong>{{ __('Datenlücke') }}</strong>.@endif Wichtig für Transport und Heizen.</p></div>

    <div class="en-card"><span class="tag">{{ __('Kontext') }}</span><h3>{{ __('Kohle') }}</h3>
        @if ($coal)<div class="big">{{ $price($coal) }} <small class="note">$/t (Welt, Monat)</small></div><div>@include('energy.partials.chg', ['pct' => $coal['prev'], 'label' => 'zum Vormonat'])</div>@else<div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div>@endif
        @php($coalRow = $g('coal'))<p>@if ($coalRow)Kohlekraftwerke liefern gerade {{ $fmt($coalRow['share'], 0) }} % des Stroms. @else Keine Kohleverstromung gemeldet. @endif Dient als Kontext für Preise und Industrie.</p></div>

    <div class="en-card"><span class="tag">{{ __('Kontext') }}</span><h3>{{ __('Atom (Uran)') }}</h3>
        @if ($uranium)<div class="big">{{ $price($uranium) }} <small class="note">$/lb (Welt, Monat)</small></div><div>@include('energy.partials.chg', ['pct' => $uranium['prev'], 'label' => 'zum Vormonat'])</div>@else<div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div>@endif
        @php($nucRow = $g('nuclear'))<p>@if ($nucRow)Kernkraft liefert in {{ $profile['name'] }} gerade {{ $fmt($nucRow['share'], 0) }} % ({{ $fmt($nucRow['mw'] / 1000, 1) }} GW). @else Im Land wird kein Atomstrom erzeugt; relevant sind Importe aus Nachbarländern. @endif</p></div>

    <div class="en-card"><span class="tag">{{ __('Kostentreiber') }}</span><h3>CO₂</h3><div class="big" style="color:var(--muted)">{{ __('Datenlücke') }}</div>
        <p>Für den Zertifikatspreis gibt es keine freie, verlässliche Tagesquelle. Wir zeigen keinen geschätzten Wert.</p></div>
</div>
@endsection
