<?php

namespace App\Filament\Resources\AdmissionInstitutions\Tables;

use App\Models\AdmissionInstitution;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdmissionInstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name_en')
                    ->label('University or cluster')
                    ->description(fn (AdmissionInstitution $record): string => $record->name_bn)
                    ->searchable(['name_en', 'name_bn', 'code']),
                TextColumn::make('admission_type')
                    ->label('Admission')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'cluster' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => AdmissionInstitution::TYPES[$state] ?? $state),
                TextColumn::make('units_count')->label('Units')->counts('units'),
                TextColumn::make('members_count')->label('Member universities')->counts('members')->placeholder('—'),
                TextColumn::make('official_url')->label('Official site')->limit(30)->placeholder('Not added'),
                ToggleColumn::make('is_active')->label('In portal'),
            ])
            ->filters([
                SelectFilter::make('admission_type')->label('Admission')->options(AdmissionInstitution::TYPES),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
