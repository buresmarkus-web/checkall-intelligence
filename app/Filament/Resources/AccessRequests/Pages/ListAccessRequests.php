<?php

namespace App\Filament\Resources\AccessRequests\Pages;

use App\Filament\Resources\AccessRequests\AccessRequestResource;
use App\Mail\SimpleMail;
use Filament\Actions\Action;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Mail;

class ListAccessRequests extends ListRecords
{
    protected static string $resource = AccessRequestResource::class;

    /** Offen (neue Anfragen) ist Standard; freigeschaltete Personen findet man unter „Benutzer“, abgelehnte unter „Bearbeitet“. */
    public function getTabs(): array
    {
        return [
            'offen' => Tab::make('Offen')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'new'))
                ->badge(\App\Models\AccessRequest::where('status', 'new')->count() ?: null),
            'bearbeitet' => Tab::make('Bearbeitet')->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', 'new')),
            'alle' => Tab::make('Alle'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'offen';
    }

    protected function getHeaderActions(): array
    {
        $configured = config('mail.default') !== 'log' && filled(config('freshradar.access.notify_to'));

        return [
            Action::make('testMail')->label('Testmail senden')->icon('heroicon-o-paper-airplane')->color($configured ? 'gray' : 'warning')
                ->modalHeading('Testmail an das Büro-Postfach senden?')
                ->modalDescription($configured
                    ? 'Es geht eine kurze Testmail an das eingerichtete Anfrage-Postfach. So sehen Sie sofort, ob der Versand funktioniert.'
                    : 'Der Mailversand ist noch nicht eingerichtet (Mail-Zugang oder Anfrage-Postfach fehlt). Die Testmail zeigt Ihnen den Stand.')
                ->requiresConfirmation()
                ->action(function () {
                    $to = config('freshradar.access.notify_to');
                    if (config('mail.default') === 'log' || ! $to) {
                        Notification::make()->warning()->persistent()->title('Mailversand ist noch nicht eingerichtet')
                            ->body('Es fehlen die Mail-Zugangsdaten (GitHub-Secrets) oder das Anfrage-Postfach. Anfragen werden trotzdem gespeichert und hier angezeigt.')->send();

                        return;
                    }
                    try {
                        Mail::to($to)->send(new SimpleMail('Testmail – CHECKALL Intelligence', 'Testmail', [
                            'Der Mailversand von CHECKALL Intelligence funktioniert.', 'Gesendet am '.now('Europe/Vienna')->format('d.m.Y \\u\\m H:i').' Uhr.',
                        ]));
                        Notification::make()->success()->title('Testmail gesendet')->body('Bitte im Postfach nachsehen (auch im Spam-Ordner).')->send();
                    } catch (\Throwable $e) {
                        Notification::make()->danger()->persistent()->title('Versand fehlgeschlagen')
                            ->body(class_basename($e).': '.\Illuminate\Support\Str::limit(preg_replace('/(pass(?:word)?|pwd|secret|token)\s*[=:]\s*\S+/i', '$1=***', \App\Modules\FreshRadar\Services\Credentials::redact($e->getMessage())), 250))->send();
                    }
                }),
        ];
    }
}
