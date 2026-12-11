<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Sorgfaltspflichten</title>
<style>
@page { margin: 18mm 14mm 16mm 14mm; }
body { font-family: DejaVu Sans, sans-serif; color: #1D1D1F; font-size: 8.5px; }
h1 { font-size: 18px; margin: 0 0 2px; }
.meta { color: #6E6E73; font-size: 8px; margin: 0 0 8px; }
.box { background: #F5F5F7; padding: 6px 8px; margin: 6px 0; font-size: 8px; line-height: 1.5; }
table.t { width: 100%; border-collapse: collapse; margin-top: 6px; }
.t th { text-align: left; color: #6E6E73; font-size: 7px; text-transform: uppercase; padding: 4px; border-bottom: 1px solid #D2D2D7; }
.t td { padding: 4px; border-bottom: 1px solid #EDEDF0; vertical-align: top; }
.t tr { page-break-inside: avoid; }
.foot { margin-top: 10px; color: #6E6E73; font-size: 7px; line-height: 1.5; }
</style></head><body>
@php
    use App\Modules\FreshRadar\Risk\Labels;
    use App\Modules\SupplierRadar\Services\SupplierDiligence;
    use App\Modules\SupplierRadar\Services\SupplierDocs;
@endphp
<h1>✓ CHECKALL Intelligence – Sorgfaltspflichten</h1>
<p class="meta">Länderrisiko und Nachweise je Lieferant · Methodik {{ $version }} · Erstellt am {{ $created->format('d.m.Y H:i') }} von {{ $user }}</p>
<div class="box"><b>Keine Rechtsberatung.</b> {{ $disclaimer }}<br>{{ $limits }}</div>
<table class="t"><thead><tr><th>Lieferant</th><th>Land / Länderrisiko</th>@foreach ($types as $t)<th>{{ $labels[$t] }}</th>@endforeach<th>Fehlt</th></tr></thead><tbody>
@forelse ($rows as $r)
    <tr><td><b>{{ $r['name'] }}</b></td>
        <td>{{ $r['country_name'] }}: <b style="color:{{ Labels::LEVEL_COLOR[$r['level']] }}">{{ Labels::LEVEL[$r['level']] }}</b><br><span style="color:#6E6E73">{{ SupplierDiligence::levelText($r) }}</span></td>
        @foreach ($types as $t)@php($c = $r['cells'][$t])<td style="color:{{ SupplierDocs::COLOR[$c['key']] }}">{{ SupplierDiligence::cellLabel($c) }}</td>@endforeach
        <td>{{ $r['missing'] }} von {{ count($types) }}</td></tr>
@empty
    <tr><td colspan="{{ count($types) + 3 }}" style="color:#6E6E73">Noch keine Lieferanten eingetragen.</td></tr>
@endforelse
</tbody></table>
<div class="foot">Länderdaten: Auswärtiges Amt, Weltbank, EU-Sanktionsliste, GDACS, USGS, nationale Wetterdienste – jeweils mit Stand in der Anwendung. Keine erfundenen Zahlen: Fehlt eine Datenquelle, steht „Datenlücke“. CHECKALL Intelligence · checkall.at</div>
</body></html>
