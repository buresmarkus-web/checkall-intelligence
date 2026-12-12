@extends('layouts.app', ['title' => 'Rohstoffe – So wird bewertet'])
@section('content')
<h1 class="page">So wird bewertet</h1>
<p class="sub">Im CommodityRadar gelten dieselben Grundsätze wie in den anderen Radaren.</p>
@include('commodity.partials.method')
<div class="panel"><h2 style="margin-top:0">Was Sie sehen</h2>
    <p>Preise von Metallen, Edelmetallen, Landwirtschafts- und Lebensmittelrohstoffen, Düngemitteln sowie Holz und Naturfasern – als <strong>Monatsdurchschnitt</strong> mit Veränderung zum Vormonat, zu drei Monaten und zum Vorjahr. Die Preise werden an den Weltmärkten in US-Dollar notiert und sind für Österreich, Deutschland und die Schweiz gleich; sie werden in Euro bzw. Schweizer Franken umgerechnet (Monatsdurchschnitt des Wechselkurses).</p>
    <p>Ereignisse und Wetter sind noch nicht angebunden und zählen als Datenlücke; die Bewertung ist dann entsprechend vorsichtig zu lesen. Die Herkunft der Importe wird als Anfälligkeit daneben gezeigt.</p></div>
<div class="panel"><h2 style="margin-top:0">Ehrlichkeit der Zahlen</h2>
    <ul>
        <li>Es sind <strong>Monatswerte mit etwa einem Monat Verzug</strong>. Das ist ein Lage- und Trendinstrument, kein Börsenterminal; Tages- und Terminpreise gibt es hier nicht.</li>
        <li>Jede Zahl hat einen Stand. Zu alte Werte werden nicht weitergezeigt, sondern als <strong>Datenlücke</strong> markiert; ebenso Rohstoffe, die die Quelle gerade nicht liefert.</li>
        <li>Ein „–“ bei einer Veränderung heißt: keine Vergleichsbasis vorhanden, nicht „unverändert“.</li>
        <li>Fehlt der Wechselkurs eines Monats, wird in US-Dollar gezeigt und das gesagt – nie mit einem geschätzten Kurs gerechnet.</li>
        <li>Energie (Öl, Gas, Kohle, Strom) gehört zum EnergyRadar.</li>
    </ul></div>

<h2 class="sec">Industriematerialien</h2>
<div class="panel"><p style="margin:0 0 8px">Unter „Materialien“ stehen amtliche <strong>Erzeugerpreise der Industrie</strong> (Eurostat, Monatsindex 2021 = 100, etwa 1 Monat Verzug) für Metalle, Kunststoffe, Chemie, Baustoffe, Papier, Holz, Elektronik und Maschinen – für Österreich, Deutschland und die Schweiz. Es sind <strong>keine Tagespreise</strong>.</p>
    <p style="margin:0">Die Lage misst, wie stark der Preis in 3 Monaten gestiegen ist (gemessen an der üblichen Schwankung), wie er sich zum Vorjahr und zum Vormonat entwickelt hat. Fallende Preise senken die Lage nicht, sie erscheinen getrennt als mögliche Einkaufschance. Zu wenig Verlauf = „Unklar“ (keine Entwarnung).</p></div>

<h2 class="sec">Gartenbau</h2>
@php($g = config('gartenbau_methodik'))
<div class="panel"><p style="margin:0 0 8px">Unter „Gartenbau“ stehen die <strong>Einfuhr von Schnittblumen, lebenden Pflanzen und Blumenzwiebeln</strong> (EU-Außenhandel, Eurostat Comext, Wert in Euro, etwa 3 Monate Verzug) und die <strong>Erzeugerpreise für Düngemittel</strong> (Methodik {{ $g['version'] }}, seit {{ \Illuminate\Support\Carbon::parse($g['since'])->format('d.m.Y') }}).</p>
    <ul style="margin:0;padding-left:20px;line-height:1.7">
        <li>Verglichen wird die Einfuhr der letzten 3 Monate mit demselben Zeitraum des Vorjahres (wegen der Saison): ab {{ abs($g['trade']['kurz']['pct'][2][0]) }} % Rückgang 1 Pkt., ab {{ abs($g['trade']['kurz']['pct'][1][0]) }} % 2 Pkt., ab {{ abs($g['trade']['kurz']['pct'][0][0]) }} % 3 Pkt.; dazu die letzten 12 Monate (ab {{ abs($g['trade']['jahr']['pct'][1][0]) }} % bzw. {{ abs($g['trade']['jahr']['pct'][0][0]) }} % Rückgang). Stufen ab {{ $g['levels']['watch'] * 100 }} / {{ $g['levels']['elevated'] * 100 }} / {{ $g['levels']['critical'] * 100 }} % der möglichen Punkte.</li>
        <li>Ein Herkunftsland wird als auffällig genannt, wenn es mindestens {{ $g['trade']['partner_share_min'] * 100 }} % der Einfuhr stellt und seine Einfuhr in 3 Monaten um mindestens {{ abs($g['trade']['partner_drop_pct']) }} % sinkt.</li>
        <li><strong>Sinkende Einfuhr ist ein Hinweis, kein Beweis:</strong> Sie kann auf Lieferprobleme oder auf schwächere Nachfrage hindeuten. Steigende Einfuhr zählt nicht als Risiko.</li>
        <li>Fehlt Verlauf oder fehlt ein Monat, steht „Unklar“; war die Einfuhr im Vorjahreszeitraum 0, gibt es keinen Prozentwert. Die Schweiz ist kein EU-Meldeland (Datenlücke); Düngerpreise gibt es derzeit nur für Länder mit Reihe in der Quelle.</li>
        <li><strong>Bewusst Datenlücke:</strong> Marktpreise für Schnittblumen, Topf- und Beetpflanzen, Erde und Pflanzenschutzmittel – dafür gibt es keine offene Quelle.</li>
    </ul></div>

<h2 class="sec">Wirtschaftslage (Startseite)</h2>
<div class="panel"><p style="margin:0">Der Block „Wirtschaftslage“ zeigt amtliche Konjunktursignale (Industrieproduktion, Einzelhandel, Vertrauen von Industrie und Verbrauchern). Fallende Werte sind ein Abschwung-Signal; es gibt keine Prognose. Fehlt ein Land in der Quelle (z. B. Umfragen der Schweiz), steht „Datenlücke“.</p></div>
@endsection
