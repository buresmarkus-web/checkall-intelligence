@extends('layouts.app', ['title' => 'Logistik – So wird bewertet'])
@php
    $m = config('logisticsradar_methodik');
    $lv = fn ($k) => number_format($m['levels'][$k] * 100, 0);
    $steps = fn (array $a) => collect($a)->map(fn ($s) => 'ab '.$s[0].' = '.$s[1].' Pkt.')->implode(', ');
@endphp
@section('content')
<h1 class="page">So wird bewertet</h1>
<p class="sub">Im LogisticsRadar gelten dieselben Grundsätze wie in den anderen Radaren.</p>
<div class="panel"><h2 style="margin-top:0">So kommt die Lage zustande (Methodik {{ $m['version'] }}, seit {{ \Illuminate\Support\Carbon::parse($m['since'])->format('d.m.Y') }})</h2>
    <p>Jeder Verkehrsträger hat mehrere <strong>Dimensionen</strong> mit Punkten. Die Lage ist der Anteil der erreichten Punkte an den möglichen Punkten – gerechnet nur über Dimensionen, für die Daten vorliegen.</p>
    <ul>
        <li><strong>Stufen:</strong> Beobachten ab {{ $lv('watch') }} %, Erhöht ab {{ $lv('elevated') }} %, Kritisch ab {{ $lv('critical') }} % der möglichen Punkte, darunter Stabil.</li>
        <li><strong>Unklar statt Entwarnung:</strong> Haben weniger als {{ $m['min_dimensions'] }} Dimensionen Daten, steht „Unklar“ – nie „Stabil“. Die Schiene hat in dieser Beta-Stufe keine Dimension (Datenlücke). Die Luft beruht allein auf dem Wetter an den Frachtdrehkreuzen und braucht deshalb nur eine Dimension.</li>
        <li><strong>Handlung</strong> = Lage × Wichtigkeit. Die Wichtigkeit ist in dieser Stufe „mittel“; mit „Meine Routen“ kommt sie später aus Ihrer Strecke.</li>
        <li><strong>Startwerte:</strong> Die Schwellen sind Startwerte und werden mit dem Verlauf der Messwerte überprüft.</li>
    </ul></div>
