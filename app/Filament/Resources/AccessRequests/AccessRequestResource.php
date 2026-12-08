<?php

namespace App\Filament\Resources\AccessRequests;

use App\Filament\Resources\AccessRequests\Pages\ListAccessRequests;
use App\Mail\SimpleMail;
use App\Models\AccessRequest;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Zugangsanfragen: prüfen → freischalten (Konto anlegen, Einladung per E-Mail, Passwort legt die Person selbst fest) oder ablehnen.
 * Der Administrator sieht und vergibt nie ein Passwort.
 */
class AccessRequestResource extends Resource
{
    protected static ?string $model = AccessRequest::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationLabel = 'Zugangsanfragen';

    protected static ?string $modelLabel = 'Zugangsanfrage';

    protected static ?string $pluralModelLabel = 'Zugangsanfragen';

    protected static ?int $navigationSort = 0;

    protected static string|\UnitEnum|null $navigationGroup = 'Verwaltung';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AccessRequest::where('status', 'new')->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Eingang')->dateTime('d.m.Y H:i')->timezone('Europe/Vienna')->sortable(),
                TextColumn::make('name')->label('Name')->searchable()->description(fn (AccessRequest $r) => $r->company),
                TextColumn::make('email')->label('E-Mail')->searchable()->copyable(),
                TextColumn::make('interest')->label('Interesse')->limit(60)->tooltip(fn (AccessRequest $r) => $r->interest)->placeholder('–'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => AccessRequest::STATUS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'new' => 'warning', 'approved' => 'success', default => 'gray' }),
                TextColumn::make('mail_status')->label('Benachrichtigung')
                    ->formatStateUsing(fn ($state) => match ($state) { 'sent' => 'gesendet', 'failed' => 'Versand fehlgeschlagen', 'not_configured' => 'Postfach nicht eingerichtet', default => '–' })
                    ->color(fn ($state) => in_array($state, ['failed', 'not_configured'], true) ? 'danger' : 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label('Status')->options(AccessRequest::STATUS)])
            ->recordActions([
                Action::make('approve')->label('Freischalten')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (AccessRequest $r) => $r->status === 'new')
                    ->modalHeading('Zugang freischalten')
                    ->modalDescription(fn (AccessRequest $r) => "Für {$r->name} ({$r->email}) wird ein Konto angelegt. Die Person erhält eine E-Mail mit einem Link und legt ihr Passwort selbst fest.")
                    ->schema([
                        Select::make('role')->label('Rolle')->options(['user' => 'Benutzer (nur Benutzerseite)', 'admin' => 'Administrator'])->default('user')->required()->live(),
                        \Filament\Forms\Components\CheckboxList::make('radars')->label('Sichtbare Radare')->options(\App\Filament\Resources\Users\UserResource::radarOptions())->default(['fresh'])->columns(2)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('role') !== 'admin'),
                        \Filament\Forms\Components\CheckboxList::make('markets')->label('Sichtbare Märkte')->options(\App\Filament\Resources\Users\UserResource::marketOptions())->default(['AT'])->columns(3)
                            ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get('role') !== 'admin'),
                    ])
                    ->action(fn (AccessRequest $record, array $data) => static::approve($record, $data['role'], $data['radars'] ?? ['fresh'], $data['markets'] ?? ['AT'])),
                Action::make('resend')->label('Einladung erneut senden')->icon('heroicon-o-envelope')->color('gray')
                    ->visible(fn (AccessRequest $r) => $r->status === 'approved' && $r->user_id !== null && User::find($r->user_id) !== null)
                    ->requiresConfirmation()->modalHeading('Einladung erneut senden?')
                    ->modalDescription(fn (AccessRequest $r) => "{$r->email} erhält einen neuen Link zum Festlegen des Passworts (3 Tage gültig). Ältere Links werden ungültig.")
                    ->action(fn (AccessRequest $record) => static::sendInvitation(User::findOrFail($record->user_id))),
                Action::make('reject')->label('Ablehnen')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (AccessRequest $r) => $r->status === 'new')
                    ->modalHeading('Anfrage ablehnen')->modalDescription('Es wird keine E-Mail gesendet. Der Grund bleibt nur intern. Abgelehnte Anfragen werden nach '.\App\Modules\FreshRadar\Services\Housekeeping::REJECTED_DAYS.' Tagen automatisch gelöscht.')
                    ->schema([Textarea::make('note')->label('Interne Notiz (optional)')->maxLength(500)])
                    ->action(function (AccessRequest $record, array $data) {
                        $record->update(['status' => 'rejected', 'note' => $data['note'] ?? null, 'handled_by' => auth()->id(), 'handled_at' => now()]);
                        Notification::make()->title('Anfrage abgelehnt')->send();
                    }),
                Action::make('details')->label('Details')->icon('heroicon-o-eye')->slideOver()
                    ->modalHeading(fn (AccessRequest $r) => $r->name)->modalSubmitAction(false)->modalCancelActionLabel('Schließen')
                    ->modalContent(fn (AccessRequest $r) => view('filament.partials.access-request', ['r' => $r])),
                DeleteAction::make()->label('Löschen'),
            ]);
    }

    /** Konto anlegen und Einladung senden. Bei Mailproblem wird der Link angezeigt, damit der Administrator ihn selbst weitergeben kann. */
    public static function approve(AccessRequest $r, string $role, array $radars = ['fresh'], array $markets = ['AT']): void
    {
        if (User::where('email', $r->email)->exists()) {
            Notification::make()->danger()->title('Für diese E-Mail-Adresse gibt es schon ein Konto')->body('Bitte unter „Benutzer“ prüfen. Die Anfrage bleibt offen.')->send();

            return;
        }
        $user = User::create(['name' => $r->name, 'email' => $r->email, 'password' => Str::random(48), 'role' => in_array($role, ['user', 'admin'], true) ? $role : 'user', 'active' => true,
            'radars' => array_values(array_intersect($radars, array_column(config('radars'), 'key'))),
            'markets' => array_values(array_intersect($markets, \App\Support\Market::keys())) ?: ['AT'], 'default_market' => array_values(array_intersect($markets, \App\Support\Market::keys()))[0] ?? 'AT']);
        $r->update(['status' => 'approved', 'user_id' => $user->id, 'handled_by' => auth()->id(), 'handled_at' => now()]);
        static::sendInvitation($user, true);
    }

    /**
     * Einladung mit persönlichem Link (Passwort selbst festlegen, 3 Tage gültig) senden. Bei Mailproblem zeigt das Admin den Link,
     * damit der Administrator ihn selbst weitergeben kann. $first = erste Einladung (Text „freigeschaltet“), sonst erneute Einladung.
     */
    public static function sendInvitation(User $user, bool $first = false): void
    {
        $token = Password::broker('invitations')->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email, 'einladung' => 1]);

        try {
            if (config('mail.default') === 'log') {
                throw new \RuntimeException('Mailversand nicht eingerichtet');
            }
            $days = (int) round(config('auth.passwords.invitations.expire') / 1440);
            $until = now('Europe/Vienna')->addMinutes((int) config('auth.passwords.invitations.expire'))->format('d.m.Y \\u\\m H:i \\U\\h\\r');
            Mail::to($user->email)->send(new SimpleMail($first ? 'Ihr Zugang zu CHECKALL Intelligence ist freigeschaltet' : 'Ihr Zugang zu CHECKALL Intelligence – neuer Link', $first ? 'Willkommen bei CHECKALL Intelligence' : 'Ihr neuer Link', [
                "Guten Tag {$user->name},",
                $first ? 'Ihr Zugang wurde freigeschaltet. Mit einem Klick legen Sie Ihr persönliches Passwort fest – danach können Sie sich sofort anmelden.' : 'Hier ist Ihr neuer Link, um Ihr persönliches Passwort festzulegen – danach können Sie sich anmelden.',
                "Der Link ist $days Tage gültig, bis $until.",
            ], 'Passwort festlegen', $url, details: ['Benutzername' => $user->email], steps: [
                'Auf „Passwort festlegen“ klicken.',
                'Ein Passwort mit mindestens 10 Zeichen wählen.',
                'Unter checkall.at/anmelden mit Ihrer E-Mail-Adresse und dem Passwort anmelden.',
            ], stepsTitle: 'In drei Schritten zum Start', note: 'Ist der Link abgelaufen, wählen Sie auf der Anmeldeseite „Passwort vergessen?“ – dann senden wir einen neuen Link. Wenn Sie diesen Zugang nicht erwarten, ignorieren Sie diese E-Mail.'));
            Notification::make()->success()->title($first ? 'Freigeschaltet' : 'Einladung gesendet')->body("E-Mail an {$user->email} gesendet.")->send();
        } catch (\Throwable) {
            Notification::make()->warning()->persistent()->title(($first ? 'Konto angelegt, aber ' : '').'die E-Mail konnte nicht gesendet werden')
                ->body("Bitte diesen Link persönlich an {$user->email} weitergeben (3 Tage gültig): $url")->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListAccessRequests::route('/')];
    }
}
