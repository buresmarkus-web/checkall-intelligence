<?php

use App\Http\Controllers\Portal\AppController;
use App\Http\Controllers\Portal\LoginController;
use App\Http\Middleware\ActiveUser;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portal')->name('portal');
// Anstoß von außen (siehe CronController). Ohne Sitzung und Cookies: nichts davon soll im Verlauf eines Zeitdienstes landen.
Route::middleware('throttle:20,1')->withoutMiddleware([\Illuminate\Session\Middleware\StartSession::class, \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class, \Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])->group(function () {
    Route::get('/cron/run', [\App\Http\Controllers\CronController::class, 'run'])->name('cron');
    Route::get('/cron/ki', [\App\Http\Controllers\CronController::class, 'ki'])->name('cron.ki');
    Route::get('/cron/backup', [\App\Http\Controllers\CronController::class, 'backup'])->name('cron.backup');
});
Route::get('/status', \App\Http\Controllers\StatusController::class)->name('status');

Route::post('/zugang-anfragen', [\App\Http\Controllers\Portal\AccessRequestController::class, 'store'])->middleware('throttle:5,60')->name('access.request');
// Newsletter: Anmeldung (Double-Opt-in, nur wenn im Admin freigegeben), Bestätigung und Abmeldung mit einem Klick
Route::post('/newsletter', [\App\Http\Controllers\Portal\NewsletterController::class, 'store'])->middleware('throttle:5,60')->name('newsletter.store');
Route::get('/newsletter/bestaetigen/{id}/{sig}', [\App\Http\Controllers\Portal\NewsletterController::class, 'confirm'])->whereNumber('id')->middleware('throttle:30,1')->name('newsletter.confirm');
Route::get('/newsletter/abmelden', [\App\Http\Controllers\Portal\NewsletterController::class, 'unsubscribeByEmailForm'])->name('newsletter.unsubscribe.form');
Route::post('/newsletter/abmelden', [\App\Http\Controllers\Portal\NewsletterController::class, 'unsubscribeByEmail'])->middleware('throttle:5,60')->name('newsletter.unsubscribe.email');
Route::get('/newsletter/abmelden/{id}/{sig}', [\App\Http\Controllers\Portal\NewsletterController::class, 'unsubscribeForm'])->whereNumber('id')->middleware('throttle:30,1')->name('newsletter.unsubscribe.page');
Route::post('/newsletter/abmelden/{id}/{sig}', [\App\Http\Controllers\Portal\NewsletterController::class, 'unsubscribe'])->whereNumber('id')->middleware('throttle:30,1')->name('newsletter.unsubscribe');
Route::get('/passwort-vergessen', [\App\Http\Controllers\Portal\PasswordController::class, 'forgot'])->name('password.request');
Route::post('/passwort-vergessen', [\App\Http\Controllers\Portal\PasswordController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/passwort/zuruecksetzen/{token}', [\App\Http\Controllers\Portal\PasswordController::class, 'resetForm'])->name('password.reset');
Route::post('/passwort/zuruecksetzen', [\App\Http\Controllers\Portal\PasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
Route::get('/sprache/{lang}', function (\Illuminate\Http\Request $request, string $lang) {
    $lang = in_array($lang, \App\Http\Middleware\SetLocale::LOCALES, true) ? $lang : 'de';
    $request->session()->put('locale', $lang);
    $request->user()?->forceFill(['locale' => $lang])->save();   // für Mails

    return back();
})->whereIn('lang', ['de', 'en'])->name('lang');
Route::get('/anmelden', [LoginController::class, 'show'])->name('login');
Route::post('/anmelden', [LoginController::class, 'login'])->middleware('throttle:8,15')->name('login.post');
Route::post('/abmelden', [LoginController::class, 'logout'])->name('logout');

// Benutzerseite: nur angemeldet; alle Benutzer sehen derzeit alle Dashboards (Einschränkungen folgen später).
// Gliederung: /app = Warengruppen-Auswahl, darunter je Warengruppe die Bereiche (heute: Obst & Gemüse).
Route::middleware(['auth', ActiveUser::class, \App\Http\Middleware\MarketContext::class])->prefix('app')->group(function () {
    Route::get('/', [AppController::class, 'home'])->name('app.home');
    Route::get('/hilfe', fn () => view('app.help'))->name('app.help');
    Route::post('/rueckmeldung', [\App\Http\Controllers\Portal\FeedbackController::class, 'store'])->middleware('throttle:5,60')->name('app.feedback');
    Route::get('/suche', [\App\Http\Controllers\Portal\SearchController::class, 'index'])->name('app.search');
    Route::get('/wetter-europa', [\App\Http\Controllers\Portal\WeatherEuropeController::class, 'show'])->name('app.weather.europe');
    Route::get('/alarme', [\App\Http\Controllers\Portal\AlertController::class, 'index'])->name('app.alerts');
    Route::post('/alarme', [\App\Http\Controllers\Portal\AlertController::class, 'store'])->name('app.alerts.store');
    Route::post('/alarme/briefing', [\App\Http\Controllers\Portal\AlertController::class, 'briefing'])->name('app.alerts.briefing');
    Route::delete('/alarme/{alert}', [\App\Http\Controllers\Portal\AlertController::class, 'destroy'])->name('app.alerts.delete');
    Route::get('/konto', [\App\Http\Controllers\Portal\PasswordController::class, 'account'])->name('app.account');
    Route::post('/newsletter', [\App\Http\Controllers\Portal\NewsletterController::class, 'account'])->middleware('throttle:10,1')->name('app.newsletter');
    Route::post('/konto/passwort', [\App\Http\Controllers\Portal\PasswordController::class, 'change'])->middleware('throttle:10,1')->name('app.account.password');
    Route::prefix('obst-gemuese')->middleware(\App\Http\Middleware\RadarAccess::class.':fresh')->group(function () {
        Route::get('/', [AppController::class, 'today'])->name('app.today');
        Route::get('/sorten', [AppController::class, 'overview'])->name('app.overview');
        Route::get('/entscheidungen', [AppController::class, 'decisions'])->name('app.decisions');
        Route::get('/entscheidungen/export/{format}', [AppController::class, 'decisionsExport'])->whereIn('format', ['pdf', 'csv'])->name('app.decisions.export');
        Route::get('/regionen', [AppController::class, 'regions'])->name('app.regions');
        Route::get('/saison', [AppController::class, 'season'])->name('app.season');
        Route::get('/markt', [AppController::class, 'market'])->name('app.market');
        Route::get('/wetter', [AppController::class, 'weather'])->name('app.weather');
        Route::get('/szenario', [AppController::class, 'scenario'])->name('app.scenario');
        Route::get('/massnahmen', [AppController::class, 'actions'])->name('app.actions');
        Route::post('/massnahmen', [AppController::class, 'actionStore'])->name('app.actions.store');
        Route::post('/massnahmen/{action}/status', [AppController::class, 'actionStatus'])->name('app.actions.status');
        Route::delete('/massnahmen/{action}', [AppController::class, 'actionDelete'])->name('app.actions.delete');
        Route::post('/merkliste/{key}', [AppController::class, 'toggleWatch'])->where('key', '[a-z0-9_-]+')->name('app.watch');
        Route::get('/ki', [AppController::class, 'ai'])->name('app.ai');
        Route::get('/erklaerung', fn () => view('app.explain'))->name('app.explain');
        Route::get('/sorte/{key}', [AppController::class, 'product'])->where('key', '[a-z0-9_-]+')->name('app.product');
    });
    // alte Adressen
    Route::prefix('energie')->middleware(\App\Http\Middleware\RadarAccess::class.':energy')->group(function () {
        Route::get('/', [\App\Http\Controllers\Portal\EnergyController::class, 'today'])->name('energy.today');
        Route::get('/energietraeger', [\App\Http\Controllers\Portal\EnergyController::class, 'carriers'])->name('energy.carriers');
        Route::get('/vergleich', [\App\Http\Controllers\Portal\EnergyController::class, 'compare'])->name('energy.compare');
        Route::get('/export/{format}', [\App\Http\Controllers\Portal\EnergyController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('energy.export');
        Route::get('/ki', [\App\Http\Controllers\Portal\EnergyController::class, 'ai'])->name('energy.ai');
        Route::get('/erklaerung', [\App\Http\Controllers\Portal\EnergyController::class, 'explain'])->name('energy.explain');
        Route::get('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'index'])->defaults('radar', 'energy')->name('energy.actions');
        Route::post('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'store'])->defaults('radar', 'energy')->name('energy.actions.store');
        Route::post('/massnahmen/{action}/status', [\App\Http\Controllers\Portal\RadarActionController::class, 'status'])->name('energy.actions.status');
        Route::delete('/massnahmen/{action}', [\App\Http\Controllers\Portal\RadarActionController::class, 'destroy'])->name('energy.actions.delete');
    });

    Route::prefix('logistik')->middleware(\App\Http\Middleware\RadarAccess::class.':logistics')->group(function () {
        Route::get('/', [\App\Http\Controllers\Portal\LogisticsController::class, 'today'])->name('logistics.today');
        Route::get('/verkehrstraeger', [\App\Http\Controllers\Portal\LogisticsController::class, 'modes'])->name('logistics.modes');
        Route::get('/erklaerung', [\App\Http\Controllers\Portal\LogisticsController::class, 'explain'])->name('logistics.explain');
        Route::get('/routen', [\App\Http\Controllers\Portal\LogisticsController::class, 'routes'])->name('logistics.routes');
        Route::post('/routen', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeStore'])->name('logistics.routes.store');
        Route::get('/routen/vorlage.{format}', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeTemplate'])->whereIn('format', ['xlsx', 'csv'])->name('logistics.routes.template');
        Route::post('/routen/import', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeImportUpload'])->name('logistics.routes.import.upload');
        Route::get('/routen/import', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeImportPreview'])->name('logistics.routes.import');
        Route::post('/routen/import/bestaetigen', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeImportConfirm'])->name('logistics.routes.import.confirm');
        Route::delete('/routen/import', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeImportDiscard'])->name('logistics.routes.import.discard');
        Route::get('/routen/{route}', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeEdit'])->whereNumber('route')->name('logistics.routes.edit');
        Route::post('/routen/{route}', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeUpdate'])->whereNumber('route')->name('logistics.routes.update');
        Route::delete('/routen/{route}', [\App\Http\Controllers\Portal\LogisticsController::class, 'routeDelete'])->whereNumber('route')->name('logistics.routes.delete');
        Route::get('/szenario', [\App\Http\Controllers\Portal\LogisticsController::class, 'scenario'])->name('logistics.scenario');
        Route::get('/ki', [\App\Http\Controllers\Portal\LogisticsController::class, 'ai'])->name('logistics.ai');
        Route::get('/vergleich', [\App\Http\Controllers\Portal\LogisticsController::class, 'compare'])->name('logistics.compare');
        Route::get('/export/{format}', [\App\Http\Controllers\Portal\LogisticsController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('logistics.export');
        Route::get('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'index'])->defaults('radar', 'logistics')->name('logistics.actions');
        Route::post('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'store'])->defaults('radar', 'logistics')->name('logistics.actions.store');
        Route::post('/massnahmen/{action}/status', [\App\Http\Controllers\Portal\RadarActionController::class, 'status'])->name('logistics.actions.status');
        Route::delete('/massnahmen/{action}', [\App\Http\Controllers\Portal\RadarActionController::class, 'destroy'])->name('logistics.actions.delete');
    });

    Route::prefix('lieferanten')->middleware(\App\Http\Middleware\RadarAccess::class.':supplier')->group(function () {
        Route::get('/', [\App\Http\Controllers\Portal\SupplierController::class, 'today'])->name('supplier.today');
        Route::get('/meine', [\App\Http\Controllers\Portal\SupplierController::class, 'suppliers'])->name('supplier.list');
        Route::post('/meine', [\App\Http\Controllers\Portal\SupplierController::class, 'store'])->name('supplier.store');
        Route::post('/meine/{supplier}', [\App\Http\Controllers\Portal\SupplierController::class, 'update'])->whereNumber('supplier')->name('supplier.update');
        Route::delete('/meine/{supplier}', [\App\Http\Controllers\Portal\SupplierController::class, 'delete'])->whereNumber('supplier')->name('supplier.delete');
        Route::get('/meine/vorlage.{format}', [\App\Http\Controllers\Portal\SupplierController::class, 'template'])->whereIn('format', ['xlsx', 'csv'])->name('supplier.template');
        Route::post('/meine/import', [\App\Http\Controllers\Portal\SupplierController::class, 'importUpload'])->name('supplier.import.upload');
        Route::get('/meine/import', [\App\Http\Controllers\Portal\SupplierController::class, 'importPreview'])->name('supplier.import');
        Route::post('/meine/import/bestaetigen', [\App\Http\Controllers\Portal\SupplierController::class, 'importConfirm'])->name('supplier.import.confirm');
        Route::delete('/meine/import', [\App\Http\Controllers\Portal\SupplierController::class, 'importDiscard'])->name('supplier.import.discard');
        Route::get('/meine/{supplier}', [\App\Http\Controllers\Portal\SupplierController::class, 'show'])->whereNumber('supplier')->name('supplier.show');
        Route::get('/meine/{supplier}/pdf', [\App\Http\Controllers\Portal\SupplierController::class, 'card'])->whereNumber('supplier')->name('supplier.card');
        Route::post('/meine/{supplier}/nachweise', [\App\Http\Controllers\Portal\SupplierController::class, 'docStore'])->whereNumber('supplier')->name('supplier.doc.store');
        Route::delete('/meine/{supplier}/nachweise/{doc}', [\App\Http\Controllers\Portal\SupplierController::class, 'docDelete'])->whereNumber(['supplier', 'doc'])->name('supplier.doc.delete');
        Route::get('/sorgfalt', [\App\Http\Controllers\Portal\SupplierController::class, 'diligence'])->name('supplier.diligence');
        Route::get('/sorgfalt/export/{format}', [\App\Http\Controllers\Portal\SupplierController::class, 'diligenceExport'])->whereIn('format', ['pdf', 'csv'])->name('supplier.diligence.export');
        Route::get('/laender', [\App\Http\Controllers\Portal\SupplierController::class, 'countries'])->name('supplier.countries');
        Route::get('/szenario', [\App\Http\Controllers\Portal\SupplierController::class, 'scenario'])->name('supplier.scenario');
        Route::get('/export/{format}', [\App\Http\Controllers\Portal\SupplierController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('supplier.export');
        Route::get('/ki', [\App\Http\Controllers\Portal\SupplierController::class, 'ai'])->name('supplier.ai');
        Route::get('/erklaerung', [\App\Http\Controllers\Portal\SupplierController::class, 'explain'])->name('supplier.explain');
        Route::get('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'index'])->defaults('radar', 'supplier')->name('supplier.actions');
        Route::post('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'store'])->defaults('radar', 'supplier')->name('supplier.actions.store');
        Route::post('/massnahmen/{action}/status', [\App\Http\Controllers\Portal\RadarActionController::class, 'status'])->name('supplier.actions.status');
        Route::delete('/massnahmen/{action}', [\App\Http\Controllers\Portal\RadarActionController::class, 'destroy'])->name('supplier.actions.delete');
    });

    Route::prefix('rohstoffe')->middleware(\App\Http\Middleware\RadarAccess::class.':commodity')->group(function () {
        Route::get('/', [\App\Http\Controllers\Portal\CommodityController::class, 'today'])->name('commodity.today');
        Route::get('/liste', [\App\Http\Controllers\Portal\CommodityController::class, 'list'])->name('commodity.list');
        Route::get('/gartenbau', [\App\Http\Controllers\Portal\CommodityController::class, 'horticulture'])->name('commodity.horticulture');
        Route::get('/materialien', [\App\Http\Controllers\Portal\CommodityController::class, 'materials'])->name('commodity.materials');
        Route::get('/ki', [\App\Http\Controllers\Portal\CommodityController::class, 'ai'])->name('commodity.ai');
        Route::get('/vergleich', [\App\Http\Controllers\Portal\CommodityController::class, 'compare'])->name('commodity.compare');
        Route::get('/export/{format}', [\App\Http\Controllers\Portal\CommodityController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('commodity.export');
        Route::get('/erklaerung', [\App\Http\Controllers\Portal\CommodityController::class, 'explain'])->name('commodity.explain');
        Route::get('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'index'])->defaults('radar', 'commodity')->name('commodity.actions');
        Route::post('/massnahmen', [\App\Http\Controllers\Portal\RadarActionController::class, 'store'])->defaults('radar', 'commodity')->name('commodity.actions.store');
        Route::post('/massnahmen/{action}/status', [\App\Http\Controllers\Portal\RadarActionController::class, 'status'])->name('commodity.actions.status');
        Route::delete('/massnahmen/{action}', [\App\Http\Controllers\Portal\RadarActionController::class, 'destroy'])->name('commodity.actions.delete');
        Route::post('/{key}/merkliste', [\App\Http\Controllers\Portal\CommodityController::class, 'toggleWatch'])->where('key', '[a-z0-9_]+')->name('commodity.watch');
        Route::post('/{key}/anteil', [\App\Http\Controllers\Portal\CommodityController::class, 'setShare'])->where('key', '[a-z0-9_]+')->name('commodity.share');
        Route::post('/{key}/alarm', [\App\Http\Controllers\Portal\CommodityController::class, 'setAlert'])->where('key', '[a-z0-9_]+')->name('commodity.alert');
        Route::get('/{key}', [\App\Http\Controllers\Portal\CommodityController::class, 'show'])->where('key', '[a-z0-9_]+')->name('commodity.show');
    });

    Route::redirect('/entscheidungen', '/app/obst-gemuese/entscheidungen');
    Route::redirect('/regionen', '/app/obst-gemuese/regionen');
    Route::redirect('/ki', '/app/obst-gemuese/ki');
    Route::get('/sorte/{key}', fn (string $key) => redirect()->route('app.product', $key))->where('key', '[a-z0-9_-]+');
});
