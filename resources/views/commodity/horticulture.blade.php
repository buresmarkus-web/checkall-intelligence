@extends('layouts.app', ['title' => 'Rohstoffe – Gartenbau'])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $imp = Labels::URGENCY;
    $pct = fn ($v, $d = 1) => $v === null ? '–' : ($v > 0 ? '+' : '').number_format($v, $d, ',', '.').' %';
    $mio = fn ($v) => $v === null ? '–' : ($v > 0 && $v < 5e4 ? '< 0,1 Mio. €' : number_format($v / 1e6, 1, ',', '.').' Mio. €');
    $monat = fn ($m) => preg_match('/^(\d{4})-(\d{2})$/', (string) $m, $x) ? ['01'=>'Jänner','02'=>'Februar','03'=>'März','04'=>'April','05'=>'Mai','06'=>'Juni','07'=>'Juli','08'=>'August','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Dezember'][$x[2]].' '.$x[1] : (string) $m;
@endphp
@section('content')
<h1 class="page">Gartenbau <span class="beta">Beta</span></h1>
<p class="sub">Blumen, Pflanzen, Erde und Dünger in {{ $profile['name'] }}: Wie entwickelt sich die Einfuhr, woher kommt sie, und wie sind die Düngerkosten? Methodik {{ $version }} · <a href="{{ route('commodity.explain') }}" style="color:var(--accent)">So wird bewertet</a></p>
<div class="panel" style="color:var(--muted)"><strong style="color:var(--text)">Keine Marktpreise.</strong> Für Schnittblumen, Topf- und Beetpflanzen, Erde und Pflanzenschutzmittel gibt es keine offene Preisquelle – deshalb zeigen wir hier die <strong>Einfuhr</strong> (Außenhandel) und die <strong>Düngerkosten</strong>. Wetter, Energiekosten und Länderlage stehen in den anderen Bereichen (siehe unten).</div>

@if (! $b['reporter'])
    <div class="panel"><strong>Datenlücke</strong> – für {{ $profile['name'] }} führt die Quelle (Eurostat) keine EU-Handelsdaten, weil das Land kein EU-Meldeland ist. Bitte Österreich oder Deutschland wählen (oben rechts).</div>
@endif

<h2 class="sec">Dünger</h2>
@php($f = $b['fertiliser'])
<div class="panel">
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center"><strong>Erzeugerpreise Düngemittel</strong> @include('partials.level-chip', ['level' => $f['level']]) <span class="note">{{ $imp[$f['urgency']] ?? '' }}</span></div>
    @if ($f['last'] === null)
        <p style="margin:8px 0 0">{{ $f['headline'] }} <span class="note">Die Weltmarktpreise für Harnstoff, DAP, Kali und Rohphosphat stehen im Rohstoff-Radar: <a href="{{ route('commodity.list', ['gruppe' => 'duenger']) }}" style="color:var(--accent)">Düngemittel ›</a></span></p>
    @else
        <p style="margin:8px 0 0">Index {{ number_format($f['last'], 1, ',', '.') }} (2021 = 100), Stand {{ $monat($f['last_month']) }} · Monat {{ $pct($f['pct1']) }} · 3 Monate {{ $pct($f['pct3']) }} · Jahr {{ $pct($f['pct12']) }}</p>
        @if ($f['level'] !== 'stable' && $f['level'] !== 'unclear')<p class="note" style="margin:6px 0 0">{{ $f['headline'] }}</p>@endif
        @if (! empty($f['chance']))<p class="note" style="margin:6px 0 0;color:#248A3D">{{ $f['chance'] }}</p>@endif
        <p class="note" style="margin:8px 0 0">Weltmarktpreise je Düngersorte: <a href="{{ route('commodity.list', ['gruppe' => 'duenger']) }}" style="color:var(--accent)">Düngemittel ›</a></p>
    @endif
</div>

