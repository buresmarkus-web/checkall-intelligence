@extends('layouts.app', ['title' => 'Hilfe'])
@section('content')
<h1 class="page">Hilfe</h1>
<p class="sub">Die wichtigsten Begriffe in einfachen Worten. Fragen? Schreiben Sie uns über „Konto“.</p>

<h2 class="sec">Worum geht es?</h2>
<div class="panel"><p style="margin:0">CHECKALL Intelligence zeigt Ihnen, <strong>wo in Ihrer Lieferkette gerade etwas auffällt</strong> – bei Obst und Gemüse, Rohstoffen, Energie, Transport und Lieferanten. Sie müssen nicht suchen: Jede Seite beginnt mit „Heute“ und zeigt, was Ihre Aufmerksamkeit braucht.</p></div>

<h2 class="sec">Die Stufen</h2>
<div class="panel">
    <div style="display:grid;gap:10px">
        <div>@include('partials.level-chip', ['level' => 'stable']) Nichts Auffälliges in den vorhandenen Daten.</div>
        <div>@include('partials.level-chip', ['level' => 'watch']) Erste Anzeichen – im Blick behalten.</div>
        <div>@include('partials.level-chip', ['level' => 'elevated']) Deutlich auffällig – prüfen, ob es Sie betrifft.</div>
        <div>@include('partials.level-chip', ['level' => 'critical']) Stark auffällig – rasch klären.</div>
        <div>@include('partials.level-chip', ['level' => 'unclear']) Zu wenig Daten für ein Urteil. <strong>Das ist keine Entwarnung</strong> – wir sagen lieber „Unklar“, als etwas zu behaupten, das wir nicht wissen.</div>
    </div>
    <p class="note" style="margin:12px 0 0">Die Stufe entsteht aus gemessenen Werten nach festen Regeln („So wird bewertet“ in jedem Bereich). Eine KI ändert sie nie.</p>
</div>

<h2 class="sec">Handlung</h2>
<div class="panel"><p style="margin:0 0 8px">Die Stufe sagt, <em>wie auffällig</em> etwas ist. Die <strong>Handlung</strong> sagt, <em>wie dringend es für Sie ist</em> – sie berücksichtigt, wie wichtig der Eintrag für Ihr Unternehmen ist (Sie stellen das selbst ein):</p>
    <ul style="margin:0;padding-left:20px;line-height:1.7"><li><strong>Sofort prüfen</strong> – bitte heute ansehen.</li><li><strong>Hohe Aufmerksamkeit</strong> – in den nächsten Tagen klären.</li><li><strong>Beobachten</strong> – im Blick behalten.</li><li><strong>Normal</strong> – nichts zu tun.</li><li><strong>Datenlage prüfen</strong> – uns fehlen Daten; die Lage ist nicht beurteilbar.</li></ul></div>

<h2 class="sec">Datenlücke, Quelle und Stand</h2>
<div class="panel"><p style="margin:0">Jede Zahl hat eine <strong>Quelle</strong> und einen <strong>Stand</strong>. Fehlt eine Quelle oder ist sie veraltet, steht „<strong>Datenlücke</strong>“ – nie eine Null oder ein geschätzter Wert. Monatsdaten (z. B. Rohstoffpreise, Erzeugerpreise) hinken etwa einen Monat nach; Tagesdaten sind mit Uhrzeit versehen.</p></div>

<h2 class="sec">Beta</h2>
<div class="panel"><p style="margin:0">„Beta“ bedeutet: Der Bereich ist nutzbar, wird aber noch ausgebaut. Schwellen und Texte werden mit den Messdaten laufend überprüft. Rückmeldungen sind willkommen.</p></div>

<h2 class="sec">Was Sie einstellen können</h2>
<div class="panel"><ul style="margin:0;padding-left:20px;line-height:1.7">
    <li><strong>Meine Strecken / Meine Lieferanten / Meine Rohstoffe:</strong> Sie tragen ein, was für Sie zählt – dann zeigt das Radar nur noch Ihre Betroffenheit. Das sehen nur Sie.</li>
    <li><strong>Alarme:</strong> Sie bekommen eine E-Mail, wenn die Lage eine gewählte Stufe erreicht – einmal, nicht dauernd.</li>
    <li><strong>Wochenbriefing:</strong> montags eine kurze Zusammenfassung der Bereiche, die Sie wählen.</li>
    <li><strong>Szenario:</strong> „Was wäre, wenn dieser Hafen / diese Autobahn / dieses Land ausfällt?“ – eine Wenn-dann-Betrachtung, keine Prognose.</li>
    <li><strong>Maßnahmen:</strong> Vorschläge und Ihre eigene Aufgabenliste mit Verantwortlichem und Termin.</li>
    <li><strong>Export:</strong> PDF und Excel-Datei für Ihre Unterlagen.</li>
