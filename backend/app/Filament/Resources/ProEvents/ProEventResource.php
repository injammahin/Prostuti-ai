<?php

namespace App\Filament\Resources\ProEvents;

use App\Filament\Resources\ProEvents\Pages\ListProEvents;
use App\Models\ProEvent;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Everything visitors did around Pro: who saw the popup, who clicked "Get Pro", who opened a locked page or the payment page.
 */
class ProEventResource extends Resource
{
    protected static ?string $model = ProEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCursorArrowRays;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Pro activity';

    protected static ?string $modelLabel = 'Pro activity';

    protected static ?string $pluralModelLabel = 'Pro activity';

    protected static ?string $slug = 'pro-activity';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $today = ProEvent::query()->where('created_at', '>=', now()->startOfDay())->count();

        return $today > 0 ? number_format($today) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M, g:i:s a', config('app.student_timezone'))
                    ->description(fn (ProEvent $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Who')
                    ->placeholder('Visitor (not logged in)')
                    ->description(fn (ProEvent $record): ?string => $record->user?->email ?? ($record->visitor_id ? 'ID '.substr($record->visitor_id, 0, 8) : null))
                    ->searchable(['name', 'email']),
                TextColumn::make('event')
                    ->label('What they did')
                    ->formatStateUsing(fn (ProEvent $record): string => $record->label())
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_ends_with($state, '_click'), $state === 'pro_submit' => 'success',
                        str_ends_with($state, '_close'), $state === 'pro_submit_error' => 'danger',
                        str_contains($state, 'pro_') => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('place')->label('Where')->placeholder('—')->toggleable(),
                TextColumn::make('path')->label('Page')->formatStateUsing(fn (?string $state): string => Str::limit(rawurldecode((string) $state), 40))->tooltip(fn (ProEvent $record): ?string => $record->path ? rawurldecode($record->path) : null)->placeholder('—'),
                TextColumn::make('meta')
                    ->label('Details')
                    ->state(fn (ProEvent $record): string => collect($record->meta ?? [])->except('place')->map(fn ($value, $key): string => "{$key}: {$value}")->implode(' · '))
                    ->placeholder('—')
                    ->limit(60)
                    ->toggleable(),
                TextColumn::make('device')->label('Device')->badge()->color('gray')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label('What they did')
                    ->options(ProEvent::LABELS)
                    ->multiple(),
                TernaryFilter::make('user_id')
                    ->label('Who')
                    ->nullable()
                    ->trueLabel('Logged-in students')
                    ->falseLabel('Visitors not logged in'),
                SelectFilter::make('device')->options(['mobile' => 'Mobile', 'desktop' => 'Desktop']),
                Filter::make('created_at')
                    ->schema([DatePicker::make('from')->label('From'), DatePicker::make('until')->label('Until')])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProEvents::route('/'),
        ];
    }
}
