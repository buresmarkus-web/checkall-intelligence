<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Gesperrte Konten verlieren sofort den Zugang, auch mit laufender Sitzung. */
class ActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && ! Auth::user()->active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
