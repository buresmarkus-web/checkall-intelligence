@extends('layouts.app', ['title' => 'Lieferanten – Import prüfen'])
@section('content')
@php
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
    $errors_ = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'));
    $warn = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'warning'));
    $take = min(count($r['rows']), $room);
@endphp
<p class="note" style="margin:0 0 6px"><a href="{{ route('supplier.list') }}" style="color:var(--accent)">‹ Meine Lieferanten</a></p>
<h1 class="page">Import prüfen</h1>
<p class="sub">Datei: {{ $file }} – es wurde noch nichts gespeichert.</p>

@if (! empty($r['fatal']))
    <div class="panel"><p style="margin:0 0 10px;color:#C0261E"><strong>Die Datei kann so nicht importiert werden.</strong></p><p style="margin:0">{{ $r['fatal'] }}</p></div>
    <p><a class="btn" href="{{ route('supplier.template', 'xlsx') }}">Excel-Vorlage herunterladen</a>
    <form method="post" action="{{ route('supplier.import.discard') }}" style="display:inline">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="margin-left:10px">Andere Datei wählen</button></form></p>
@else
    <div class="panel">
        <p style="margin:0"><strong style="color:#1C6B30">✓ {{ count($r['rows']) }} {{ count($r['rows']) === 1 ? 'Lieferant' : 'Lieferanten' }} bereit zum Import</strong>
        @if ($warn) · <span style="color:#B25E00">{{ count($warn) }} übersprungen</span>@endif
        @if ($errors_) · <span style="color:#C0261E">{{ count($errors_) }} {{ count($errors_) === 1 ? 'Zeile mit Fehler' : 'Zeilen mit Fehlern' }}</span>@endif
        @if ($r['skipped_examples']) · <span class="note">{{ $r['skipped_examples'] }} Beispielzeile(n) ignoriert</span>@endif</p>
        @if ($r['ignored'])<p class="note" style="margin:8px 0 0">Diese Spalten kennen wir nicht und ignorieren sie: {{ implode(', ', $r['ignored']) }}.</p>@endif
        @if ($take < count($r['rows']))<p style="margin:8px 0 0;color:#B25E00">Es sind höchstens {{ config('supplier.import.max_suppliers') }} Lieferanten möglich; importiert werden die ersten {{ $take }}.</p>@endif
    </div>

    @if ($errors_)
        <h2 class="sec">Das müssen Sie korrigieren</h2>
        <div class="panel"><div class="en-scroll"><table class="en-table">
            <thead><tr><th>Zeile</th><th>Spalte</th><th>Eingetragen</th><th>Problem und was zu tun ist</th></tr></thead><tbody>
            @foreach (array_slice($errors_, 0, 100) as $i)
                <tr><td>{{ $i['row'] }}</td><td>{{ $i['column'] }}</td><td>{{ $i['value'] !== '' ? $i['value'] : '(leer)' }}</td><td>{{ $i['message'] }}</td></tr>
            @endforeach
            </tbody></table></div>
            @if (count($errors_) > 100)<p class="note" style="margin:8px 0 0">… und {{ count($errors_) - 100 }} weitere.</p>@endif
            <p class="note" style="margin:10px 0 0">Zeilen mit Fehlern werden nicht importiert. Korrigieren Sie sie in Ihrer Datei und laden Sie die Datei erneut hoch – bereits importierte Lieferanten werden dann übersprungen, nichts wird doppelt angelegt. Die Zeilennummern entsprechen den Zeilen in Excel.</p></div>
    @endif

    @if ($warn)
        <h2 class="sec">Übersprungen</h2>
        <div class="panel"><div class="en-scroll"><table class="en-table"><tbody>
            @foreach (array_slice($warn, 0, 50) as $i)<tr><td>Zeile {{ $i['row'] }}</td><td>{{ $i['message'] }}</td></tr>@endforeach
        </tbody></table></div>@if (count($warn) > 50)<p class="note" style="margin:8px 0 0">… und {{ count($warn) - 50 }} weitere.</p>@endif</div>
    @endif

    @if ($r['rows'])
        <h2 class="sec">Diese Lieferanten werden importiert</h2>
        <div class="panel"><div class="en-scroll"><table class="en-table">
            <thead><tr><th>Zeile</th><th>Name</th><th>Land</th><th>Ort</th><th>Warengruppe · Produkt</th><th>Wichtigkeit</th><th>Ersatz</th><th>Anteil</th><th>Lager</th></tr></thead><tbody>
            @foreach (array_slice($r['rows'], 0, 50) as $x)
                <tr><td>{{ $x['line'] }}</td><td><strong>{{ $x['name'] }}</strong>@if ($x['note'])<br><span class="note">{{ $x['note'] }}</span>@endif</td><td>{{ $countries[$x['country']] ?? $x['country'] }}</td><td>{{ $x['place'] ?: '–' }}</td><td>{{ \App\Modules\SupplierRadar\Services\SupplierCategories::what($x['category'] ?? null, $x['goods']) ?: '–' }}</td><td>{{ $imp[$x['importance']] }}</td><td>{{ $x['replacement'] ? 'ja' : 'nein' }}</td><td>{{ ($x['share_pct'] ?? null) !== null ? $x['share_pct'].' %' : '–' }}</td><td>{{ ($x['stock_days'] ?? null) !== null ? $x['stock_days'].' Tage' : '–' }}</td></tr>
            @endforeach
            </tbody></table></div>@if (count($r['rows']) > 50)<p class="note" style="margin:8px 0 0">… und {{ count($r['rows']) - 50 }} weitere.</p>@endif</div>
        <form method="post" action="{{ route('supplier.import.confirm') }}" style="margin-top:14px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">@csrf
            <button class="btn" type="submit" @disabled($take === 0)>{{ $take }} {{ $take === 1 ? 'Lieferant' : 'Lieferanten' }} importieren</button></form>
    @elseif ($r['skipped_examples'])
        <div class="panel"><p style="margin:0">In der Datei stehen nur Beispielzeilen. Tragen Sie Ihre Lieferanten ein (Beispielzeilen können Sie löschen) und laden Sie die Datei erneut hoch.</p></div>
    @else
        <div class="panel"><p style="margin:0">Aus dieser Datei kann nichts importiert werden – siehe oben.</p></div>
    @endif
    <form method="post" action="{{ route('supplier.import.discard') }}" style="margin-top:10px">@csrf @method('DELETE')<button class="linkbtn" type="submit">Abbrechen / andere Datei wählen</button></form>
@endif
@endsection