</ul></div>

<h2 class="sec" id="lieferanten">Lieferanten und Strecken: Eingabe und Zusatzangaben</h2>
<div class="panel">
    <ul style="margin:0;padding-left:20px;line-height:1.7">
        <li><strong>Viele auf einmal:</strong> Unter „Meine Lieferanten“ und „Meine Routen“ laden Sie eine Excel-Vorlage herunter, füllen sie aus und laden sie hoch. Sie sehen zuerst eine Vorschau; gespeichert wird erst nach Ihrer Bestätigung. Bei Fehlern nennen wir Zeile und Spalte – die übrigen Zeilen können Sie trotzdem importieren, und Bereits-Vorhandenes wird übersprungen.</li>
        <li><strong>Einkaufsanteil (optional):</strong> Wie viel Prozent Ihres Einkaufs kommen von diesem Lieferanten? Ab {{ config('supplierradar_methodik.share_high') }} % rechnen wir seine Wichtigkeit eine Stufe höher.</li>
        <li><strong>Lagerreichweite (optional):</strong> Wie viele Tage reicht Ihr Lager ohne ihn? Ab {{ config('supplierradar_methodik.stock_ok_days') }} Tagen sinkt die Dringlichkeit eine Stufe (wie bei „Ersatz vorhanden“, zusammen höchstens eine Stufe); unter {{ config('supplierradar_methodik.stock_low_days') }} Tagen steigt sie eine Stufe.</li>
        <li><strong>Start und Ziel (Strecken):</strong> Für jede Strecke wählen Sie das Land von Start und Ziel. Die Lage dieser Länder fließt in die Bewertung der Strecke ein (neben Verkehrsträger und Stationen). Ohne Angabe können wir sie nicht berücksichtigen – deshalb zeigen wir Ihnen unter „Bitte prüfen“, wo Start oder Ziel noch fehlt.</li>
        <li><strong>Gartenbau (Rohstoffe):</strong> Einfuhr von Blumen und Pflanzen nach Herkunftsland und die Düngerkosten. Das sind keine Marktpreise – für Blumen, Pflanzen und Erde gibt es dafür keine offene Quelle; das steht auf der Seite.</li>
        <li><strong>Nachweise:</strong> Zertifikate, Versicherungen, Verträge und Sorgfaltspflicht-Unterlagen tragen Sie je Lieferant mit „gültig bis“ ein. Sie bekommen eine Erinnerung 60, 30 und 7 Tage vorher und bei Ablauf. Die Seite „Sorgfaltspflichten“ zeigt, wo noch etwas fehlt – eine Hilfe für Ihre Dokumentation, keine Rechtsberatung.</li>
    </ul>
    <p class="note" style="margin:10px 0 0">Alle diese Angaben sind Ihre eigenen, nicht geprüft, und nur für Sie sichtbar. Wirkt eine Angabe auf die Dringlichkeit, steht das sichtbar dabei. Die Lage-Stufe selbst ändern sie nie, und „Unklar“ bleibt „Unklar“.</p>
</div>

<h2 class="sec">KI-Einschätzung</h2>
<div class="panel"><p style="margin:0">Die KI fasst zusammen und sucht Meldungen – <strong>nur mit Beleg</strong>: Jede Aussage wird im Programm gegen die vorliegenden Messwerte oder echte Suchtreffer geprüft, sonst wird sie nicht gezeigt. Sie gehört nie zur Stufe und ist keine Kauf-, Verkaufs- oder Buchungsempfehlung.</p></div>

<h2 class="sec" id="rueckmeldung">Rückmeldung</h2>
<div class="panel">
    @if (session('ok'))<p style="margin:0 0 10px;color:#1C6B30">{{ session('ok') }}</p>@endif
    <p style="margin:0 0 10px">Etwas unklar, kaputt oder fehlt Ihnen etwas? Schreiben Sie uns – wir lesen jede Nachricht.</p>
    <form method="post" action="{{ route('app.feedback') }}" class="formgrid">
        @csrf
        <input type="hidden" name="page" value="{{ parse_url(url()->previous(), PHP_URL_PATH) }}">
        <label>Art<select name="kind"><option value="idea">Idee</option><option value="problem">Problem</option><option value="question">Frage</option></select></label>
        <label style="grid-column:1/-1">Ihre Nachricht<textarea name="text" rows="4" maxlength="2000" required style="width:100%;border:1px solid var(--line);border-radius:14px;padding:10px 12px;font:inherit;background:var(--bg);color:var(--text)">{{ old('text') }}</textarea></label>
        @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
        <div><button class="btn" type="submit">Absenden</button></div>
    </form>
    <p class="note" style="margin:10px 0 0">Wir sehen Ihre E-Mail-Adresse und die Seite, von der Sie kommen – sonst nichts.</p>
</div>
@endsection