<div class="panel"><h3 style="margin-top:0">Welche Dimensionen gelten</h3>
    <ul>@foreach ($m['modes'] as $mo)<li><strong>{{ $mo['name'] }}:</strong> {{ $mo['dimensions'] ? collect($mo['dimensions'])->map(fn ($d) => $m['dimensions'][$d]['label'].' (max. '.$m['dimensions'][$d]['max'].')')->implode(', ') : 'Datenlücke – '.$mo['gap'] }}</li>@endforeach</ul>
    <h3>Punkte</h3>
    <ul>
        <li><strong>Straße, Streckensperrungen:</strong> aktuelle Sperrungen auf den beobachteten deutschen Autobahnen: {{ $steps($m['strasse']['sperren']) }}.</li>
        <li><strong>Straße, Verkehrsmeldungen:</strong> aktuelle Meldungen (Stau, Unfall, angespannte Lage): {{ $steps($m['strasse']['stau']) }}.</li>
        <li><strong>Straße, Kosten:</strong> Diesel gegenüber der Vorwoche (in %): {{ $steps($m['strasse']['diesel_week_pct']) }}.</li>
        <li><strong>Straße, Wetter:</strong> höchste amtliche Warnstufe im Markt: orange = 1 Pkt., rot = 2 Pkt. (gelb zählt nicht).</li>
        <li><strong>See, Häfen:</strong> Anzahl der Häfen mit auffälligem Rückgang der Schiffsanläufe: {{ $steps($m['see']['ports_flagged']) }}.</li>
        <li><strong>Luft, Wetter an Drehkreuzen:</strong> Anzahl der Frachtdrehkreuze mit beschränktem Betrieb (Instrumentenflugwetter, Gewitter/Eisregen oder Böen ab {{ config('freshradar.sources.aviationweather.restricted.gust_kt') }} kt): {{ $steps($m['luft']['hubs_restricted']) }}. Mindestens {{ $m['luft']['min_airports'] }} Flughäfen mit aktueller Meldung nötig, sonst Datenlücke.</li>
        <li><strong>See, Treibstoff:</strong> Rohöl Brent gegenüber vor 30 Tagen (in %): {{ $steps($m['see']['brent_30d_pct']) }}.</li>
        <li><strong>Binnenschiff, Treibstoff:</strong> Diesel gegenüber der Vorwoche (in %): {{ $steps($m['binnen']['diesel_week_pct']) }}.</li>
        <li><strong>See, Engstellen:</strong> Anzahl auffälliger Engstellen: {{ $steps($m['see']['chokepoints_flagged']) }}.</li>
        <li><strong>Binnenschiff, Rhein:</strong> niedrigster Pegel im Verhältnis zum gleichwertigen Wasserstand (GlW): unter {{ $m['binnen']['rhein_ratio'][2][0] * 100 }} % = {{ $m['binnen']['rhein_ratio'][2][1] }} Pkt., unter {{ $m['binnen']['rhein_ratio'][1][0] * 100 }} % = {{ $m['binnen']['rhein_ratio'][1][1] }} Pkt., unter {{ $m['binnen']['rhein_ratio'][0][0] * 100 }} % = {{ $m['binnen']['rhein_ratio'][0][1] }} Pkt.; Hochwasser = {{ $m['binnen']['high_points'] }} Pkt.</li>
        <li><strong>Binnenschiff, Donau:</strong> Anteil der bewerteten Pegel unter mittlerem Niedrigwasser: ab {{ $m['binnen']['donau_low_share'][2][0] * 100 }} % = {{ $m['binnen']['donau_low_share'][2][1] }} Pkt., ab {{ $m['binnen']['donau_low_share'][1][0] * 100 }} % = {{ $m['binnen']['donau_low_share'][1][1] }} Pkt., ab {{ $m['binnen']['donau_low_share'][0][0] * 100 }} % = {{ $m['binnen']['donau_low_share'][0][1] }} Pkt.; Hochwasser = {{ $m['binnen']['high_points'] }} Pkt.</li>
    </ul></div>
<div class="panel"><h2 style="margin-top:0">Ihre Strecken: Start und Ziel</h2>
    <ul>
        <li>Die Lage einer Strecke ist die <strong>schlechteste Stufe</strong> aus dem Verkehrsträger, den gewählten Stationen und den <strong>Ländern von Start und Ziel</strong>.</li>
        <li>Die Lage eines Landes kommt aus dem Lieferanten-Radar (Naturereignisse, Reise- und Sicherheitshinweise, politische Stabilität, Rechtsstaat, Sanktionen): ruhig = unauffällig, Beobachten, Erhöht, Kritisch zählen wie bei einer Station. Fehlen Länderdaten, steht „Datenlücke“ dabei – das macht die Strecke nicht besser.</li>
        <li>Ist schon der Verkehrsträger „Unklar“, machen ruhige Länder allein die Strecke nicht „unauffällig“; eine schlechte Länderlage zählt immer.</li>
        <li>Ein Land zählt einmal, auch wenn Start und Ziel im selben Land liegen („Start und Ziel“).</li>
    </ul></div>
<div class="panel"><h2 style="margin-top:0">Ehrlichkeit der Zahlen</h2>
    <ul>
        <li>Jede Zahl hat einen Stand. Zu alte Werte werden nicht weitergezeigt, sondern als <strong>Datenlücke</strong> markiert.</li>
        <li>Fehlt eine Quelle oder gibt es keine freie Datenreihe (Schiene, Luft, Frachtraten, Grenzwartezeiten), steht „Datenlücke“ – nie 0 und nie ein erfundener Wert.</li>
        <li>Hafendaten (IMF PortWatch) sind Schätzungen aus Satellitendaten mit etwa einer Woche Verzug.</li>
        <li>Österreichische Donau-Pegel werden angezeigt, aber nicht bewertet, weil es dafür keine Einstufung der Verwaltung gibt.</li>
        <li>Die Lage ist eine Bewertung der Verkehrswege und keine Prognose für einzelne Sendungen.</li>
    </ul></div>
@endsection
