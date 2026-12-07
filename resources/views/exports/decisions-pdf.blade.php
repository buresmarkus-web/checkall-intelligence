<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Entscheidungen – Obst &amp; Gemüse</title>
<style>
@page { margin: 22mm 16mm 18mm 16mm; }
body { font-family: DejaVu Sans, sans-serif; color: #1D1D1F; font-size: 9px; }
h1 { font-size: 20px; margin: 0 0 2px; letter-spacing: -.02em; }
.meta { color: #6E6E73; font-size: 8.5px; margin: 0 0 12px; }
.kpi td { background: #F5F5F7; border: 6px solid #fff; padding: 7px 10px; width: 25%; color: #6E6E73; font-size: 8px; }
.kpi b { display: block; font-size: 17px; color: #1D1D1F; }
table.t { width: 100%; border-collapse: collapse; margin-top: 8px; }
.t th { text-align: left; color: #6E6E73; font-size: 7.5px; text-transform: uppercase; padding: 5px 5px; border-bottom: 1px solid #D2D2D7; }
.t td { padding: 5px 5px; border-bottom: 1px solid #EDEDF0; vertical-align: top; }
.t tr { page-break-inside: avoid; }
.lv { font-weight: bold; }
.foot { margin-top: 14px; padding-top: 8px; border-top: 1px solid #D2D2D7; color: #6E6E73; font-size: 7.5px; line-height: 1.5; }
</style></head><body>
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $colors = Labels::LEVEL_COLOR;
@endphp
<h1>Entscheidungen – Obst &amp; Gemüse</h1>
<p class="meta">Sicht: {{ $roleLabel }} · Stand {{ $at ? $at->format('d.m.Y H:i') : 'nicht berechnet' }} · Methodik {{ $method }} · CHECKALL Intelligence</p>

<table class="kpi" width="100%"><tr>
    @foreach (['now' => 'Sofort prüfen', 'high' => 'Hohe Aufmerksamkeit', 'watch' => 'Beobachten', 'data' => 'Datenlage prüfen'] as $k => $label)
        <td><b>{{ $counts[$k] ?? 0 }}</b>{{ $label }}</td>
    @endforeach
</tr></table>

@if (empty($lines))
    <p>Für diese Sicht liegen keine Berechnungen vor.</p>
@else
<table class="t">
    <thead><tr><th>Sorte</th><th>Lage</th><th>Handlung</th><th>Wichtigkeit</th><th>Herkunft jetzt</th><th>Stärkster Treiber</th><th>Lücken</th></tr></thead>
    <tbody>
    @foreach ($lines as $l)
        <tr>
            <td><b>{{ $l['name'] }}</b>@if ($l['family'])<br><span style="color:#6E6E73">{{ $l['family'] }}</span>@endif</td>
            <td class="lv" style="color:{{ $colors[$l['level']] ?? '#6E6E73' }}">{{ $l['level_label'] }}@if ($l['score'] !== null) <span style="font-weight:normal;color:#6E6E73">({{ round($l['score']) }})</span>@endif</td>
            <td>{{ $l['urgency_label'] }}</td>
            <td>{{ $l['impact'] ?? '–' }}</td>
            <td>{{ $l['region'] ? $l['region'].($l['country'] ? ' ('.$l['country'].')' : '') : '–' }}</td>
            <td>{{ $l['driver'] ?? '–' }}</td>
            <td>{{ $l['gaps'] ? implode('; ', $l['gaps']) : '–' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<div class="foot">
    Jede Zahl mit Quelle und Stand: MeteoAlarm, GDACS, Eurostat, EZB u. a. (Stand je Quelle siehe Datenquellen in der Anwendung). Fehlende Daten sind als „Datenlücke“ gekennzeichnet, nie als 0. KI-Hinweise sind nicht Teil dieser Bewertung.<br>
    Erstellt am {{ $created->format('d.m.Y H:i') }} von {{ $user }} · checkall.at
</div>
</body></html>
