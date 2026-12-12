<?php

namespace App\Filament\Resources\Newsletter\Pages;

use App\Filament\Resources\Newsletter\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use App\Models\PlatformSetting;
use App\Support\Newsletter;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    public function getTabs(): array
    {
        return [
            'aktiv' => Tab::make('Angemeldet')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))->badge(NewsletterSubscriber::where('status', 'active')->count() ?: null),
            'nur' => Tab::make('Nur Newsletter')->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('lower(email) not in (select lower(email) from users)')),
            'benutzer' => Tab::make('Benutzer mit Newsletter')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active')->whereRaw('lower(email) in (select lower(email) from users)')),
            'wartend' => Tab::make('Wartet auf Bestätigung')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),
            'ab' => Tab::make('Abgemeldet')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'unsubscribed')),
            'alle' => Tab::make('Alle'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'aktiv';
    }

    protected function getHeaderActions(): array
    {
        $on = Newsletter::publicEnabled();

        return [
            Action::make('public')->label($on ? 'Anmeldeformular: AN' : 'Anmeldeformular: AUS')->icon($on ? 'heroicon-o-eye' : 'heroicon-o-eye-slash')->color($on ? 'success' : 'gray')
                ->requiresConfirmation()->modalHeading($on ? 'Anmeldeformular auf der Startseite ausschalten?' : 'Anmeldeformular auf der Startseite einschalten?')
                ->modalDescription($on ? 'Das Formular verschwindet von der Startseite. Bestehende Abonnenten bleiben.'
                    : 'Bitte nur einschalten, wenn Impressum und Datenschutzerklärung vorhanden sind (sie müssen auf die Newsletter-Anmeldung eingehen). Neue Anmeldungen müssen per Link bestätigt werden.')
                ->action(function () use ($on) {
                    PlatformSetting::put('newsletter_public', $on ? '0' : '1');
                    Notification::make()->success()->title($on ? 'Formular ausgeschaltet' : 'Formular eingeschaltet')->send();
                    $this->redirect(static::getUrl());
                }),
            Action::make('invite')->label('Einladung senden')->icon('heroicon-o-paper-airplane')->color('gray')
                ->modalHeading('Zum Newsletter einladen')
                ->modalDescription('Die Person erhält eine Bestätigungsmail und ist erst nach Klick auf den Link angemeldet. Nur an Personen, die den Newsletter wünschen.')
                ->schema([TextInput::make('email')->label('E-Mail')->email()->required()->maxLength(190), TextInput::make('name')->label('Name (freiwillig)')->maxLength(120)])
                ->action(function (array $data) {
                    Newsletter::request($data['email'], $data['name'] ?? null, 'admin');
                    Notification::make()->success()->title('Einladung vorgemerkt')->body('Die Bestätigungsmail geht an '.$data['email'].' (bei laufendem Mailversand).')->send();
                }),
            Action::make('export')->label('Liste herunterladen (CSV)')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['E-Mail', 'Name', 'Angemeldet seit', 'Auch Benutzer'], ';');
                    $safe = fn (?string $v) => $v !== null && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
                    foreach (NewsletterSubscriber::where('status', 'active')->orderBy('email')->get() as $s) {
                        fputcsv($out, [$safe($s->email), $safe($s->name), $s->confirmed_at?->timezone('Europe/Vienna')->format('d.m.Y'), $s->isUser() ? 'ja' : 'nein'], ';');
                    }
                    fclose($out);
                }, 'newsletter-abonnenten-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
        ];
    }
}
