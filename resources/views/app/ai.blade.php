@extends('layouts.app', ['title' => 'KI-Einschätzung'])
@php
    $prio = ['hoch' => ['Hoch', '#C0261E'], 'mittel' => ['Mittel', '#C93400'], 'niedrig' => ['Niedrig', '#6E6E73']];
    $dir = ['besser' => ['↗ Besser', '#248A3D'], 'gleich' => ['→ Gleichbleibend', '#6E6E73'], 'schlechter' => ['↘ Schlechter', '#C0261E'], 'unklar' => ['? Unklar', '#6E6E73']];
    $name = fn ($k) => $names[$k] ?? null;
@endphp
@section('content')
<h1 class="page">KI-Einschätzung</h1>
<p class="sub"><strong>KI-generiert, nicht Teil des Scores.</strong> Jede Aussage wird im Code gegen die vorliegenden Daten bzw. echte Suchtreffer geprüft. Wo der Beleg fehlt, wird sie nicht gezeigt.</p>
@if (\App\Support\Market::current() !== 'AT')
    <div class="panel" style="margin-bottom:18px"><span class="note">Die KI-Einschätzungen beziehen sich bisher auf die allgemeine Lage der Lieferketten (Herkunftsregionen, Wetter, Ereignisse) und sind noch nicht auf den Markt {{ \App\Support\Market::profile()['name'] }} zugeschnitten.</span></div>
@endif

@foreach ($groups as $g)
    <h2 class="sec">{{ $g['name'] }}</h2>
    <div class="ai-grid">
    @foreach ($g['functions'] as $fn => $run)
        <article class="ai-card">
            <h3>{{ ['achtung' => 'Achtung', 'ausblick' => 'Ausblick', 'nachrichten' => 'Nachrichten'][$fn] }}</h3>
            @if (! $run)
                <p class="empty">Noch keine Einschätzung vorhanden.</p>
            @else
                <div class="stand">Stand {{ $run->started_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</div>

                @if ($fn === 'ausblick' && ! empty($run->meta['summary']))
                    <p class="lead2">{{ $run->meta['summary'] }}</p>
                @endif

                @forelse ($run->items ?? [] as $it)
                    <div class="ai-item">
                        @if ($fn === 'achtung')
                            <div class="t">{{ $it['title'] ?? '' }}
                                @if (! empty($it['priority']) && isset($prio[$it['priority']]))<span class="chip" style="background:{{ $prio[$it['priority']][1] }}18;color:{{ $prio[$it['priority']][1] }};margin-left:6px">{{ $prio[$it['priority']][0] }}</span>@endif</div>
                            <p>{{ $it['text'] ?? '' }}</p>
                            @if (! empty($it['product']))<div class="src">Sorte: <a class="l" href="{{ route('app.product', $it['product']) }}">{{ $name($it['product']) ?? $it['product'] }}</a></div>@endif
                        @elseif ($fn === 'ausblick')
                            <div class="t">{{ $it['horizon'] ?? '' }}
                                @if (! empty($it['direction']) && isset($dir[$it['direction']]))<span class="chip" style="background:{{ $dir[$it['direction']][1] }}18;color:{{ $dir[$it['direction']][1] }};margin-left:6px">{{ $dir[$it['direction']][0] }}</span>@endif</div>
                            <p>{{ $it['text'] ?? '' }}</p>
                        @else
                            <div class="t">{{ $it['title'] ?? '' }}</div>
                            <p>{{ $it['summary'] ?? '' }}</p>
                            @if (! empty($it['relevance']))<p class="src">Warum relevant: {{ $it['relevance'] }}</p>@endif
                            <div class="src">@if (! empty($it['url']))<a class="l" href="{{ $it['url'] }}" target="_blank" rel="noopener noreferrer">Quelle öffnen</a>@endif{{ ! empty($it['published']) ? ' · '.$it['published'] : '' }}</div>
                        @endif

                        @if (! empty($it['evidence']))
                            <details class="proof"><summary>Beleg anzeigen</summary>
                                @foreach ($it['evidence'] as $e)<div>„{{ $e['quote'] ?? '' }}“ <span>(aus unseren Daten)</span></div>@endforeach
                            </details>
                        @endif
                    </div>
                @empty
                    <p class="empty">Nichts Auffälliges mit Beleg.</p>
                @endforelse

                @if ($fn === 'ausblick' && ! empty($run->meta['uncertainty']))<p class="src" style="margin-top:10px">Was unsicher bleibt: {{ $run->meta['uncertainty'] }}</p>@endif
            @endif
        </article>
    @endforeach
    </div>
@endforeach
@endsection
