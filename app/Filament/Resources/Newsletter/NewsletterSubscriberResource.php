<?php

namespace App\Filament\Resources\Newsletter;

use App\Filament\Resources\Newsletter\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use App\Support\Newsletter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Newsletter-Abonnenten – getrennt von den Benutzern. Wer auch ein Benutzerkonto hat, steht hier mit „Benutzer: ja“
 * und in der Benutzerliste mit Häkchen bei „Newsletter“. Ein Abonnent wird nie direkt aktiviert: immer Bestätigung per Link.
 */
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static ?string $navigationLabel = 'Newsletter';

    protected static ?string $modelLabel = 'Abonnent';

    protected static ?string $pluralModelLabel = 'Newsletter-Abonnenten';

    protected static ?string $slug = 'newsletter';

    protected static ?int $navigationSort = 3;

    protected static string|\UnitEnum|null $navigationGroup = 'Verwaltung';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->label('E-Mail')->searchable()->copyable()->description(fn (NewsletterSubscriber $r) => $r->name),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => NewsletterSubscriber::STATUS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'active' => 'success', 'pending' => 'warning', default => 'gray' }),
                IconColumn::make('is_user')->label('Auch Benutzer')->boolean()->state(fn (NewsletterSubscriber $r) => $r->isUser()),
                TextColumn::make('source')->label('Herkunft')->formatStateUsing(fn ($state) => NewsletterSubscriber::SOURCE[$state] ?? $state),
                TextColumn::make('confirmed_at')->label('Angemeldet seit')->dateTime('d.m.Y H:i')->timezone('Europe/Vienna')->placeholder('–')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Abgemeldet am')->dateTime('d.m.Y H:i')->timezone('Europe/Vienna')->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('consent_version')->label('Einwilligungstext')->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(NewsletterSubscriber::STATUS),
                SelectFilter::make('art')->label('Art')->options(['user' => 'Auch Benutzer', 'only' => 'Nur Newsletter'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) { 'user' => $query->alsoUser(), 'only' => $query->onlyNewsletter(), default => $query }),
            ])
            ->recordActions([
                Action::make('resend')->label('Bestätigung erneut senden')->icon('heroicon-o-envelope')->color('gray')
                    ->visible(fn (NewsletterSubscriber $r) => $r->status === 'pending')
                    ->requiresConfirmation()->modalHeading('Bestätigungsmail erneut senden?')
                    ->modalDescription(fn (NewsletterSubscriber $r) => "{$r->email} erhält einen neuen Bestätigungslink (".config('newsletter.confirm_days').' Tage gültig).')
                    ->action(function (NewsletterSubscriber $record) {
                        $record->update(['requested_at' => now()]);
                        Newsletter::sendConfirmation($record) ? Notification::make()->success()->title('Mail gesendet')->send() : Notification::make()->warning()->title('Mail konnte nicht gesendet werden')->body('Mailversand prüfen (Admin → Zugangsanfragen → Testmail).')->send();
                    }),
                Action::make('unsubscribe')->label('Abmelden')->icon('heroicon-o-x-circle')->color('warning')
                    ->visible(fn (NewsletterSubscriber $r) => $r->status === 'active')
                    ->requiresConfirmation()->modalHeading('Abonnent abmelden?')
                    ->modalDescription('Die Adresse erhält keinen Newsletter mehr. Zum Beispiel, wenn jemand darum gebeten hat.')
                    ->action(function (NewsletterSubscriber $record) {
                        Newsletter::unsubscribe($record);
                        Notification::make()->success()->title('Abgemeldet')->send();
                    }),
                DeleteAction::make()->label('Löschen')->modalHeading('Abonnent endgültig löschen?')
                    ->modalDescription('Alle Angaben zu dieser Adresse werden gelöscht (Recht auf Löschung). Ein Benutzerkonto bleibt unberührt.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }
}
