@extends('layouts.app', ['title' => 'So wird bewertet'])
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $c = config('freshradar_methodik');
    $pct = fn ($v) => number_format($v * 100, 0, ',', '.').' %';
    $dimText = [
        'weather' => 'Amtliche Wetterwarnungen im Anbau- oder Herkunftsgebiet (ersatzweise eine Wettervorhersage, dann höchstens '.$c['weather']['forecast']['cap'].' Punkte und als „nicht amtlich“ gekennzeichnet).',
        'events' => 'Laufende Katastrophen-Ereignisse im Herkunftsland (orange oder rot).',
        'prices' => 'Verbraucherpreise, Wechselkurs der Herkunftswährung, Strom und Diesel. Nur steigende Kosten zählen als Risiko.',
        'import' => 'Wie stark hängt die Sorte von wenigen Herkunftsländern ab (Konzentration der Importe)?',
        'logistics' => 'Entfernung zum Bezugsort Ihres Marktes, Zoll/Grenze bei Nicht-EU-Ware, Brenner-Route.',
        'quality' => 'Lebensmittel- und Pflanzenschutz-Meldungen sowie die Haltbarkeit der Ware.',
    ];
@endphp
@section('content')
<h1 class="page">So wird bewertet</h1>
<p class="sub">Vier Bausteine, die immer gleich gelesen werden – in Österreich, Deutschland und der Schweiz. Hier steht, was sie bedeuten und was nicht.</p>

<h2 class="sec">Lage, Anfälligkeit, Wichtigkeit, Handlung</h2>
<div class="refs">
    <div class="dim"><b style="font-size:17px">1 · Lage (0–100)</b><p>Was passiert <em>jetzt</em>? Aus aktuellen Signalen zu Wetter, Ereignissen sowie Preisen und Kosten. 0 = ruhig, 100 = alle Signale am Maximum.</p>
        <p class="note" style="margin:0">Stufen: <strong>Stabil</strong> unter {{ $pct($c['levels']['watch']) }} · <strong>Beobachten</strong> ab {{ $pct($c['levels']['watch']) }} · <strong>Erhöht</strong> ab {{ $pct($c['levels']['elevated']) }} · <strong>Kritisch</strong> ab {{ $pct($c['levels']['critical']) }}.</p></div>
    <div class="dim"><b style="font-size:17px">2 · Anfälligkeit</b><p>Wie verwundbar ist die Sorte <em>dauerhaft</em>? Aus Importabhängigkeit, Transportweg und Haltbarkeit. Sie ändert die Lage nicht von allein, verstärkt aber ein vorhandenes Signal und wird getrennt gezeigt („stabil, aber anfällig“).</p></div>
    <div class="dim"><b style="font-size:17px">3 · Wichtigkeit</b><p>Wie viel hängt an der Sorte? Aus Marktgröße, Herkunftskonzentration, Saison und Ersatzmöglichkeiten – eine <em>Näherung</em>, keine Umsatzmessung.</p></div>
    <div class="dim"><b style="font-size:17px">4 · Handlung</b><p>Entsteht aus Lage × Wichtigkeit: von „Normal“ bis „Sofort prüfen“. Dieselbe Lage ist bei einer wichtigen Sorte dringlicher als bei einer unwichtigen.</p></div>
</div>

<h2 class="sec">Welche Signale zählen in die Lage?</h2>
<div class="panel">
    @foreach ($c['dimensions'] as $k => $d)
        <p style="margin:0 0 10px"><strong>{{ $d['label'] }}</strong> <span class="note">· {{ $d['group'] === 'acute' ? 'Lage (aktuell)' : 'Anfälligkeit (dauerhaft)' }} · höchstens {{ $d['max'] }} Punkte</span><br><span class="note">{{ $dimText[$k] ?? '' }}</span></p>
    @endforeach
    <p class="note" style="margin:6px 0 0">Der Lage-Wert ist die Summe der aktuellen Signale im Verhältnis zu ihrem Höchstwert. Die Anfälligkeit zählt nicht in den Lage-Wert.</p>
</div>

