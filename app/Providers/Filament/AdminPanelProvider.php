<?php

namespace App\Providers\Filament;

use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use App\Filament\Pages\Datenquellen;
use App\Filament\Pages\KiEinschaetzung;
use App\Filament\Pages\Methodik;
use App\Filament\Widgets\PlattformWidget;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->favicon(asset('favicon.svg'))
            ->path('admin')
            ->login()
            ->passwordReset()
            ->colors([
                'primary' => Color::Amber,
            ])
            // Rückweg zur Kundenansicht: dieselbe Anmeldung, die Webseite sieht aus wie bei den Kunden.
            // Struktur: Plattform (alles auf einen Blick), dann je Bereich eine eigene Gruppe, zuletzt Verwaltung.
            ->navigationGroups([
                NavigationGroup::make('Plattform'),
                NavigationGroup::make('Obst & Gemüse'),
                NavigationGroup::make('Energie'),
                NavigationGroup::make('Rohstoffe'),
                NavigationGroup::make('Logistik'),
                NavigationGroup::make('Lieferanten'),
                NavigationGroup::make('Verwaltung'),
            ])
            ->navigationItems([
                NavigationItem::make('Zur Webseite (Kundenansicht)')
                    ->url('/app/obst-gemuese')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->sort(-10),
                ...self::radarItems(),
            ])
            ->userMenuItems([
                Action::make('webseite')->label('Zur Webseite (Kundenansicht)')->url('/app/obst-gemuese')->icon('heroicon-o-globe-alt'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                PlattformWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /** Je Bereich: Datenquellen, KI und Methodik – gleiche Seiten, gefiltert auf den Bereich. @return list<NavigationItem> */
    private static function radarItems(): array
    {
        $items = [];
        foreach (['fresh' => ['Obst & Gemüse', 10], 'energy' => ['Energie', 10], 'commodity' => ['Rohstoffe', 10], 'logistics' => ['Logistik', 10], 'supplier' => ['Lieferanten', 10]] as $radar => [$group, $base]) {
            $isRadar = fn (string $page) => fn (): bool => request()->routeIs($page::getRouteName()) && request()->query('radar', $page === Methodik::class ? 'fresh' : '') === $radar;
            $items[] = NavigationItem::make('Datenquellen')->group($group)->sort($base)->icon('heroicon-o-circle-stack')
                ->url(fn () => Datenquellen::getUrl(['radar' => $radar]))->isActiveWhen($isRadar(Datenquellen::class));
            $items[] = NavigationItem::make('KI')->group($group)->sort($base + 1)->icon('heroicon-o-sparkles')
                ->url(fn () => KiEinschaetzung::getUrl(['radar' => $radar]))->isActiveWhen($isRadar(KiEinschaetzung::class));
            $items[] = NavigationItem::make('Methodik')->group($group)->sort($base + 2)->icon('heroicon-o-book-open')
                ->url(fn () => Methodik::getUrl(['radar' => $radar]))->isActiveWhen($isRadar(Methodik::class));
        }

        return $items;
    }
}
