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

<h2 class="sec">Wirtschaftslage (Startseite)</h2>
<div class="panel"><p style="margin:0">Der Block „Wirtschaftslage“ zeigt amtliche Konjunktursignale (Industrieproduktion, Einzelhandel, Vertrauen von Industrie und Verbrauchern). Fallende Werte sind ein Abschwung-Signal; es gibt keine Prognose. Fehlt ein Land in der Quelle (z. B. Umfragen der Schweiz), steht „Datenlücke“.</p></div>
@endsection
