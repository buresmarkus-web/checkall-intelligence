{{-- $findings: Liste aus DataQuality::forUser (nur die gewünschte Art). Je Eintrag EINE Zeile mit allen Meldungen. --}}
@if ($findings)
@php
    $groups = [];
    foreach ($findings as $f) {
        $k = $f['kind'].':'.$f['id'];
        $groups[$k] ??= ['subject' => $f['subject'], 'url' => $f['url'], 'fix' => false, 'msgs' => []];
        $groups[$k]['fix'] = $groups[$k]['fix'] || $f['severity'] === 'fix';
        $groups[$k]['msgs'][] = $f['message'];
    }
    $anyFix = count(array_filter($groups, fn ($g) => $g['fix']));
@endphp
<h2 class="sec">Bitte prüfen <span class="note" style="font-weight:400;font-size:15px">· {{ count($groups) }} {{ count($groups) === 1 ? 'Eintrag' : 'Einträge' }}</span></h2>
<div class="panel" style="border-left:4px solid {{ $anyFix ? '#C0261E' : '#B25E00' }}">
    <p style="margin:0 0 10px">Bei einigen Ihrer Einträge passt etwas nicht oder fehlt.@if ($anyFix) Bei den rot markierten kann die Lage nicht richtig bewertet werden.@endif Mit „Bearbeiten“ korrigieren Sie es direkt.</p>
    @foreach ($groups as $g)
        <div style="padding:10px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
            <div style="display:flex;justify-content:space-between;gap:12px;align-items:baseline;flex-wrap:wrap">
                <span><strong>{{ $g['subject'] }}</strong> <span class="chip" style="background:{{ $g['fix'] ? '#C0261E' : '#B25E00' }}18;color:{{ $g['fix'] ? '#C0261E' : '#B25E00' }}">{{ $g['fix'] ? 'Korrigieren' : 'Hinweis' }}</span></span>
                <a href="{{ $g['url'] }}" class="rowlink" style="color:var(--accent)">Bearbeiten ›</a>
            </div>
            @foreach ($g['msgs'] as $m)<div class="note" style="color:var(--text);margin-top:3px">{{ $m }}</div>@endforeach
        </div>
    @endforeach
</div>
@endif
