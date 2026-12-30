<?php

namespace App\Filament\Resources\AdEvents;

use App\Filament\Resources\AdEvents\Pages\ListAdEvents;
use App\Models\AdEvent;
use App\Models\PageView;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class AdEventResource extends Resource
{
    protected static ?string $model = AdEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Ad views & clicks';

    protected static ?string $modelLabel = 'ad event';

    protected static ?string $pluralModelLabel = 'Ad views & clicks';

    public static function getEloquentQuery(): Builder
    {
        return User::excludeAnalyticsUser(parent::getEloquentQuery());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M, g:i a', config('app.student_timezone'))
                    ->description(fn (AdEvent $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('kind')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AdEvent::KINDS[$state] ?? $state)
                    ->color(fn (string $state): string => $state === 'click' ? 'success' : 'gray'),
                TextColumn::make('campaign')
                    ->formatStateUsing(fn (string $state): string => AdEvent::CAMPAIGNS[$state] ?? $state),
                TextColumn::make('path')
                    ->label('On page')
                    ->searchable()
                    ->formatStateUsing(fn (?string $state): string => Str::limit(rawurldecode((string) $state), 55))
                    ->tooltip(fn (?string $state): ?string => $state ? rawurldecode($state) : null)
                    ->fontFamily('mono')
                    ->size('sm'),
                TextColumn::make('user.name')
                    ->label('Who')
                    ->placeholder('Guest')
                    ->description(fn (AdEvent $record): string => ($record->user?->email ? $record->user->email.' · ' : '').'Visitor '.substr($record->visitor_id, 0, 8))
                    ->searchable(),
                TextColumn::make('device')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => PageView::DEVICES[$state] ?? '—')
                    ->color('gray'),
                TextColumn::make('browser')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kind')->options(AdEvent::KINDS),
                SelectFilter::make('campaign')->options(AdEvent::CAMPAIGNS),
                SelectFilter::make('device')->options(PageView::DEVICES),
                TernaryFilter::make('user_id')
                    ->label('Who')
                    ->nullable()
                    ->trueLabel('Signed-in students')
                    ->falseLabel('Guests'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdEvents::route('/'),
        ];
    }
}
