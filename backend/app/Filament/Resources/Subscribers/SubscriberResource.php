<?php

namespace App\Filament\Resources\Subscribers;

use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Filament\Resources\Users\Actions\EmailStudentsAction;
use App\Models\Subscriber;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Guests who gave their email in the "get updates by email" box. Email them from here like students.
 */
class SubscriberResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAtSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Email subscribers';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Subscriber::query()->whereNull('emails_unsubscribed_at')->count();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable()->copyable()->weight('bold'),
                TextColumn::make('exam')
                    ->label('Preparing for')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Subscriber::EXAMS[$state] ?? '—')
                    ->placeholder('—'),
                TextColumn::make('source')->label('Signed up on')->size('sm')->placeholder('—')->searchable(),
                TextColumn::make('emails_unsubscribed_at')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Subscriber $record): string => $record->emails_unsubscribed_at ? 'Unsubscribed' : 'Subscribed')
                    ->color(fn (string $state): string => $state === 'Subscribed' ? 'success' : 'gray'),
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y, g:i a', config('app.student_timezone'))
                    ->description(fn (Subscriber $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('exam')->label('Preparing for')->options(Subscriber::EXAMS),
                TernaryFilter::make('emails_unsubscribed_at')->label('Unsubscribed')->nullable(),
            ])
            ->recordActions([
                DeleteAction::make()->iconButton()->tooltip('Delete'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    EmailStudentsAction::make('subscribers'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscribers::route('/'),
        ];
    }
}
