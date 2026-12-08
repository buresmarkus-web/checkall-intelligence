<?php

namespace App\Filament\Pages;

use App\Modules\FreshRadar\Models\Product;
use App\Modules\FreshRadar\Models\Score;
use App\Modules\FreshRadar\Risk\Labels;
use App\Modules\FreshRadar\Risk\ScoreRunner;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * FreshRadar Übersicht: Lage, Anfälligkeit, Wichtigkeit und Dringlichkeit aller Sorten – mit Quelle und Stand im Detail.
 */
class FreshRadarUebersicht extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Obst & Gemüse';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Obst & Gemüse';

    protected static ?string $slug = 'freshradar';

    protected string $view = 'filament.pages.freshradar-uebersicht';

    public function getTitle(): string
    {
        return 'Obst & Gemüse';
    }

    /** @return array{counts:array<string,int>,at:?string,methodology:?string} */
    public function summary(): array
    {
        $latest = Score::max('calculated_at');
        if ($latest === null) {
            return ['counts' => [], 'at' => null, 'methodology' => null];
        }
        $rows = Score::where('calculated_at', $latest)->get(['level', 'methodology']);

        return [
            'counts' => $rows->groupBy('level')->map->count()->all(),
            'at' => \Illuminate\Support\Carbon::parse($latest)->timezone('Europe/Vienna')->format('d.m.Y H:i'),
            'methodology' => $rows->first()?->methodology,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Product::query()
                ->select('fresh_products.*', 's.level as lvl', 's.score as lscore', 's.urgency as urg', 's.impact as imp', 's.coverage as cov', 's.result as res')
                ->leftJoin('fresh_scores as s', function ($j) {
                    $j->on('s.product_id', '=', 'fresh_products.id')
                        ->whereRaw('s.id = (select max(id) from fresh_scores where product_id = fresh_products.id and market = ?)', [\App\Support\Market::current()]);   // jüngste Berechnung des aktuellen Marktes
                })
                ->where('fresh_products.active', true)
                ->orderByRaw("case s.urgency when 'now' then 0 when 'high' then 1 when 'data' then 2 when 'watch' then 3 when 'normal' then 4 else 5 end")
                ->orderByDesc('s.score'))
            ->columns([
                TextColumn::make('name_de')->label('Sorte')->searchable()
                    ->formatStateUsing(fn ($state, $record) => trim(($record->icon ?? '').' '.$state))
                    ->description(fn ($record) => $record->family),
                TextColumn::make('lvl')->label('Lage jetzt')->badge()
                    ->formatStateUsing(fn ($state) => Labels::LEVEL[$state] ?? 'Nicht berechnet')
                    ->color(fn ($state) => match ($state) {
                        'stable' => 'success', 'watch' => 'warning', 'elevated' => \Filament\Support\Colors\Color::Orange, 'critical' => 'danger', default => 'gray',
                    })
                    ->description(fn ($record) => $this->res($record)['headline'] ?? null)->wrap()->width('26rem'),
                TextColumn::make('anf')->label('Anfälligkeit')->badge()
                    ->state(fn ($record) => $this->res($record)['vulnerability']['label'] ?? null)
                    ->formatStateUsing(fn ($state) => $state ? ucfirst($state) : '–')
                    ->color(fn ($state) => match ($state) {
                        'hoch' => 'danger', 'mittel' => 'warning', 'niedrig' => 'success', default => 'gray',
                    }),
                TextColumn::make('herkunft')->label('Herkunft jetzt')
                    ->state(fn ($record) => ($a = $this->res($record)['region'] ?? null) ? Labels::flag($a['country'] ?? null).' '.$a['label'] : '–')
                    ->description(fn ($record) => ($a = $this->res($record)['region'] ?? null) ? ($a['type'] === 'at' ? 'Österreich (Saison)' : 'Import') : null),
                TextColumn::make('imp')->label('Wichtigkeit')->badge()
                    ->state(fn ($record) => $this->res($record)['impact']['level'] ?? null)
                    ->formatStateUsing(fn ($state) => Labels::IMPACT[$state] ?? '–')
                    ->color(fn ($state) => match ($state) {
                        'high' => 'primary', 'mid' => 'info', default => 'gray',
                    }),
                TextColumn::make('urg')->label('Handlung')->badge()
                    ->formatStateUsing(fn ($state) => Labels::URGENCY[$state] ?? '–')
                    ->color(fn ($state) => match ($state) {
                        'now' => 'danger', 'high' => \Filament\Support\Colors\Color::Orange, 'watch' => 'warning', 'normal' => 'success', default => 'gray',
                    }),
                TextColumn::make('cov')->label('Datenlage')->badge()
                    ->formatStateUsing(fn ($state) => $state === null ? '–' : ($state >= 0.9 ? 'Hoch' : ($state >= 0.6 ? 'Mittel' : 'Eingeschränkt')))
                    ->color(fn ($state) => match (true) {
                        $state === null => 'gray', $state >= 0.9 => 'success', $state >= 0.6 => 'warning', default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('category')->label('Kategorie')->options(['obst' => 'Obst', 'gemuese' => 'Gemüse'])
                    ->query(fn (Builder $q, array $data) => filled($data['value']) ? $q->where('fresh_products.category', $data['value']) : $q),
                SelectFilter::make('level')->label('Lage')->options(Labels::LEVEL)
                    ->query(fn (Builder $q, array $data) => filled($data['value']) ? $q->where('s.level', $data['value']) : $q),
                SelectFilter::make('urgency')->label('Handlung')->options(Labels::URGENCY)
                    ->query(fn (Builder $q, array $data) => filled($data['value']) ? $q->where('s.urgency', $data['value']) : $q),
            ])
            ->recordActions([
                Action::make('details')->label('Details')->icon('heroicon-o-magnifying-glass')->slideOver()
                    ->modalHeading(fn ($record) => trim(($record->icon ?? '').' '.$record->name_de))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Schließen')
                    ->modalContent(fn ($record) => view('filament.pages.partials.freshradar-detail', [
                        'r' => $this->res($record), 'product' => $record, 'at' => $record->latestScore?->calculated_at,
                        'reference' => app(\App\Modules\FreshRadar\Services\ReferenceData::class)->forProduct($record, $this->res($record)),
                    ])),
            ])
            ->headerActions([
                Action::make('calc')->label('Jetzt berechnen')->icon('heroicon-o-calculator')
                    ->action(function () {
                        $n = app(ScoreRunner::class)->run();
                        Notification::make()->success()->title('Berechnung abgeschlossen')->body("$n Sorten neu bewertet.")->send();
                    }),
            ])
            ->paginated(false)
            ->emptyStateHeading('Noch keine Berechnung')
            ->emptyStateDescription('Zuerst unter „Datenquellen“ alle Quellen abrufen, dann hier „Jetzt berechnen“.');
    }

    /** Klima & Seewege für die Übersicht (Referenz, nicht im Score). */
    public function climate(): array
    {
        return app(\App\Modules\FreshRadar\Services\ReferenceData::class)->climate();
    }

    private array $cache = [];

    private function res($record): array
    {
        $raw = $record->res ?? null;
        if ($raw === null) {
            return [];
        }

        return $this->cache[$record->id] ??= is_array($raw) ? $raw : ((new \App\Casts\CompressedJson)->get(null, 'res', $raw, []) ?: []);
    }
}
