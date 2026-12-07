<?php

namespace App\Filament\Pages;

use App\Modules\FreshRadar\Collectors\CollectorRunner;
use App\Modules\FreshRadar\Models\SourceStatus;
use BackedEnum;
use App\Modules\FreshRadar\Models\Observation;
use App\Modules\FreshRadar\Services\Credentials;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * Admin-Übersicht aller FreshRadar-Datenquellen: Stand, Fehler, manuelles Anstoßen (einzeln oder alle).
 */
class Datenquellen extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationLabel = 'Datenquellen';

    protected static ?int $navigationSort = 3;

    protected static string|\UnitEnum|null $navigationGroup = 'Obst & Gemüse';

    protected static ?string $slug = 'datenquellen';

    protected string $view = 'filament.pages.datenquellen';

    public function getTitle(): string
    {
        return 'Datenquellen FreshRadar';
    }

    public function mount(): void
    {
        SourceStatus::syncWithConfig();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(SourceStatus::query())
            ->columns([
                TextColumn::make('key')->label('Quelle')
                    ->formatStateUsing(fn (string $state) => config("freshradar.sources.$state.name", $state))
                    ->description(fn (SourceStatus $r) => config("freshradar.sources.{$r->key}.provider")),
                TextColumn::make('website')->label('Internetseite')
                    ->state(fn (SourceStatus $r) => parse_url((string) config("freshradar.sources.{$r->key}.website"), PHP_URL_HOST))
                    ->url(fn (SourceStatus $r) => config("freshradar.sources.{$r->key}.website"), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')->color('primary'),
                TextColumn::make('role')->label('Rolle')
                    ->state(fn (SourceStatus $r) => match (config("freshradar.sources.{$r->key}.role")) {
                        'score' => 'Fließt in den Score', 'forecast' => 'Prognose', default => 'Nur Anzeige',
                    }),
                TextColumn::make('health')->label('Status')->badge()
                    ->state(fn (SourceStatus $r) => $r->health())
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'current' => 'Aktuell', 'stale' => 'Veraltet', 'error' => 'Fehler', 'not_connected' => 'Nicht verbunden', 'managed' => 'Eigener Bereich (KI-Einschätzung)', default => 'Noch nie abgerufen',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'current' => 'success', 'stale' => 'warning', 'error' => 'danger', 'not_connected' => 'danger', 'managed' => 'info', default => 'gray',
                    }),
                TextColumn::make('access')->label('Zugang')->badge()
                    ->state(fn (SourceStatus $r) => SourceStatus::keyState($r->key) ?? 'none')
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'set' => 'Key hinterlegt', 'missing' => 'Key fehlt', 'optional' => 'ohne Key (kostenlos)', default => 'kein Key nötig',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'set' => 'success', 'missing' => 'danger', 'optional' => 'warning', default => 'gray',
                    })
                    ->description(function (SourceStatus $r) {
                        $name = config("freshradar.sources.{$r->key}.credential");
                        if ($name === null) {
                            return null;
                        }
                        $meta = Credentials::meta($name);
                        if ($meta !== null) {
                            return 'hinterlegt am '.$meta->updated_at->timezone('Europe/Vienna')->format('d.m.Y H:i').($meta->updated_by ? ' von '.\App\Models\User::find($meta->updated_by)?->name : '');
                        }

                        return Credentials::origin($name) === 'env' ? 'aus der Server-Konfiguration' : 'in „Zugang eintragen“ hinterlegen';
                    }),
                TextColumn::make('last_ok_at')->label('Letzte erfolgreiche Aktualisierung')
                    // KI-Zeile: letzter erfolgreicher KI-Lauf statt eines Abrufs
                    ->state(fn (SourceStatus $r) => config("freshradar.sources.{$r->key}.managed_by") === 'ki'
                        ? \App\Modules\FreshRadar\Models\AiRun::where('status', 'ok')->latest('started_at')->value('started_at')
                        : $r->last_ok_at)
                    ->dateTime('d.m.Y H:i', 'Europe/Vienna')->placeholder('Datenlücke – noch nie')
                    ->description(fn (SourceStatus $r) => ($t = config("freshradar.sources.{$r->key}.managed_by") === 'ki'
                        ? \App\Modules\FreshRadar\Models\AiRun::where('status', 'ok')->latest('started_at')->value('started_at')
                        : $r->last_ok_at) ? \Illuminate\Support\Carbon::parse($t)->diffForHumans() : null),
                TextColumn::make('records')->label('Gespeicherte Daten')
                    ->state(function (SourceStatus $r) {
                        $ok = Observation::where('source_key', $r->key)->where('status', 'ok')->count();
                        $gap = Observation::where('source_key', $r->key)->where('status', 'gap')->count();

                        return SourceStatus::isConnectable($r->key) ? number_format($ok, 0, ',', '.').' Werte'.($gap ? ", $gap Lücke(n)" : '') : '–';
                    })
                    ->description(function (SourceStatus $r) {
                        $t = Observation::where('source_key', $r->key)->max('fetched_at');

                        return $t ? 'Stand '.\Illuminate\Support\Carbon::parse($t)->timezone('Europe/Vienna')->format('d.m.Y H:i') : null;
                    }),
                TextColumn::make('last_run_at')->label('Letzter Versuch')
                    ->dateTime('d.m.Y H:i', 'Europe/Vienna')->placeholder('–'),
                TextColumn::make('cadence')->label('Takt')
                    ->state(fn (SourceStatus $r) => $this->cadenceLabel((int) config("freshradar.sources.{$r->key}.cadence_minutes", 60))),
                TextColumn::make('last_error')->label('Fehler / Hinweis')->wrap()
                    ->state(fn (SourceStatus $r) => SourceStatus::isConnectable($r->key) ? $r->last_error : config("freshradar.sources.{$r->key}.not_connected"))
                    ->color('danger')->placeholder('–')
                    ->description(fn (SourceStatus $r) => SourceStatus::isConnectable($r->key) ? null : config("freshradar.sources.{$r->key}.howto")),
            ])
            ->recordActions([
                Action::make('credential')->label('Zugang eintragen')->icon('heroicon-o-key')
                    ->visible(fn (SourceStatus $record) => filled(config("freshradar.sources.{$record->key}.credential")))
                    ->modalHeading(fn (SourceStatus $record) => config('freshradar.credentials.'.config("freshradar.sources.{$record->key}.credential").'.label').' eintragen')
                    ->modalDescription('Der Wert wird verschlüsselt gespeichert und danach nirgends mehr angezeigt – auch nicht Ihnen. Zum Ändern einfach neu eintragen.')
                    ->schema([
                        TextInput::make('secret')->label('Wert')->password()->revealable(false)->required()->autocomplete('off')
                            ->helperText('Hier einfügen, nicht in den Chat schicken.'),
                    ])
                    ->action(function (SourceStatus $record, array $data) {
                        Credentials::set(config("freshradar.sources.{$record->key}.credential"), $data['secret'], auth()->id());
                        Notification::make()->success()->title('Zugang gespeichert')->body('Der Wert ist verschlüsselt hinterlegt und wird nicht mehr angezeigt.')->send();
                    }),
                Action::make('credential_delete')->label('Zugang löschen')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                    ->visible(fn (SourceStatus $record) => ($n = config("freshradar.sources.{$record->key}.credential")) && Credentials::meta($n) !== null)
                    ->action(function (SourceStatus $record) {
                        Credentials::forget(config("freshradar.sources.{$record->key}.credential"));
                        Notification::make()->success()->title('Zugang gelöscht')->send();
                    }),
                Action::make('run')->label('Jetzt abrufen')->icon('heroicon-o-arrow-path')
                    ->visible(fn (SourceStatus $record) => SourceStatus::isConnectable($record->key))
                    ->action(fn (SourceStatus $record) => $this->runSources([$record->key])),
            ])
            ->headerActions([
                Action::make('runAll')->label('Alle jetzt abrufen')->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->action(fn () => $this->runSources(array_keys(array_filter(config('freshradar.sources'), fn ($c) => ! empty($c['collector']))))),
            ])
            ->paginated(false)
            ->poll('30s');
    }

    /** @param list<string> $keys */
    private function runSources(array $keys): void
    {
        @set_time_limit(180);
        $runner = app(CollectorRunner::class);
        $failed = [];
        foreach ($keys as $key) {
            $run = $runner->run($key);
            if ($run->status !== 'ok') {
                $failed[] = (config("freshradar.sources.$key.name", $key)).': '.$run->message;
            }
        }

        $failed === []
            ? Notification::make()->success()->title('Abruf abgeschlossen')->body(count($keys).' Quelle(n) aktualisiert.')->send()
            : Notification::make()->danger()->title('Abruf mit Fehlern')->body(implode("\n", $failed))->persistent()->send();
    }

    private function cadenceLabel(int $minutes): string
    {
        return $minutes >= 60 && $minutes % 60 === 0 ? 'alle '.($minutes / 60).' Std.' : "alle $minutes Min.";
    }
}
