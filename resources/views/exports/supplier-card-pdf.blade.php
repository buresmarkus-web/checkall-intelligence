<!doctype html>
<html lang="de"><head><meta charset="utf-8"><title>Lieferant {{ $supplier->name }}</title>
<style>
@page { margin: 20mm 16mm 18mm 16mm; }
body { font-family: DejaVu Sans, sans-serif; color: #1D1D1F; font-size: 9.5px; }
h1 { font-size: 20px; margin: 0 0 2px; letter-spacing: -.02em; }
h2 { font-size: 12px; margin: 16px 0 4px; }
.meta { color: #6E6E73; font-size: 8.5px; margin: 0 0 10px; }
table.t { width: 100%; border-collapse: collapse; margin-top: 4px; }
.t th { text-align: left; color: #6E6E73; font-size: 7.5px; text-transform: uppercase; padding: 5px; border-bottom: 1px solid #D2D2D7; }
.t td { padding: 5px; border-bottom: 1px solid #EDEDF0; vertical-align: top; }
.foot { margin-top: 14px; padding-top: 8px; border-top: 1px solid #D2D2D7; color: #6E6E73; font-size: 7.5px; line-height: 1.5; }
</style></head><body>
@php
    use App\Modules\FreshRadar\Risk\Labels;
    use App\Modules\SupplierRadar\Services\SupplierDocs;
    $types = config('supplier.documents.types');
@endphp
<table width="100%" style="margin-bottom:10px"><tr>
    <td style="vertical-align:middle"><span style="display:inline-block;background:#0071E3;color:#fff;border-radius:5px;width:18px;height:18px;line-height:18px;text-align:center;font-weight:bold;font-size:12px">&#10003;</span>
        <span style="font-size:13px;font-weight:bold;margin-left:4px">CHECKALL Intelligence</span></td>
    <td style="text-align:right;color:#6E6E73;font-size:8px">checkall.at</td>
</tr></table>
<h1>{{ $supplier->name }}</h1>
<p class="meta">{{ $row['country_name'] ?? '' }}@if ($supplier->place) · {{ $supplier->place }}@endif @if ($row && $row['what']) · {{ $row['what'] }}@endif · Stand der Lagedaten {{ $asof ? $asof->timezone('Europe/Vienna')->format('d.m.Y H:i') : 'nicht abgerufen' }} · Methodik {{ $version }}</p>
<h2>Lage am Standort (öffentliche Daten)</h2>
@if ($row)
<p><b style="color:{{ Labels::LEVEL_COLOR[$row['level']] }}">{{ Labels::LEVEL[$row['level']] }}</b> · Handlung: {{ Labels::URGENCY[$row['urgency']] }}<br>@foreach ($row['adjustments'] ?? [] as $adj)<span style="color:#6E6E73">{{ $adj }}</span><br>@endforeach
{{ $row['level'] === 'unclear' ? 'Datenlücke: zu wenig Daten – keine Entwarnung.' : (implode(' · ', $row['reasons']) ?: 'Keine Auffälligkeit.') }}@if ($row['gaps'])<br><span style="color:#6E6E73">Ohne Daten: {{ implode('; ', array_map(fn ($g) => explode(' – ', $g)[0], $row['gaps'])) }}</span>@endif</p>
@endif
<h2>Nachweise (Angaben des Nutzers, nicht geprüft)</h2>
<table class="t"><thead><tr><th>Art</th><th>Aussteller</th><th>Nummer</th><th>Gültig bis</th><th>Status</th><th>Notiz</th></tr></thead><tbody>
@forelse ($docs as $d)
    @php($m = $d['model'])
    <tr><td><b>{{ $types[$m->type] ?? $m->type }}</b></td><td>{{ $m->issuer ?: '–' }}</td><td>{{ $m->reference ?: '–' }}</td><td>{{ $m->valid_until->format('d.m.Y') }}</td><td style="color:{{ SupplierDocs::COLOR[$d['status']['key']] }};font-weight:bold">{{ SupplierDocs::LABEL[$d['status']['key']] }}</td><td>{{ $m->note }}</td></tr>
@empty
    <tr><td colspan="6" style="color:#6E6E73">Noch nicht erfasst.</td></tr>
@endforelse
</tbody></table>
@if ($supplier->note)<h2>Notiz</h2><p>{{ $supplier->note }}</p>@endif
<div class="foot">
    <b style="color:#1D1D1F">Keine erfundenen Zahlen.</b> {{ $honesty }}<br>
    <b style="color:#1D1D1F">Methodik {{ $version }}:</b> @foreach ($methodLines as $m2){{ $m2 }} @endforeach<br>
    {{ $sources }} Nachweise: Eingaben des Nutzers, nicht geprüft, ohne Einfluss auf die Lage.<br>
    Erstellt am {{ $created->format('d.m.Y H:i') }} von {{ $user }} · CHECKALL Intelligence · checkall.at
</div>
</body></html>