<h2 class="sec">Einfuhr von Blumen und Pflanzen</h2>
@foreach ($b['products'] as $hs => $p)
    @php($t = $p['total'])
    <div class="panel" style="margin-bottom:14px">
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center"><strong>{{ $p['name'] }}</strong> @include('partials.level-chip', ['level' => $t['level']]) <span class="note">{{ $imp[$t['urgency']] ?? '' }}</span></div>
        @if ($t['sum3'] === null)
            <p style="margin:8px 0 0">{{ $t['headline'] }}</p>
        @else
            <p style="margin:8px 0 0">Einfuhr der letzten 3 Monate: <strong>{{ $mio($t['sum3']) }}</strong> ({{ $pct($t['pct3']) }} zum Vorjahreszeitraum) · 12 Monate {{ $pct($t['pct12']) }} · Stand {{ $monat($t['last_month']) }}</p>
            @if ($t['level'] !== 'stable')<p class="note" style="margin:6px 0 0">{{ $t['headline'] }}. Weniger Einfuhr kann auf Lieferprobleme oder schwächere Nachfrage hindeuten – die Ursache sagt die Statistik nicht.</p>@endif
            @foreach ($p['flags'] as $fl)<p style="margin:6px 0 0;color:#B25E00"><strong>Auffällig:</strong> {{ $fl }}</p>@endforeach
            @if ($p['partners'])
                <div class="en-scroll" style="margin-top:10px"><table class="en-table">
                    <thead><tr><th>Herkunft</th><th class="num">3 Monate</th><th class="num">zum Vorjahr</th><th class="num">Anteil (12 Mon.)</th><th class="hide-sm">Lage im Land</th></tr></thead><tbody>
                    @foreach ($p['partners'] as $q)
                        <tr><td><strong>{{ $q['name'] }}</strong></td><td class="num">{{ $mio($q['sum3']) }}</td><td class="num" @if ($q['flag']) style="color:#B25E00;font-weight:600" @endif>{{ $pct($q['pct3'], 0) }}</td><td class="num">{{ $q['share'] === null ? '–' : ($q['share'] > 0 && $q['share'] < 0.01 ? '< 1 %' : number_format($q['share'] * 100, 0, ',', '.').' %') }}</td><td class="hide-sm">@include('partials.level-chip', ['level' => $q['country_level']])</td></tr>
                    @endforeach
                    </tbody></table></div>
                <p class="note" style="margin:8px 0 0">Nur Herkunftsländer mit Meldungen; „–“ = in den letzten 3 Monaten keine Einfuhr gemeldet. Wichtig: Bei Lieferungen aus EU-Ländern zählt das Versandland, nicht das Ursprungsland – Blumen aus Kenia oder Ecuador können daher unter „Niederlande“ erscheinen. „Lage im Land“ kommt aus dem Lieferanten-Radar (Naturereignisse, Reisehinweise, Stabilität, Sanktionen).</p>
            @endif
        @endif
    </div>
@endforeach

<h2 class="sec">Weiter im Blick behalten</h2>
<div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.8">
    <li><strong>Wetter</strong> (Frost, Hitze, Trockenheit): <a href="{{ route('app.weather') }}" style="color:var(--accent)">Wetter Europa ›</a></li>
    <li><strong>Energiekosten</strong> für beheizte Gewächshäuser (Gas, Strom): <a href="{{ route('energy.today') }}" style="color:var(--accent)">Energie ›</a></li>
    <li><strong>Lieferanten</strong> in Kenia, Ecuador, Äthiopien, den Niederlanden …: <a href="{{ route('supplier.list') }}" style="color:var(--accent)">Meine Lieferanten ›</a> (Warengruppe „Blumen und Pflanzen“)</li>
</ul></div>
<p class="note">Quelle: Eurostat – EU-Außenhandel (Comext, Warencodes 0601–0603, Wert in Euro, etwa 3 Monate Verzug) und Erzeugerpreise Düngemittel (Industrie), CC BY 4.0. Wert in Euro enthält auch Preiseffekte. „Unklar“ heißt: zu wenig Verlauf oder Datenlücke – das ist keine Entwarnung. Bewusst Datenlücke: Marktpreise Schnittblumen, Topf-/Beetpflanzen, Erde, Pflanzenschutz.</p>
@endsection