<h2 class="sec">Wann wird aus „Beobachten“ eine Handlung?</h2>
<div class="panel">
    <table style="width:100%;border-collapse:collapse;font-size:15px">
        <thead><tr style="text-align:left;color:var(--muted)"><th style="padding:6px 8px 6px 0">Lage ↓ / Wichtigkeit →</th>@foreach (['high', 'mid', 'low'] as $i)<th>{{ __(Labels::IMPACT[$i]) }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach (['critical', 'elevated', 'watch', 'stable', 'unclear'] as $lvl)
            <tr style="border-top:1px solid var(--line2)"><td style="padding:8px 8px 8px 0"><strong>{{ __(Labels::LEVEL[$lvl]) }}</strong></td>@foreach (['high', 'mid', 'low'] as $i)<td>{{ Labels::URGENCY[$c['urgency'][$lvl][$i]] }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
    <p class="note" style="margin:10px 0 0">Ein einzelnes starkes Signal geht nicht im Durchschnitt unter: Erreicht ein akutes Signal {{ $pct($c['escalation']['watch_share']) }} seines Höchstwerts, gilt mindestens „Beobachten“, ab {{ $pct($c['escalation']['elevated_share']) }} mindestens „Erhöht“; {{ $c['escalation']['critical_count'] }} Signale ab {{ $pct($c['escalation']['elevated_share']) }} ergeben „Kritisch“.</p>
</div>

<h2 class="sec">Unsere Regeln für saubere Zahlen</h2>
<div class="panel"><ul style="line-height:1.75;margin:0;padding-left:1.2rem">
    <li><strong>Datenlücke statt Ersatzwert.</strong> Fehlt oder veraltet ein Wert, steht „Datenlücke“ mit dem Grund – nie eine 0 und nie eine Schätzung. Ist die Datenbasis zu dünn, lautet die Lage <strong>„Unklar“</strong>. Das ist <em>keine Entwarnung</em>.</li>
    <li><strong>Fallende Preise verändern die Lage nicht.</strong> Ein günstiger Preis sagt nichts über die Verfügbarkeit. Er erscheint getrennt als <strong>Einkaufschance</strong> (bei sehr starkem Rückgang mit dem Hinweis, die Ursache zu prüfen).</li>
    <li><strong>KI rechnet nicht mit.</strong> Die KI-Einschätzung steht getrennt, nur mit Beleg, und ist nie Teil der Bewertung.</li>
    <li><strong>Referenzdaten</strong> (z. B. Großhandelspreise) werden angezeigt und liefern Belege, ändern die Bewertung aber nicht.</li>
    <li><strong>Nachvollziehbar.</strong> Jede Berechnung wird mit allen Eingangswerten und der Methodik-Version gespeichert. Die Schwellen sind Startwerte; sie werden nach vier Wochen Echtdaten überprüft und Änderungen offen dokumentiert.</li>
</ul></div>

<h2 class="sec">Der Markt: Österreich, Deutschland, Schweiz</h2>
<div class="panel">
    <p style="margin:0 0 8px">Methodik und Schwellen sind in allen Märkten gleich. Der Markt bestimmt:</p>
    <ul style="line-height:1.75;margin:0;padding-left:1.2rem">
        <li>den <strong>Bezugsort</strong> für Entfernungen: @foreach (config('markets.markets') as $k => $m){{ $m['flag'] }} {{ $m['name'] }} = {{ $m['origin']['label'] }}{{ ! $loop->last ? ' · ' : '' }}@endforeach</li>
        <li>die <strong>Währung</strong> (CHF in der Schweiz) und die nationalen Daten, soweit vorhanden,</li>
        <li>die <strong>Sortennamen</strong> (z. B. „Tomate“ statt „Paradeiser“).</li>
    </ul>
    <p class="note" style="margin:10px 0 0">Heimischer Anbau und Saison sind für Deutschland und die Schweiz ein erster Entwurf (Saison vorerst wie in Österreich angenommen). Für die Schweiz fehlen noch Dieselpreis und Großhandelspreise; das steht als „Datenlücke“ da.</p>
</div>

<p class="note" style="margin-top:22px">Methodik {{ $c['version'] }} · gültig seit {{ \Illuminate\Support\Carbon::parse($c['since'])->format('d.m.Y') }}. Fragen dazu? Antworten Sie auf eine unserer E-Mails.</p>
@endsection
