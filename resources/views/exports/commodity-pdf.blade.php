<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Lage Rohstoffe</title>
<style>
@page { margin: 18mm 14mm 16mm 14mm; }
body { font-family: DejaVu Sans, sans-serif; color: #1D1D1F; font-size: 8.5px; }
h1 { font-size: 20px; margin: 0 0 2px; letter-spacing: -.02em; }
h2 { font-size: 11.5px; margin: 14px 0 4px; }
.meta { color: #6E6E73; font-size: 8px; margin: 0 0 8px; }
table.t { width: 100%; border-collapse: collapse; margin-top: 3px; }
.t th { text-align: left; color: #6E6E73; font-size: 7px; text-transform: uppercase; padding: 4px; border-bottom: 1px solid #D2D2D7; }
.t td { padding: 3.5px 4px; border-bottom: 1px solid #EDEDF0; vertical-align: top; }
.t tr { page-break-inside: avoid; }
.r { text-align: right; white-space: nowrap; }
.foot { margin-top: 12px; padding-top: 7px; border-top: 1px solid #D2D2D7; color: #6E6E73; font-size: 7px; line-height: 1.5; }
</style></head><body>
@php
    use App\Modules\FreshRadar\Risk\Labels;
    $fmt = fn ($v, $d = 1) => number_format($v, $v == floor($v) ? 0 : $d, ',', '.');
    $chg = fn ($p) => $p === null ? '–' : ($p > 0 ? '+' : '').$fmt($p).' %';
@endphp
<table width="100%" style="margin-bottom:8px"><tr>
    <td style="vertical-align:middle"><span style="display:inline-block;background:#0071E3;color:#fff;border-radius:5px;width:18px;height:18px;line-height:18px;text-align:center;font-weight:bold;font-size:12px">&#10003;</span>
        <span style="font-size:13px;font-weight:bold;letter-spacing:-.01em;margin-left:4px">CHECKALL Intelligence</span></td>
    <td style="text-align:right;color:#6E6E73;font-size:8px">checkall.at</td>
</tr></table>
<h1>Lage Rohstoffe</h1>
<p class="meta">Markt: {{ $marketName }} · Preise in {{ $cur }} · Monatswerte {{ $latest ?? 'nicht verfügbar' }} · Methodik {{ $version }}</p>

<h2>Lage je Gruppe</h2>
<table class="t"><thead><tr><th>Gruppe</th><th>Lage</th><th>Bewertet</th><th>Auffällig</th></tr></thead><tbody>
@foreach ($lage['groups'] as $g)
    <tr><td><b>{{ $g['name'] }}</b></td><td style="font-weight:bold;color:{{ Labels::LEVEL_COLOR[$g['level']] }}">{{ Labels::LEVEL[$g['level']] }}</td><td>{{ $g['rated'] }} von {{ $g['total'] }}</td><td>{{ $g['noteworthy'] ? implode(', ', array_slice($g['noteworthy'], 0, 6)) : '–' }}</td></tr>
@endforeach
</tbody></table>

@if ($mine['rows'])
<h2>Meine Rohstoffe</h2>
<table class="t"><thead><tr><th>Rohstoff</th><th>Lage</th><th>Handlung</th><th class="r">Preis zum Vormonat</th><th class="r">Kostenanteil</th><th class="r">Wirkung auf Ihre Materialkosten</th></tr></thead><tbody>
@foreach ($mine['rows'] as $r)
    <tr><td><b>{{ $r['name'] }}</b></td><td style="font-weight:bold;color:{{ Labels::LEVEL_COLOR[$r['level']] }}">{{ Labels::LEVEL[$r['level']] }}</td><td>{{ Labels::URGENCY[$r['urgency']] }}</td>
        <td class="r">{{ $chg($r['m1']) }}</td><td class="r">{{ $r['share'] !== null ? $fmt($r['share']).' %' : '–' }}</td><td class="r">{{ $r['effect'] !== null ? ($r['effect'] > 0 ? '+' : '').number_format($r['effect'], 2, ',', '.').' %-Pkt.' : '–' }}</td></tr>
@endforeach
@if ($mine['effect_sum'] !== null)<tr><td colspan="4"><b>Zusammen (rechnerisch, nur Rohstoffe mit Kostenanteil)</b></td><td class="r"><b>{{ $fmt($mine['share_sum']) }} %</b></td><td class="r"><b>{{ ($mine['effect_sum'] > 0 ? '+' : '').number_format($mine['effect_sum'], 2, ',', '.') }} %</b></td></tr>@endif
</tbody></table>
@endif

@if ($lage['opportunities'])
<h2>Einkaufschancen</h2>
<ul style="margin:2px 0 0 14px;padding:0">@foreach ($lage['opportunities'] as $o)<li><b>{{ $o['name'] }}:</b> {{ $o['text'] }}</li>@endforeach</ul>
@endif

<h2>Alle Rohstoffe</h2>
<table class="t"><thead><tr><th>Rohstoff</th><th class="r">Preis</th><th class="r">Monat</th><th class="r">3 Monate</th><th class="r">Jahr</th><th>Lage</th><th>Abhängigkeit</th><th>Lücken</th></tr></thead><tbody>
@foreach ($items as $key => $i)
    @php($l = $lage['items'][$key])
    @php($gaps = collect($l['dimensions'])->filter(fn ($x) => $x['score'] === null && ! in_array($x['key'], ['events'], true))->pluck('label')->implode(', '))
    <tr><td><b>{{ $i['name'] }}</b> <span style="color:#6E6E73">{{ $groups[$i['group']] }}</span></td>
    @if ($i['gap'])
        <td colspan="4" style="color:#6E6E73"><b>Datenlücke</b> – {{ $i['reason'] }}</td><td>–</td><td>–</td><td>–</td>
    @else
        <td class="r"><b>{{ $fmt($i['value'], $i['value'] >= 100 ? 0 : 2) }}</b> {{ $unit($i) }}</td><td class="r">{{ $chg($i['m1']) }}</td><td class="r">{{ $chg($i['m3']) }}</td><td class="r">{{ $chg($i['y1']) }}</td>
        <td style="font-weight:bold;color:{{ Labels::LEVEL_COLOR[$l['level']] }}">{{ Labels::LEVEL[$l['level']] }}</td><td>{{ $l['vulnerability']['level'] ? $l['vulnerability']['label'] : '–' }}</td><td style="color:#6E6E73">{{ $l['level'] === 'unclear' ? 'Datenlage zu dünn' : ($gaps ?: '–') }}</td>
    @endif
    </tr>
@endforeach
</tbody></table>
<p class="meta" style="margin-top:4px">Bei allen Rohstoffen noch nicht angebunden (Datenlücke): Ereignisse &amp; Wetter. Unter „Lücken“ stehen nur zusätzliche Lücken.</p>

<div class="foot">
    <b style="color:#1D1D1F">Keine erfundenen Zahlen.</b> {{ $honesty }}<br>
    <b style="color:#1D1D1F">Methodik {{ $version }}:</b> @foreach ($methodLines as $m){{ $m }} @endforeach<br>
    Rohstoffpreise: Weltbank, Commodity Price Data (The Pink Sheet); Wechselkurse: EZB.<br>
    Erstellt am {{ $created->format('d.m.Y H:i') }} von {{ $user }} · CHECKALL Intelligence · checkall.at
</div>
</body></html>
