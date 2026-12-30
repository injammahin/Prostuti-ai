<?php

namespace App\Filament\Resources\SearchLogs\Tables;

use App\Models\SearchLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SearchLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M, g:i a', config('app.student_timezone'))
                    ->description(fn (SearchLog $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('query')
                    ->label('Searched for')
                    ->searchable(['query', 'normalized'])
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('results')
                    ->label('Results')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn (?int $state): string => $state === 0 ? 'danger' : 'success')
                    ->formatStateUsing(fn (?int $state): string => $state === 0 ? 'No results' : (string) $state)
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Where')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => SearchLog::SOURCES[$state] ?? $state),
                TextColumn::make('user.name')
                    ->label('Who')
                    ->placeholder('Guest')
                    ->toggleable(),
                TextColumn::make('path')
                    ->label('Page')
                    ->fontFamily('mono')
                    ->size('sm')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('no_results')
                    ->label('Only searches with no results')
                    ->query(fn (Builder $query): Builder => $query->where('results', 0)),
                SelectFilter::make('source')->label('Where')->options(SearchLog::SOURCES),
            ]);
    }
}
