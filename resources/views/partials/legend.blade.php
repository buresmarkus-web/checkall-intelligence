{{-- Kleine Erklärung der Stufen, aufklappbar – steht auf allen „Heute“-Seiten, damit die Ampel ohne Vorwissen verständlich ist. --}}
<details class="legend-help" style="margin:0 0 18px">
    <summary style="cursor:pointer;color:var(--accent);font-size:15px">Was bedeuten die Stufen und die Handlung?</summary>
    <div class="panel" style="margin-top:10px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px 22px">
            <div>@include('partials.level-chip', ['level' => 'stable']) <span class="note">Nichts Auffälliges in den vorhandenen Daten.</span></div>
            <div>@include('partials.level-chip', ['level' => 'watch']) <span class="note">Erste Anzeichen – im Blick behalten.</span></div>
            <div>@include('partials.level-chip', ['level' => 'elevated']) <span class="note">Deutlich auffällig – prüfen, ob es Sie betrifft.</span></div>
            <div>@include('partials.level-chip', ['level' => 'critical']) <span class="note">Stark auffällig – rasch klären.</span></div>
            <div>@include('partials.level-chip', ['level' => 'unclear']) <span class="note"><strong>Zu wenig Daten für ein Urteil – das ist keine Entwarnung.</strong></span></div>
        </div>
        <p class="note" style="margin:14px 0 0"><strong>Handlung</strong> sagt, wie dringend es für Sie ist: aus der Lage und der Wichtigkeit, die Sie dem Eintrag geben („Sofort prüfen“, „Hohe Aufmerksamkeit“, „Beobachten“, „Normal“, „Datenlage prüfen“). <strong>Datenlücke</strong> heißt: Für diese Zahl gibt es gerade keine verlässliche Quelle – wir zeigen dann nichts Erfundenes. Zu jeder Zahl gehören Quelle und Stand. <a href="{{ route('app.help') }}" style="color:var(--accent)">Alle Begriffe erklärt ›</a></p>
    </div>
</details>
