{{-- $news: null (Datenlücke) oder ['count','items','asof'] aus SupplierNews --}}
<div class="panel">
    <p style="margin:0 0 6px"><strong>Meldungen der letzten Tage</strong> <span class="note">· Streik, Brand, Unfall, Überschwemmung, Insolvenz – Schlagzeilen, die {{ $countryName }} nennen</span></p>
    @if ($news === null)
        <p style="margin:0"><strong>Datenlücke</strong> – die Nachrichtenquelle wurde zuletzt nicht abgerufen. Das heißt nicht, dass es keine Meldungen gibt.</p>
    @elseif ($news['count'] === 0)
        <p style="margin:0">Keine passenden Schlagzeilen in den letzten 3 Tagen gefunden (Stand {{ $news['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}). Die Quelle erfasst nicht alles – das ist keine Entwarnung.</p>
    @else
        @foreach ($news['items'] as $n)
            <p style="margin:0 0 6px"><a href="{{ $n['url'] }}" target="_blank" rel="noopener noreferrer nofollow" style="color:var(--accent)">{{ $n['title'] }}</a>
                <span class="note">· {{ $n['domain'] }}@if (! empty($n['date'])) · {{ \Illuminate\Support\Carbon::parse($n['date'])->timezone('Europe/Vienna')->format('d.m.Y') }}@endif @if (! empty($n['lang'])) · {{ $n['lang'] }}@endif</span></p>
        @endforeach
        <p class="note" style="margin:6px 0 0">Stand {{ $news['asof']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}.</p>
    @endif
    <p class="note" style="margin:8px 0 0">Nur Hinweise, ungeprüft: Die Schlagzeilen stammen aus Nachrichtenmedien und sagen nicht, ob Ihr Lieferant betroffen ist. Sie beeinflussen die Lage-Stufe nicht. Quelle: <a href="https://www.gdeltproject.org/" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">The GDELT Project</a>.</p>
</div>
