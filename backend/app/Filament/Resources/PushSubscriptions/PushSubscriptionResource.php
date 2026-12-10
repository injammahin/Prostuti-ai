<?php

namespace App\Filament\Resources\PushSubscriptions;

use App\Filament\Resources\PushSubscriptions\Pages\ListPushSubscriptions;
use App\Models\PushSubscription;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Everyone who turned notifications on: the student (or "Guest"), the device, the topics they follow and how many
 * notifications they got today. A browser shows no name: guests are only known by their device.
 */
class PushSubscriptionResource extends Resource
{
    protected static ?string $model = PushSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 21;

    protected static ?string $navigationLabel = 'Push subscribers';

    protected static ?string $modelLabel = 'push subscriber';

    protected static ?string $slug = 'push-subscribers';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return number_format(PushSubscription::query()->count());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name,email'))
            ->columns([
                TextColumn::make('user.name')->label('Who')->placeholder('Guest')->searchable()
                    ->description(fn (PushSubscription $record): ?string => $record->user?->email),
                TextColumn::make('device')->badge()->color('gray')->placeholder('—')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('endpoint')->label('Browser')->color('gray')
                    ->formatStateUsing(fn (string $state): string => match (true) {
                        str_contains($state, 'fcm.googleapis.com') => 'Chrome / Android',
                        str_contains($state, 'mozilla') => 'Firefox',
                        str_contains($state, 'push.apple.com') => 'Safari / iPhone',
                        str_contains($state, 'notify.windows.com') => 'Edge',
                        default => 'Other',
                    }),
                TextColumn::make('topics')->label('Follows')->badge()
                    ->formatStateUsing(fn (string $state): string => PushSubscription::TOPICS[$state][0] ?? $state),
                TextColumn::make('sent_that_day')->label('Got today')->numeric()
                    ->state(fn (PushSubscription $record): int => $record->sent_on?->isToday() ? $record->sent_that_day : 0),
                TextColumn::make('created_at')->label('Subscribed')->since()->sortable()
                    ->tooltip(fn (PushSubscription $record): string => $record->created_at->timezone('Asia/Dhaka')->format('j M Y, g:i A')),
            ])
            ->filters([
                SelectFilter::make('topic')->label('Follows')
                    ->options(collect(PushSubscription::TOPICS)->map(fn (array $topic): string => $topic[0])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value']) ? $query->whereJsonContains('topics', $data['value']) : $query),
                TernaryFilter::make('user_id')->label('Account')->nullable()->trueLabel('Students')->falseLabel('Guests'),
                SelectFilter::make('device')->options(['mobile' => 'Mobile', 'tablet' => 'Tablet', 'desktop' => 'Desktop']),
            ])
            ->recordActions([
                DeleteAction::make()->label('Remove')->modalDescription('This browser stops getting notifications. It can turn them on again from the site.'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPushSubscriptions::route('/'),
        ];
    }
}
