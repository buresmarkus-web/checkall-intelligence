@extends('layouts.app', ['title' => 'Energie – So wird bewertet'])
@section('content')
<h1 class="page">So wird bewertet</h1>
<p class="sub">Im EnergyRadar gelten dieselben Grundsätze wie im Obst-&-Gemüse-Radar.</p>
<div class="panel"><h2 style="margin-top:0">Was Sie heute sehen</h2>
    <p>Kennzahlen aus Messwerten: Strompreis (Day-Ahead je Stunde), aktueller Erzeugungsmix, Weltmarktpreise für Rohöl, Erdgas, Kohle und Uran sowie der Dieselpreis. Veränderungen werden immer gegen eine genannte Vergleichsperiode gerechnet (Vortag, Vorwoche, Vormonat, Vorjahr).</p>
    <p><strong>Noch keine Lagebewertung:</strong> Eine Gesamtbewertung je Energieträger mit Handlungsempfehlung folgt in der nächsten Ausbaustufe, mit einer eigenen, versionierten Methodik, die hier erklärt wird. Bis dahin ist nichts eingestuft oder geschätzt.</p></div>
<div class="panel"><h2 style="margin-top:0">Ehrlichkeit der Zahlen</h2>
    <ul>
        <li>Jede Zahl hat einen Stand. Zu alte Werte werden nicht weitergezeigt, sondern als <strong>Datenlücke</strong> markiert.</li>
        <li>Fehlt eine Quelle oder gibt es keine freie Datenreihe (z. B. CO₂-Tagespreis, Terminpreise), steht „Datenlücke“ – nie 0 und nie ein erfundener Wert.</li>
        <li>Ein „–“ bei einer Veränderung heißt: keine Vergleichsbasis vorhanden, nicht „unverändert“.</li>
        <li>Märkte: Österreich, Deutschland und die Schweiz haben eigene Preiszonen und eigenen Erzeugungsmix; die Weltmarktpreise gelten für alle.</li>
    </ul></div>
@endsection
