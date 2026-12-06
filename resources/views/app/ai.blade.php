@extends('layouts.app', ['title' => 'KI-Einschätzung'])
@section('content')
<h1 class="page">KI-Einschätzung</h1>
<p class="sub"><strong>KI-generiert und nicht Teil des Scores.</strong> Jede Aussage ist im Code gegen die vorliegenden Daten bzw. echte Suchtreffer geprüft; ohne Beleg wird sie verworfen.</p>
@foreach ($groups as $g)
    <h2 style="margin:32px 0 12px">{{ $g['name'] }}</h2>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr))">
    @foreach ($g['functions'] as $fn => $run)
        <div class="panel" style="margin:0">
            <strong>{{ config('freshradar_ki.functions')[$fn]['label'] }}</strong>
            @if ($run)
                <div class="note">Stand {{ $run->started_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</div>
                @if ($fn === 'ausblick' && ! empty($run->meta['summary']))
                    <p>{{ $run->meta['summary'] }}</p>
                    @if (! empty($run->meta['uncertainty']))<p class="note">Unsicherheit: {{ $run->meta['uncertainty'] }}</p>@endif
                @endif
                @forelse ($run->items ?? [] as $it)
                    <div style="margin:10px 0;padding-top:10px;border-top:1px solid #E8E8ED">
                        <div><strong>{{ $it['title'] ?? '' }}</strong>@if (! empty($it['product'])) <span class="note">· {{ $it['product'] }}</span>@endif</div>
                        <div>{{ $it['text'] ?? $it['summary'] ?? '' }}</div>
                        @if (! empty($it['relevance']))<div class="note">Warum relevant: {{ $it['relevance'] }}</div>@endif
                        @foreach ($it['evidence'] ?? [] as $e)<div class="note">Beleg: „{{ $e['quote'] ?? '' }}“</div>@endforeach
                        @if (! empty($it['url']))<div class="note"><a href="{{ $it['url'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--accent)">Quelle öffnen</a>@if (! empty($it['published'])) · {{ $it['published'] }}@endif</div>@endif
                    </div>
                @empty
                    <p class="note">Keine belegte Aussage – nichts Auffälliges.</p>
                @endforelse
            @else
                <p class="note">Noch keine Einschätzung vorhanden.</p>
            @endif
        </div>
    @endforeach
    </div>
@endforeach
@endsection
