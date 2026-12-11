@extends('layouts.app', ['title' => 'Logistik – Import prüfen'])
@section('content')
@php
    $imp = ['high' => 'Hoch', 'mid' => 'Mittel', 'low' => 'Niedrig'];
    $errs = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'error'));
    $warn = array_values(array_filter($r['issues'], fn ($i) => $i['severity'] === 'warning'));
    $take = min(count($r['rows']), $room);
@endphp
<p class="note" style="margin:0 0 6px"><a href="{{ route('logistics.routes') }}" style="color:var(--accent)">‹ Meine Routen</a></p>
<h1 class="page">Import prüfen</h1>
<p class="sub">Datei: {{ $file }} – es wurde noch nichts gespeichert.</p>

@if (! empty($r['fatal']))
    <div class="panel"><p style="margin:0 0 10px;color:#C0261E"><strong>Die Datei kann so nicht importiert werden.</strong></p><p style="margin:0">{{ $r['fatal'] }}</p></div>
    <p><a class="btn" href="{{ route('logistics.routes.template', 'xlsx') }}">Excel-Vorlage herunterladen</a>
    <form method="post" action="{{ route('logistics.routes.import.discard') }}" style="display:inline">@csrf @method('DELETE')<button class="linkbtn" type="submit" style="margin-left:10px">Andere Datei wählen</button></form></p>
@else
    <div class="panel">
        <p style="margin:0"><strong style="color:#1C6B30">✓ {{ count($r['rows']) }} {{ count($r['rows']) === 1 ? 'Strecke' : 'Strecken' }} bereit zum Import</strong>
        @if ($warn) · <span style="color:#B25E00">{{ count($warn) }} übersprungen</span>@endif
        @if ($errs) · <span style="color:#C0261E">{{ count($errs) }} {{ count($errs) === 1 ? 'Zeile mit Fehler' : 'Zeilen mit Fehlern' }}</span>@endif
        @if ($r['skipped_examples']) · <span class="note">{{ $r['skipped_examples'] }} Beispielzeile(n) ignoriert</span>@endif</p>
        @if ($r['ignored'])<p class="note" style="margin:8px 0 0">Diese Spalten kennen wir nicht und ignorieren sie: {{ implode(', ', $r['ignored']) }}.</p>@endif
        @if ($take < count($r['rows']))<p style="margin:8px 0 0;color:#B25E00">Es sind höchstens {{ config('logistics.import.max_routes') }} Strecken möglich; importiert werden die ersten {{ $take }}.</p>@endif
    </div>

    @if ($errs)
        <h2 class="sec">Das müssen Sie korrigieren</h2>
        <div class="panel"><div class="en-scroll"><table class="en-table">
            <thead><tr><th>Zeile</th><th>Spalte</th><th>Eingetragen</th><th>Problem und was zu tun ist</th></tr></thead><tbody>
            @foreach (array_slice($errs, 0, 100) as $i)
                <tr><td>{{ $i['row'] }}</td><td>{{ $i['column'] }}</td><td>{{ $i['value'] !== '' ? $i['value'] : '(leer)' }}</td><td>{{ $i['message'] }}</td></tr>
            @endforeach
            </tbody></table></div>
            @if (count($errs) > 100)<p class="note" style="margin:8px 0 0">… und {{ count($errs) - 100 }} weitere.</p>@endif
            <p class="note" style="margin:10px 0 0">Zeilen mit Fehlern werden nicht importiert. Korrigieren Sie sie in Ihrer Datei und laden Sie die Datei erneut hoch – bereits importierte Strecken werden dann übersprungen, nichts wird doppelt angelegt. Die Zeilennummern entsprechen den Zeilen in Excel.</p></div>
    @endif

    @if ($warn)
        <h2 class="sec">Übersprungen</h2>
        <div class="panel"><div class="en-scroll"><table class="en-table"><tbody>
            @foreach (array_slice($warn, 0, 50) as $i)<tr><td>Zeile {{ $i['row'] }}</td><td>{{ $i['message'] }}</td></tr>@endforeach
        </tbody></table></div>@if (count($warn) > 50)<p class="note" style="margin:8px 0 0">… und {{ count($warn) - 50 }} weitere.</p>@endif</div>
    @endif

    @if ($r['rows'])
        <h2 class="sec">Diese Strecken werden importiert</h2>
        <div class="panel"><div class="en-scroll"><table class="en-table">
            <thead><tr><th>Zeile</th><th>Name</th><th>Von → Nach</th><th>Verkehrsträger</th><th>Stationen</th><th>Wichtigkeit</th></tr></thead><tbody>
            @foreach (array_slice($r['rows'], 0, 50) as $x)
                <tr><td>{{ $x['line'] }}</td><td><strong>{{ $x['name'] }}</strong></td><td>{{ \App\Modules\LogisticsRadar\Services\LogisticsRouteImport::compose(['from' => [$x['from_country'], $x['from_place']], 'to' => [$x['to_country'], $x['to_place']]]) }}</td><td>{{ $modes[$x['mode']]['name'] }}</td><td>{{ $x['nodes'] ? implode(', ', array_map(fn ($k) => $nodeNames[$k] ?? $k, $x['nodes'])) : '– (nur Verkehrsträger)' }}</td><td>{{ $imp[$x['importance']] }}</td></tr>
            @endforeach
            </tbody></table></div>@if (count($r['rows']) > 50)<p class="note" style="margin:8px 0 0">… und {{ count($r['rows']) - 50 }} weitere.</p>@endif</div>
        <form method="post" action="{{ route('logistics.routes.import.confirm') }}" style="margin-top:14px">@csrf
            <button class="btn" type="submit" @disabled($take === 0)>{{ $take }} {{ $take === 1 ? 'Strecke' : 'Strecken' }} importieren</button></form>
    @elseif ($r['skipped_examples'])
        <div class="panel"><p style="margin:0">In der Datei stehen nur Beispielzeilen. Tragen Sie Ihre Strecken ein (Beispielzeilen können Sie löschen) und laden Sie die Datei erneut hoch.</p></div>
    @else
        <div class="panel"><p style="margin:0">Aus dieser Datei kann nichts importiert werden – siehe oben.</p></div>
    @endif
    <form method="post" action="{{ route('logistics.routes.import.discard') }}" style="margin-top:10px">@csrf @method('DELETE')<button class="linkbtn" type="submit">Abbrechen / andere Datei wählen</button></form>
@endif
@endsection
