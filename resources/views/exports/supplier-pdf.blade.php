<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Lage Lieferanten</title>
<style>
@page { margin: 20mm 16mm 18mm 16mm; }
body { font-family: DejaVu Sans, sans-serif; color: #1D1D1F; font-size: 9px; }
h1 { font-size: 20px; margin: 0 0 2px; letter-spacing: -.02em; }
h2 { font-size: 12px; margin: 16px 0 4px; }
.meta { color: #6E6E73; font-size: 8.5px; margin: 0 0 10px; }
table.t { width: 100%; border-collapse: collapse; margin-top: 4px; }
.t th { text-align: left; color: #6E6E73; font-size: 7.5px; text-transform: uppercase; padding: 5px; border-bottom: 1px solid #D2D2D7; }
.t td { padding: 5px; border-bottom: 1px solid #EDEDF0; vertical-align: top; }
.t tr { page-break-inside: avoid; }
.foot { margin-top: 14px; padding-top: 8px; border-top: 1px solid #D2D2D7; color: #6E6E73; font-size: 7.5px; line-height: 1.5; }
</style></head><body>
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $fmt = fn ($v, $d = 1) => number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
    $chg = fn ($p) => $p === null ? '–' : ($p > 0 ? '+' : '').$fmt($p).' %';
@endphp
<table width="100%" style="margin-bottom:10px"><tr>
    <td style="vertical-align:middle"><span style="display:inline-block;background:#0071E3;color:#fff;border-radius:5px;width:18px;height:18px;line-height:18px;text-align:center;font-weight:bold;font-size:12px">&#10003;</span>
        <span style="font-size:13px;font-weight:bold;letter-spacing:-.01em;margin-left:4px">CHECKALL Intelligence</span></td>
    <td style="text-align:right;color:#6E6E73;font-size:8px">checkall.at</td>
</tr></table>
<h1>Lage Lieferanten <span style="font-size:11px;color:#6E6E73">Beta</span></h1>
<p class="meta">Stand der Daten {{ $asof ? $asof->timezone('Europe/Vienna')->format('d.m.Y H:i') : 'nicht abgerufen' }} · Methodik {{ $version }}</p>
<table class="t"><thead><tr><th>Lieferant</th><th>Land</th><th>Lage</th><th>Handlung</th><th>Warum und Lücken</th></tr></thead><tbody>
@forelse ($rows as $r)
    <tr><td><b>{{ $r['name'] }}</b>@if ($r['what'] ?? $r['goods'])<br><span style="color:#6E6E73">{{ $r['what'] ?? $r['goods'] }}</span>@endif</td><td>{{ $r['country_name'] }}@if ($r['place'])<br><span style="color:#6E6E73">{{ $r['place'] }}</span>@endif</td>
        <td style="font-weight:bold;color:{{ Labels::LEVEL_COLOR[$r['level']] }}">{{ Labels::LEVEL[$r['level']] }}</td>
        <td>{{ Labels::URGENCY[$r['urgency']] }}@foreach ($r['adjustments'] ?? [] as $adj)<br><span style="color:#6E6E73">{{ $adj }}</span>@endforeach</td>
        <td>{{ $r['level'] === 'unclear' ? 'Datenlücke: zu wenig Daten – keine Entwarnung.' : (implode(' · ', $r['reasons']) ?: 'Keine Auffälligkeit.') }}@if ($r['gaps'])<br><span style="color:#6E6E73">Ohne Daten: {{ implode('; ', array_map(fn ($g) => explode(' – ', $g)[0], $r['gaps'])) }}</span>@endif</td></tr>
@empty
    <tr><td colspan="5" style="color:#6E6E73">Noch keine Lieferanten eingetragen.</td></tr>
@endforelse
</tbody></table>
<div class="foot">
    <b style="color:#1D1D1F">Keine erfundenen Zahlen.</b> {{ $honesty }}<br>
    <b style="color:#1D1D1F">Methodik {{ $version }}:</b> @foreach ($methodLines as $m){{ $m }} @endforeach<br>
    {{ $sources }}<br>
    Erstellt am {{ $created->format('d.m.Y H:i') }} von {{ $user }} · CHECKALL Intelligence · checkall.at
</div>
</body></html>
