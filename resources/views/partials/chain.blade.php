@php
    // Einordnung der vorhandenen Signale entlang der Lieferkette (keine eigene Messung): Herkunft/Feld → Transport → Lager → Handel.
    $stages = [
        ['Feld & Herkunft', ['weather', 'events', 'import']],
        ['Transport', ['logistics']],
        ['Lager & Qualität', ['quality']],
        ['Preis & Handel', ['prices']],
    ];
    $dims = collect($r['dimensions'] ?? [])->keyBy('key');
    $col = fn ($s) => $s === null ? '#C7C7CC' : ($s >= .75 ? '#C0261E' : ($s >= .5 ? '#C93400' : ($s >= .25 ? '#B38600' : '#248A3D')));
@endphp
<div class="chain" role="list" aria-label="Lieferkette">
@foreach ($stages as $i => [$title, $keys])
    @php
        $ds = collect($keys)->map(fn ($k) => $dims[$k] ?? null)->filter();
        $known = $ds->filter(fn ($d) => $d['share'] !== null);
        $worst = $known->sortByDesc('share')->first();
        $c = $col($worst['share'] ?? null);
        $gaps = $ds->filter(fn ($d) => $d['share'] === null)->pluck('label');
    @endphp
    <div class="stage" role="listitem" style="border-top-color:{{ $c }}">
        <small>{{ $i + 1 }} · {{ $title }}</small>
        <b style="color:{{ $c }}">@if ($worst){{ $worst['share'] >= .75 ? 'Hoch' : ($worst['share'] >= .5 ? 'Erhöht' : ($worst['share'] >= .25 ? 'Leicht' : 'Ruhig')) }}@else Datenlücke @endif</b>
        <span>@if ($worst){{ $worst['label'] }}@endif @if ($gaps->isNotEmpty())<em>{{ $worst ? 'Lücke: ' : '' }}{{ $gaps->implode(', ') }}</em>@endif</span>
    </div>
@endforeach
</div>
<p class="note" style="margin:6px 0 0">Einordnung der Signale auf die Stufen der Lieferkette – kein eigener Messwert. Je Stufe zählt das stärkste belegte Signal.</p>
