@php($c = \App\Modules\FreshRadar\Risk\Labels::LEVEL_COLOR[$level] ?? '#6E6E73')
<span class="chip" style="background:{{ $c }}18;color:{{ $c }}">{{ __(\App\Modules\FreshRadar\Risk\Labels::LEVEL[$level] ?? 'Nicht berechnet') }}</span>
