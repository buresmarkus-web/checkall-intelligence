<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\TranslateResponse::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Zu große Datei beim Lieferanten-Import: freundlich zurück statt Fehlerseite (die Sitzung ist an dieser Stelle noch nicht gestartet, daher per Adresse).
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            return $request->is('app/lieferanten/meine/import') ? redirect()->route('supplier.list', ['zu_gross' => 1]) : ($request->is('app/logistik/routen/import') ? redirect()->route('logistics.routes', ['zu_gross' => 1]) : null);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
