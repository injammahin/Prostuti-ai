<?php

namespace App\Filament\Resources\BkashSms;

use App\Filament\Resources\BkashSms\Pages\ListBkashSms;
use App\Models\BkashSms;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Every bKash "money received" SMS the admin's phone forwarded, and the claim it matched.
 */
class BkashSmsResource extends Resource
{
    protected static ?string $model = BkashSms::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'bKash SMS';

    protected static ?string $modelLabel = 'bKash SMS';

    protected static ?string $pluralModelLabel = 'bKash SMS';

    protected static ?string $slug = 'bkash-sms';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('payment.user'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Arrived')
                    ->dateTime('j M, g:i a', config('app.student_timezone'))
                    ->description(fn (BkashSms $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('amount')->label('Tk')->sortable(),
                TextColumn::make('sender')->label('From')->placeholder('—')->searchable(),
                TextColumn::make('trx_id')->label('TrxID')->fontFamily('mono')->copyable()->searchable(),
                TextColumn::make('payment.user.name')->label('Claimed by')->placeholder('Nobody yet'),
                TextColumn::make('text')->label('SMS')->limit(60)->tooltip(fn (BkashSms $record): string => $record->text)->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('pro_payment_id')
                    ->label('Claimed')
                    ->nullable()
                    ->trueLabel('Claimed by a student')
                    ->falseLabel('Nobody claimed yet'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBkashSms::route('/'),
        ];
    }
}
