<?php

namespace App\Filament\Resources\EmailCampaigns;

use App\Filament\Resources\EmailCampaigns\Pages\ListEmailCampaigns;
use App\Models\EmailCampaign;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Emails sent from the Students list: what was sent, to how many, and how many went out. New ones are written there.
 */
class EmailCampaignResource extends Resource
{
    protected static ?string $model = EmailCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Email campaigns';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('created_at')->label('Sent')->dateTime('j M Y, g:i a')->sortable(),
                TextColumn::make('subject')->wrap()->searchable()
                    ->description(fn (EmailCampaign $record): string => $record->button_url ? "Button → {$record->button_url}" : Str::limit($record->body, 80)),
                TextColumn::make('recipients')->label('Selected')->numeric(),
                TextColumn::make('sent')->numeric()->color('success'),
                TextColumn::make('failed')->numeric()->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('skipped')->label('Unsubscribed')->numeric()->color('gray'),
                TextColumn::make('finished_at')->label('Status')->badge()
                    ->getStateUsing(fn (EmailCampaign $record): string => $record->finished_at ? 'Done' : 'Sending…')
                    ->color(fn (string $state): string => $state === 'Done' ? 'success' : 'warning'),
            ])
            ->emptyStateHeading('No emails sent yet')
            ->emptyStateDescription('Go to Students, tick the students (or filter "Not active for"), then press "Send email".');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailCampaigns::route('/'),
        ];
    }
}
