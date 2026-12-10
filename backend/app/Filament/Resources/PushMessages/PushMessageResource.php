<?php

namespace App\Filament\Resources\PushMessages;

use App\Filament\Resources\PushMessages\Pages\ListPushMessages;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PushMessageResource extends Resource
{
    protected static ?string $model = PushMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Push notifications';

    protected static ?string $modelLabel = 'push notification';

    protected static ?string $slug = 'push-notifications';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Notification')->wrap()->searchable()
                    ->description(fn (PushMessage $record): string => $record->body),
                TextColumn::make('topics')->label('To')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'all' ? 'Everyone' : (PushSubscription::TOPICS[$state][0] ?? $state)),
                IconColumn::make('automatic')->label('Auto')->boolean()->tooltip('Sent by itself (new notice, daily quiz, live exam)'),
                TextColumn::make('sent')->numeric()->sortable(),
                TextColumn::make('clicks')->label('Opened')->numeric()->sortable()
                    ->description(fn (PushMessage $record): string => $record->sent ? round($record->clicks / $record->sent * 100, 1).'%' : '—'),
                TextColumn::make('failed')->numeric()->color('gray')->tooltip('Browsers that turned notifications off (removed)'),
                TextColumn::make('url')->label('Opens')->color('gray')->limit(40)
                    ->url(fn (PushMessage $record): string => $record->url, shouldOpenInNewTab: true),
                TextColumn::make('sent_at')->label('Sent')->since()->sortable()
                    ->placeholder('Waiting (keys not set?)'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPushMessages::route('/'),
        ];
    }
}
