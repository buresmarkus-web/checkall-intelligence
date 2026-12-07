@extends('layouts.app', ['title' => 'Konto'])
@section('content')
<h1 class="page">Konto</h1>
<p class="sub">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
@if (session('status'))<div class="panel" style="color:#1C6B30">{{ session('status') }}</div>@endif
<h2 class="sec">Passwort ändern</h2>
<form method="post" action="{{ route('app.account.password') }}" class="panel formgrid" style="max-width:640px">
    @csrf
    <label style="grid-column:1/-1">Aktuelles Passwort<input type="password" name="current_password" required autocomplete="current-password" style="display:block;width:100%;margin-top:6px;font:inherit;padding:11px 14px;border:0;border-radius:14px;background:#EDEDF0"></label>
    <label>Neues Passwort (mind. 10 Zeichen)<input type="password" name="password" required minlength="10" autocomplete="new-password" style="display:block;width:100%;margin-top:6px;font:inherit;padding:11px 14px;border:0;border-radius:14px;background:#EDEDF0"></label>
    <label>Neues Passwort wiederholen<input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" style="display:block;width:100%;margin-top:6px;font:inherit;padding:11px 14px;border:0;border-radius:14px;background:#EDEDF0"></label>
    @if ($errors->any())<div class="err" style="grid-column:1/-1">{{ $errors->first() }}</div>@endif
    <div><button class="btn" type="submit">Passwort speichern</button></div>
</form>
@endsection
