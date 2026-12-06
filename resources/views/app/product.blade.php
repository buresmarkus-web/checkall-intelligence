@extends('layouts.app', ['title' => $product->name_de])
@section('content')
<a class="back" href="{{ route('app.overview') }}">‹ Obst &amp; Gemüse</a>
<h1 class="page" style="margin-top:12px">{{ trim(($product->icon ?? '').' '.$product->name_de) }}</h1>
<p class="sub">{{ $product->family }}</p>
@if ($r)
    @include('filament.pages.partials.freshradar-detail', ['r' => $r, 'product' => $product, 'at' => $at, 'reference' => $reference])
@else
    <div class="panel">Für diese Sorte liegt noch keine Berechnung vor.</div>
@endif
@endsection
