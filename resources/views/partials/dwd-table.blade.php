{{-- Amtliche Wetterwarnungen Deutschland je Bundesland (DWD). $dwd = DwdBoard::states() | null --}}
@php($col = [0 => '#6E6E73', 1 => '#B38600', 2 => '#C93400', 3 => '#C0261E', 4 => '#8E1A14'])
<h2 class="sec">Wetterwarnungen Deutschland nach Bundesland</h2>
<div class="panel">
@if ($dwd === null)
    <p style="margin:0"><strong>Datenlücke</strong> – die amtlichen Wetterwarnungen des Deutschen Wetterdienstes liegen gerade nicht vor. Das ist keine Entwarnung.</p>
@else
    <div class="en-scroll"><table class="en-table">
        <thead><tr><th>Bundesland</th><th>Höchste Stufe</th><th>Wetter</th></tr></thead>
        <tbody>
        @foreach ($dwd['states'] as $s)
            <tr><td><strong>{{ $s['state'] }}</strong></td>
                <td><span class="chip" style="background:{{ $col[$s['level']] }}18;color:{{ $col[$s['level']] }}">{{ \App\Modules\FreshRadar\Services\DwdBoard::LEVEL[$s['level']] }}</span></td>
                <td class="note">{{ $s['events'] ? implode(', ', $s['events']) : '–' }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
    <p class="note" style="margin:10px 0 0">Stand {{ $dwd['fetched']->timezone('Europe/Vienna')->format('d.m.Y H:i') }}. Gezeigt werden Warnungen, die gerade gelten oder in den nächsten 24 Stunden beginnen. Quelle: Deutscher Wetterdienst.</p>
@endif
</div>
