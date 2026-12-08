<?php

namespace App\Filament\Resources\Translations\Pages;

use App\Filament\Resources\Translations\TranslationResource;
use App\Models\PlatformSetting;
use App\Support\Translator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListTranslations extends ListRecords
{
    protected static string $resource = TranslationResource::class;

    protected string $view = 'filament.pages.translations';

    public function stats(): array
    {
        return ['enabled' => Translator::enabled(), 'spent' => Translator::spentToday(), 'budget' => (float) config('freshradar_ki.translation.daily_budget_eur'),
            'count' => \App\Models\Translation::count(), 'manual' => \App\Models\Translation::where('manual', true)->count()];
    }

    public function toggle(): void
    {
        $on = ! Translator::enabled();
        PlatformSetting::put('translate_enabled', $on ? '1' : '0');
        Notification::make()->title($on ? 'Automatische Übersetzung eingeschaltet' : 'Automatische Übersetzung ausgeschaltet')
            ->body($on ? 'Neue Texte werden bei Bedarf übersetzt (Tagesbudget gilt).' : 'Nur noch gespeicherte Übersetzungen; neue Texte bleiben deutsch.')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vorab')->label('Seiten jetzt vorübersetzen')->icon('heroicon-o-bolt')->color('gray')->requiresConfirmation()
                ->modalDescription('Ruft die wichtigsten Kundenseiten auf Englisch auf und übersetzt alle neuen Texte (kostet nur bei neuen Texten, im Rahmen des Tagesbudgets).')
                ->action(function () {
                    $r = \Illuminate\Support\Facades\Artisan::call('freshradar:uebersetzen');
                    Notification::make()->title($r === 0 ? 'Vorübersetzung abgeschlossen' : 'Vorübersetzung mit Hinweisen')->body(trim(\Illuminate\Support\Facades\Artisan::output()))->success()->send();
                }),
        ];
    }
}
