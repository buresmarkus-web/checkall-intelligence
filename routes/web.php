<?php

use App\Http\Controllers\Portal\AppController;
use App\Http\Controllers\Portal\LoginController;
use App\Http\Middleware\ActiveUser;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portal')->name('portal');
Route::get('/cron/run', \App\Http\Controllers\CronController::class)->middleware('throttle:20,1')->name('cron');
Route::get('/status', \App\Http\Controllers\StatusController::class)->name('status');

Route::get('/anmelden', [LoginController::class, 'show'])->name('login');
Route::post('/anmelden', [LoginController::class, 'login'])->middleware('throttle:8,15')->name('login.post');
Route::post('/abmelden', [LoginController::class, 'logout'])->name('logout');

// Benutzerseite: nur angemeldet; alle Benutzer sehen derzeit alle Dashboards (Einschränkungen folgen später).
// Gliederung: /app = Warengruppen-Auswahl, darunter je Warengruppe die Bereiche (heute: Obst & Gemüse).
Route::middleware(['auth', ActiveUser::class])->prefix('app')->group(function () {
    Route::get('/', [AppController::class, 'home'])->name('app.home');
    Route::prefix('obst-gemuese')->group(function () {
        Route::get('/', [AppController::class, 'today'])->name('app.today');
        Route::get('/sorten', [AppController::class, 'overview'])->name('app.overview');
        Route::get('/entscheidungen', [AppController::class, 'decisions'])->name('app.decisions');
        Route::get('/regionen', [AppController::class, 'regions'])->name('app.regions');
        Route::get('/markt', [AppController::class, 'market'])->name('app.market');
        Route::get('/wetter', [AppController::class, 'weather'])->name('app.weather');
        Route::get('/szenario', [AppController::class, 'scenario'])->name('app.scenario');
        Route::get('/massnahmen', [AppController::class, 'actions'])->name('app.actions');
        Route::post('/massnahmen', [AppController::class, 'actionStore'])->name('app.actions.store');
        Route::post('/massnahmen/{action}/status', [AppController::class, 'actionStatus'])->name('app.actions.status');
        Route::delete('/massnahmen/{action}', [AppController::class, 'actionDelete'])->name('app.actions.delete');
        Route::post('/merkliste/{key}', [AppController::class, 'toggleWatch'])->where('key', '[a-z0-9_-]+')->name('app.watch');
        Route::get('/ki', [AppController::class, 'ai'])->name('app.ai');
        Route::get('/sorte/{key}', [AppController::class, 'product'])->where('key', '[a-z0-9_-]+')->name('app.product');
    });
    // alte Adressen
    Route::redirect('/entscheidungen', '/app/obst-gemuese/entscheidungen');
    Route::redirect('/regionen', '/app/obst-gemuese/regionen');
    Route::redirect('/ki', '/app/obst-gemuese/ki');
    Route::get('/sorte/{key}', fn (string $key) => redirect()->route('app.product', $key))->where('key', '[a-z0-9_-]+');
});
