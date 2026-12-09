<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Lage Logistik</title>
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
<h1>Lage Logistik <span style="font-size:11px;color:#6E6E73">Beta</span></h1>
<p class="meta">Markt: {{ $marketName }} · Stand {{ $at ? $at->format('d.m.Y H:i') : 'nicht berechnet' }} · Methodik {{ $version }}</p>

<h2>Lage je Verkehrsträger</h2>
<table class="t"><thead><tr><th>Verkehrsträger</th><th>Lage</th><th>Handlung</th><th>Begründung und Lücken</th></tr></thead><tbody>
@foreach ($lage['modes'] as $r)
    @php($gaps = collect($r['dimensions'])->filter(fn ($x) => $x['score'] === null)->map(fn ($x) => $x['label'].': '.preg_replace('/^Datenlücke: /', '', $x['text'])))
    <tr><td><b>{{ $r['name'] }}</b></td>
        <td style="font-weight:bold;color:{{ Labels::LEVEL_COLOR[$r['level']] }}">{{ Labels::LEVEL[$r['level']] }}</td>
        <td>{{ Labels::URGENCY[$r['urgency']] }}</td>
        <td>{{ $r['headline'] }}@if ($gaps->isNotEmpty())<br><span style="color:#6E6E73">Datenlücken: {{ $gaps->implode('; ') }}</span>@endif</td></tr>
@endforeach
</tbody></table>

@if ($routes)
<h2>Meine Strecken</h2>
<table class="t"><thead><tr><th>Strecke</th><th>Verkehrsträger</th><th>Lage</th><th>Handlung</th><th>Warum</th></tr></thead><tbody>
@foreach ($routes as $r)
    <tr><td><b>{{ $r['name'] }}</b></td><td>{{ $r['mode_name'] }}</td>
        <td style="font-weight:bold;color:{{ Labels::LEVEL_COLOR[$r['level']] }}">{{ Labels::LEVEL[$r['level']] }}</td><td>{{ Labels::URGENCY[$r['urgency']] }}</td>
        <td>{{ implode(' · ', $r['reasons']) ?: 'Keine Auffälligkeit' }}@if ($r['gaps'])<br><span style="color:#6E6E73">Ohne Daten: {{ implode(', ', $r['gaps']) }}</span>@endif</td></tr>
@endforeach
</tbody></table>
@endif

<h2>Treibstoff</h2>
<table class="t"><thead><tr><th>Kennzahl</th><th>Aktuell</th><th>Veränderung</th></tr></thead><tbody>
@foreach ($figures as $f)
    <tr><td><b>{{ $f['name'] }}</b></td>
    @if ($f['value'] === null)
        <td colspan="2" style="color:#6E6E73"><b>Datenlücke</b></td>
    @else
        <td><b>{{ $fmt($f['value']) }}</b> {{ $f['unit'] }}</td><td>{{ $chg($f['prev']) }}@if ($f['prev'] !== null) <span style="color:#6E6E73">({{ $f['prev_label'] }})</span>@endif</td>
    @endif
    </tr>
@endforeach
</tbody></table>

<div class="foot">
    <b style="color:#1D1D1F">Keine erfundenen Zahlen.</b> {{ $honesty }}<br>
    <b style="color:#1D1D1F">Methodik {{ $version }}:</b> @foreach ($methodLines as $m){{ $m }} @endforeach<br>
    {{ $sources }}<br>
    Erstellt am {{ $created->format('d.m.Y H:i') }} von {{ $user }} · CHECKALL Intelligence · checkall.at
</div>
</body></html>
