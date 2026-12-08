@php($m = config('energyradar_methodik'))
@php($lv = fn ($k) => number_format($m['levels'][$k] * 100, 0))
@php($steps = fn (array $a) => collect($a)->sortKeysDesc()->map(fn ($p, $t) => 'ab '.$t.' % = '.$p.' Pkt.')->implode(', '))
<div class="panel"><h2 style="margin-top:0">So kommt die Lage zustande (Methodik {{ $m['version'] }}, seit {{ \Illuminate\Support\Carbon::parse($m['since'])->format('d.m.Y') }})</h2>
    <p>Jeder bewertete Energieträger hat mehrere <strong>Dimensionen</strong> mit Punkten. Die Lage ist der Anteil der erreichten Punkte an den möglichen Punkten – gerechnet nur über Dimensionen, für die Daten vorliegen.</p>
    <ul>
        <li><strong>Stufen:</strong> Beobachten ab {{ $lv('watch') }} %, Erhöht ab {{ $lv('elevated') }} %, Kritisch ab {{ $lv('critical') }} % der möglichen Punkte, darunter Stabil.</li>
        <li><strong>Unklar statt Entwarnung:</strong> Haben weniger als {{ $m['min_dimensions'] }} Dimensionen Daten, steht „Unklar“ – nie „Stabil“.</li>
        <li><strong>Handlung</strong> = Lage × Wichtigkeit des Energieträgers für den Markt (Startwerte, noch keine Verbrauchsdaten): Kritisch/Erhöht bei hoher Wichtigkeit ergibt „Sofort prüfen“ bzw. „Hohe Aufmerksamkeit“.</li>
        <li><strong>Einkaufschancen:</strong> Fallende Preise werden getrennt gezeigt und senken die Lage nicht.</li>
    </ul></div>
<div class="panel"><h3 style="margin-top:0">Anfälligkeit (Importabhängigkeit) – getrennt von der Lage</h3>
    <p>Wie stark hängt ein Energieträger dauerhaft an Importen? Gezeigt wird der Jahreswert der Importabhängigkeit (Anteil der Einfuhren am Verbrauch): <strong>hoch</strong> ab {{ $m['vulnerability']['high_pct'] }} %, <strong>mittel</strong> ab {{ $m['vulnerability']['mid_pct'] }} %, sonst niedrig. Sie ist <strong>dauerhaft</strong> und fließt deshalb <em>nicht</em> in die Lage ein.</p>
    <ul><li>Für Erdgas und Öl gibt es Zahlen für Österreich und Deutschland. Für Strom gibt es keinen Jahreswert (der aktuelle Netto-Import zählt als „Versorgung“ in der Lage), für die Schweiz meldet die Quelle nichts – dort steht „Datenlücke“.</li></ul></div>
<div class="panel"><h3 style="margin-top:0">Welche Dimensionen gelten</h3>
    <ul>@foreach ($m['carriers'] as $c)<li><strong>{{ $c['name'] }}:</strong> {{ collect($c['dimensions'])->map(fn ($d) => $m['dimensions'][$d]['label'].' (max. '.$m['dimensions'][$d]['max'].')')->implode(', ') }}</li>@endforeach</ul>
    <h3>Punkte</h3>
    <ul>
        <li><strong>Strom, Preis:</strong> Tagesschnitt gegenüber dem 7-Tage-Schnitt: {{ $steps($m['price']['strom_vs_week']) }}; dazu +{{ $m['price']['strom_peak_ratio']['points'] }} Pkt., wenn der höchste Stundenwert mindestens das {{ $m['price']['strom_peak_ratio']['min'] }}-Fache des 7-Tage-Schnitts ist (höchstens 4).</li>
        <li><strong>Strom, Versorgung:</strong> Netto-Import in % der Last: {{ $steps($m['supply']['import_share']) }}. </li>
        <li><strong>Strom, Erzeugungspotenzial:</strong> Wie viel vom erwarteten Verbrauch decken Wind und Sonne in den nächsten Stunden (Prognose) – verglichen mit den letzten 7 Tagen zur gleichen Tageszeit? Rückgang: {{ $steps($m['potential']['drop_vs_week']) }}; dazu +{{ $m['potential']['dark']['points'] }} Pkt., wenn in einem 6-Stunden-Fenster weniger als {{ $m['potential']['dark']['below_pct'] }} % gedeckt sind (Dunkelflaute). Reicht die Prognose weniger als {{ $m['potential']['min_hours'] }} Stunden voraus oder fehlt der Vergleich, ist es eine Datenlücke. Liegt die übliche Abdeckung zu dieser Tageszeit ohnehin unter {{ $m['potential']['dark']['below_pct'] }} % (z. B. nachts), zählt ein niedriger Wert nicht als auffällig. Der Zeitraum ist je nach Markt und Tageszeit unterschiedlich lang und steht immer dabei.</li>
        <li><strong>Erdgas, Preis:</strong> gegenüber Vormonat: {{ $steps($m['price']['gas_vs_month']) }}; dazu bis +1 Pkt. gegenüber Vorjahr (ab {{ implode(' bzw. ', array_keys($m['price']['gas_vs_year'])) }} %). Der Speicherfüllstand ist noch nicht angebunden und zählt als Datenlücke.</li>
        <li><strong>Öl & Treibstoffe, Preis:</strong> Brent gegenüber vor 30 Tagen: {{ $steps($m['price']['brent_vs_30d']) }}; dazu +1 Pkt., wenn Diesel zur Vorwoche ab {{ array_key_first($m['price']['diesel_vs_week']) }} % steigt.</li>
        <li><strong>Ereignisse & Seewege (Öl, Gas):</strong> je auffälligem Seeweg ({{ implode(', ', $m['events']['chokepoints']) }}) 1 Pkt., höchstens {{ $m['events']['cap'] }}.</li>
        <li><strong>Einkaufschance</strong> ab: Strom {{ $m['opportunity']['strom_vs_week'] }} % zum 7-Tage-Schnitt, Gas {{ $m['opportunity']['gas_vs_month'] }} % zum Vormonat, Brent {{ $m['opportunity']['brent_vs_30d'] }} % zu 30 Tagen, Diesel {{ $m['opportunity']['diesel_vs_week'] }} % zur Vorwoche.</li>
    </ul></div>
