@extends('layouts.app', ['title' => 'Regionen'])
@php use App\Modules\FreshRadar\Risk\Labels; @endphp
@section('content')
<h1 class="page">Regionen</h1>
<p class="sub">Aus welchen Ländern kommt die Ware gerade – und wie viele Sorten hängen daran? Ein <strong>Klumpen</strong> entsteht, wenn viele Sorten aus demselben Land kommen: Ein Ausfall träfe sie alle zugleich.</p>
<p class="note">Zählt die aktuell aktive Herkunft je Sorte (heimische Saisonware oder Import){{ $at ? ' · Stand '.\Illuminate\Support\Carbon::parse($at)->timezone('Europe/Vienna')->format('d.m.Y H:i') : '' }}. Klumpen ab {{ $countries[0]['min'] ?? config('freshradar_methodik.regions.cluster_min_products') }} Sorten je Land (Startwert).</p>

@forelse ($countries as $c)
    @php($col = Labels::LEVEL_COLOR[$c['worst']])
    <section class="panel">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:baseline">
            <h2 style="font-size:26px">{{ $c['flag'] }} {{ $c['name'] }}</h2>
            <div>
                @if ($c['cluster'])<span class="chip" style="background:#0071E318;color:#0071E3">Klumpen · {{ $c['count'] }} Sorten</span>@else<span class="note">{{ $c['count'] }} {{ $c['count'] === 1 ? 'Sorte' : 'Sorten' }}</span>@endif
                @include('partials.level-chip', ['level' => $c['worst']])
            </div>
        </div>
        <p class="note" style="margin:6px 0 10px">
            Regionen: {{ implode(', ', array_slice($c['regions'], 0, 6)) }}{{ count($c['regions']) > 6 ? ' …' : '' }}
            · davon hohe Wichtigkeit: {{ $c['high_impact'] }}
            @foreach (['critical', 'elevated', 'watch', 'unclear', 'stable'] as $l)@if (! empty($c['levels'][$l])) · {{ __(Labels::LEVEL[$l]) }}: {{ $c['levels'][$l] }}@endif @endforeach
        </p>
        @if ($c['cluster'] && $c['signal'])<p style="margin:0 0 10px"><strong>Achtung:</strong> Bei einem Klumpen gibt es aktuelle Signale – mehrere Sorten sind zugleich betroffen.</p>@endif
        <p style="margin:0 0 10px"><a href="{{ route('app.scenario', ['land' => $c['iso']]) }}" style="color:var(--accent)">Ausfall simulieren: Was wäre, wenn {{ $c['name'] }} ausfällt? ›</a></p>
        <div class="prodchips">
            @foreach ($c['products'] as $x)
                <a href="{{ route('app.product', $x['product']->key) }}" style="color:{{ Labels::LEVEL_COLOR[$x['r']['level'] ?? 'unclear'] }}">{{ $x['product']->name_de }}</a>
            @endforeach
        </div>
    </section>
@empty
    <div class="panel">Noch keine Berechnung vorhanden.</div>
@endforelse
@endsection
