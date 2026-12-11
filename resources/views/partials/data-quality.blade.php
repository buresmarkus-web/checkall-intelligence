{{-- $findings: Liste aus DataQuality::forUser (nur die gewünschte Art) --}}
@if ($findings)
@php($fix = count(array_filter($findings, fn ($f) => $f['severity'] === 'fix')))
<h2 class="sec">Bitte prüfen <span class="note" style="font-weight:400;font-size:15px">· {{ count($findings) }} {{ count($findings) === 1 ? 'Hinweis' : 'Hinweise' }}</span></h2>
<div class="panel" style="border-left:4px solid {{ $fix ? '#C0261E' : '#B25E00' }}">
    <p style="margin:0 0 10px">Bei einigen Ihrer Einträge passt etwas nicht oder fehlt. @if ($fix)Bei den rot markierten kann die Lage nicht richtig bewertet werden. @endif Mit „Bearbeiten“ können Sie es direkt korrigieren.</p>
    @foreach ($findings as $f)
        <div style="padding:8px 0;{{ ! $loop->first ? 'border-top:1px solid var(--line2)' : '' }}">
            <strong>{{ $f['subject'] }}</strong> <span class="chip" style="background:{{ $f['severity'] === 'fix' ? '#C0261E' : '#B25E00' }}18;color:{{ $f['severity'] === 'fix' ? '#C0261E' : '#B25E00' }}">{{ $f['severity'] === 'fix' ? 'Korrigieren' : 'Hinweis' }}</span><br>
            <span class="note" style="color:var(--text)">{{ $f['message'] }}</span> <a href="{{ $f['url'] }}" style="color:var(--accent);margin-left:6px">Bearbeiten ›</a>
        </div>
    @endforeach
</div>
@endif
