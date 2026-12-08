@php
    $w = fn (int $n) => $b['connected'] > 0 ? round($n / $b['connected'] * 100, 2) : 0;
    $segs = [
        ['Berechnung · aktuell', $b['score_ok'], 'var(--accent)'],
        ['Berechnung · nicht aktuell', $b['score'] - $b['score_ok'], '#FF9F0A'],
        ['Referenz · aktuell', $b['reference_ok'], '#8FC2F5'],
        ['Referenz · nicht aktuell', $b['reference'] - $b['reference_ok'], '#D2D2D7'],
    ];
@endphp
<section class="basis" aria-labelledby="basis-h">
    <h2 class="sec" id="basis-h" style="margin-top:0">Datengrundlage</h2>
    <div class="basis-nums">
        <div><b>{{ $b['connected'] }}</b><span>Quellen angebunden</span></div>
        <div><b style="color:var(--accent)">{{ $b['score'] }}</b><span>fließen in die Berechnung</span></div>
        <div><b>{{ $b['reference'] }}</b><span>zur Einordnung (Referenz)</span></div>
        <div><b style="color:{{ $b['problem'] > 0 ? '#C93400' : '#248A3D' }}">{{ $b['connected'] - $b['problem'] }}<small> / {{ $b['connected'] }}</small></b><span>aktuell</span></div>
    </div>
    <div class="basis-bar" role="img" aria-label="{{ $b['score_ok'] }} von {{ $b['score'] }} Berechnungsquellen aktuell, {{ $b['reference_ok'] }} von {{ $b['reference'] }} Referenzquellen aktuell">
        @foreach ($segs as [$label, $n, $color])@if ($n > 0)<i style="width:{{ $w($n) }}%;background:{{ $color }}" title="{{ $label }}: {{ $n }}"></i>@endif @endforeach
    </div>
    <div class="basis-legend">
        @foreach ($segs as [$label, $n, $color])<span><i style="background:{{ $color }}"></i>{{ $label }} <b>{{ $n }}</b></span>@endforeach
    </div>
    <p class="note" style="margin:12px 0 0">Veraltete Quellen werden nicht stillschweigend ersetzt: Die betroffene Aussage zeigt „Datenlücke“. Referenzquellen sind sichtbar und liefern Belege, ändern den Score aber nicht. <a href="{{ route('app.explain') }}" style="color:var(--accent)">So wird bewertet ›</a></p>
</section>
