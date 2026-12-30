<?php

namespace App\Filament\Resources\LiveExams\RelationManagers;

use App\Models\LiveExamInterest;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InterestsRelationManager extends RelationManager
{
    protected static string $relationship = 'interests';

    protected static ?string $title = 'Interested (clicked "interested")';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user:id,name,email'))
            ->columns([
                TextColumn::make('source')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('user.name')
                    ->label('Who')
                    ->state(fn (LiveExamInterest $record): string => $record->user?->name ?? 'Guest')
                    ->description(fn (LiveExamInterest $record): ?string => $record->user?->email),
                TextColumn::make('created_at')
                    ->label('When (BD)')
                    ->timezone('Asia/Dhaka')
                    ->dateTime('d M Y · g:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('source')
                    ->options(fn (): array => LiveExamInterest::query()->whereNotNull('source')->distinct()->pluck('source', 'source')->all()),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Nobody has clicked "interested" yet')
            ->emptyStateIcon('heroicon-o-hand-thumb-up');
    }
}
