@extends('layouts.app', ['title' => 'Rohstoffe – So wird bewertet'])
@section('content')
<h1 class="page">So wird bewertet</h1>
<p class="sub">Im CommodityRadar gelten dieselben Grundsätze wie in den anderen Radaren.</p>
<div class="panel"><h2 style="margin-top:0">Was Sie heute sehen</h2>
    <p>Preise von Metallen, Edelmetallen, Landwirtschafts- und Lebensmittelrohstoffen, Düngemitteln sowie Holz und Naturfasern – als <strong>Monatsdurchschnitt</strong> mit Veränderung zum Vormonat, zu drei Monaten und zum Vorjahr. Die Preise werden an den Weltmärkten in US-Dollar notiert und sind für Österreich, Deutschland und die Schweiz gleich; sie werden in Euro bzw. Schweizer Franken umgerechnet (Monatsdurchschnitt des Wechselkurses).</p>
    <p><strong>Noch keine Lagebewertung:</strong> Eine Einstufung je Rohstoff mit Handlungsempfehlung folgt in der nächsten Ausbaustufe mit einer eigenen, versionierten Methodik, die hier erklärt wird. Bis dahin ist nichts eingestuft oder geschätzt.</p></div>
<div class="panel"><h2 style="margin-top:0">Ehrlichkeit der Zahlen</h2>
    <ul>
        <li>Es sind <strong>Monatswerte mit etwa einem Monat Verzug</strong>. Das ist ein Lage- und Trendinstrument, kein Börsenterminal; Tages- und Terminpreise gibt es hier nicht.</li>
        <li>Jede Zahl hat einen Stand. Zu alte Werte werden nicht weitergezeigt, sondern als <strong>Datenlücke</strong> markiert; ebenso Rohstoffe, die die Quelle gerade nicht liefert.</li>
        <li>Ein „–“ bei einer Veränderung heißt: keine Vergleichsbasis vorhanden, nicht „unverändert“.</li>
        <li>Fehlt der Wechselkurs eines Monats, wird in US-Dollar gezeigt und das gesagt – nie mit einem geschätzten Kurs gerechnet.</li>
        <li>Energie (Öl, Gas, Kohle, Strom) gehört zum EnergyRadar.</li>
    </ul></div>
@endsection
