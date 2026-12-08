@php($m = config('commodityradar_methodik'))
@php($lv = fn ($k) => number_format($m['levels'][$k] * 100, 0))
@php($pairs = fn (array $a) => collect($a)->map(fn ($v, $k) => is_array($v) ? 'ab '.str_replace('.', ',', $v[0]).' = '.$v[1].' Pkt.' : 'ab '.$k.' % = '.$v.' Pkt.')->implode(', '))
<div class="panel"><h2 style="margin-top:0">So kommt die Lage zustande (Methodik {{ $m['version'] }}, seit {{ \Illuminate\Support\Carbon::parse($m['since'])->format('d.m.Y') }})</h2>
    <p>Jeder Rohstoff hat mehrere <strong>Dimensionen</strong> mit Punkten. Die Lage ist der Anteil der erreichten Punkte an den möglichen Punkten – gerechnet nur über Dimensionen, für die Daten vorliegen.</p>
    <ul>
        <li><strong>Stufen:</strong> Beobachten ab {{ $lv('watch') }} %, Erhöht ab {{ $lv('elevated') }} %, Kritisch ab {{ $lv('critical') }} % der möglichen Punkte, darunter Stabil.</li>
        <li><strong>Unklar statt Entwarnung:</strong> Haben weniger als {{ $m['min_dimensions'] }} Dimensionen Daten, steht „Unklar“ – nie „Stabil“.</li>
        <li><strong>Handlung</strong> = Lage × Wichtigkeit. Ohne Angabe gilt „mittel“; mit „Meine Rohstoffe“ bestimmt Ihr Kostenanteil die Wichtigkeit (ab {{ $m['impact']['high_from_pct'] }} % hoch, ab {{ $m['impact']['mid_from_pct'] }} % mittel, darunter niedrig).</li>
        <li><strong>Einkaufschancen:</strong> Fällt ein Preis ungewöhnlich stark, wird das getrennt gezeigt und senkt die Lage nicht.</li>
    </ul></div>
<div class="panel"><h3 style="margin-top:0">Die Dimensionen</h3>
    <ul>
        <li><strong>{{ $m['dimensions']['price']['label'] }} (max. {{ $m['dimensions']['price']['max'] }}):</strong> Wie ungewöhnlich ist die Preisänderung gemessen an der <em>üblichen Schwankung dieses Rohstoffs</em>? Verglichen wird die Veränderung zum Vormonat und zu 3 Monaten mit der Standardabweichung der monatlichen Veränderungen der gespeicherten Jahre. Vormonat: {{ $pairs($m['price']['z_1m']) }} (Vielfaches der üblichen Schwankung); 3 Monate: {{ $pairs($m['price']['z_3m']) }}. So gilt für Gold dasselbe Maß wie für Kakao. Weniger als {{ $m['price']['min_history_months'] }} Monate Verlauf = Datenlücke.</li>
        <li><strong>{{ $m['dimensions']['volatility']['label'] }} (max. {{ $m['dimensions']['volatility']['max'] }}):</strong> Ist die letzte Zeit unruhiger als üblich? Schwankung der letzten {{ $m['volatility']['window_months'] }} Monate im Verhältnis zur gesamten gespeicherten Zeit: {{ $pairs($m['volatility']['ratio']) }} (Vielfaches).</li>
        <li><strong>{{ $m['dimensions']['currency']['label'] }} (max. {{ $m['dimensions']['currency']['max'] }}):</strong> Hat Ihre Währung (€ bzw. CHF) gegenüber dem US-Dollar in {{ $m['currency']['months'] }} Monaten verloren? Dann wird der Einkauf rechnerisch teurer: Verlust {{ $pairs($m['currency']['loss_pct']) }}. Das ist der einzige Unterschied zwischen Österreich, Deutschland und der Schweiz bei den Preisen.</li>
        <li><strong>{{ $m['dimensions']['supply']['label'] }} (max. {{ $m['dimensions']['supply']['max'] }}) und {{ $m['dimensions']['events']['label'] }} (max. {{ $m['dimensions']['events']['max'] }}):</strong> noch nicht angebunden, daher Datenlücke.</li>
        <li><strong>Einkaufschance</strong> bei einem Rückgang von mindestens {{ str_replace('.', ',', abs($m['opportunity']['z_1m'])) }} üblichen Schwankungen zum Vormonat (oder zu 3 Monaten).</li>
    </ul></div>
