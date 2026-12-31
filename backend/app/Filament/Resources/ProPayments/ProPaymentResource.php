<?php

namespace App\Filament\Resources\ProPayments;

use App\Filament\Resources\ProPayments\Pages\ListProPayments;
use App\Models\ProPayment;
use App\Services\BkashPayments;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Pro payments by bKash: claims that matched an SMS were approved by themselves; the rest wait here for the admin.
 */
class ProPaymentResource extends Resource
{
    protected static ?string $model = ProPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Pro payments';

    protected static ?string $modelLabel = 'Pro payment';

    public static function getNavigationBadge(): ?string
    {
        $waiting = ProPayment::query()->where('status', 'pending')->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'sms']))
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M, g:i a', config('app.student_timezone'))
                    ->description(fn (ProPayment $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Student')
                    ->description(fn (ProPayment $record): string => (string) $record->user?->email)
                    ->searchable(),
                TextColumn::make('trx_id')->label('TrxID')->fontFamily('mono')->copyable()->searchable(),
                TextColumn::make('sender')->label('Their number')->placeholder('—'),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state): string => 'Tk '.number_format((float) $state))
                    ->placeholder('Not set')
                    ->tooltip('Counted in the earnings above. Set it with "Edit" when there is no bKash SMS.'),
                TextColumn::make('sms.amount')
                    ->label('bKash SMS')
                    ->formatStateUsing(fn ($state, ProPayment $record): string => 'Tk '.$state.($record->sms?->sender ? ' from '.$record->sms->sender : ''))
                    ->placeholder('No SMS yet'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ProPayment::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('note')->wrap()->placeholder('—')->size('sm'),
                TextColumn::make('user.pro_until')
                    ->label('Pro until')
                    ->date('j M Y')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(ProPayment::STATUSES),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (ProPayment $record): bool => $record->status !== 'approved')
                    ->modalDescription(fn (ProPayment $record): string => "Give {$record->user?->name} {$record->days} days of Pro? Check the payment in your bKash app first.")
                    ->schema([
                        TextInput::make('amount')->label('Money received (Tk)')->numeric()->minValue(0)->maxValue(100000)->required()
                            ->default(fn (ProPayment $record) => $record->amount ?? $record->sms?->amount ?? BkashPayments::price())
                            ->helperText('Counted in the earnings.'),
                    ])
                    ->action(function (ProPayment $record, array $data): void {
                        $record->forceFill(['amount' => $data['amount']])->save();
                        app(BkashPayments::class)->approve($record, 'Approved by the admin');
                        Notification::make()->title('Pro is on')->success()->send();
                    }),
                Action::make('edit')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('gray')
                    ->modalHeading('Correct this payment')
                    ->modalDescription('For a student who typed something else (such as their phone number) instead of the TrxID: write what you checked in bKash. Pro is not changed.')
                    ->fillForm(fn (ProPayment $record): array => [
                        'trx_id' => $record->trx_id,
                        'amount' => $record->amount ?? $record->sms?->amount,
                        'sender' => $record->sender,
                        'note' => $record->note,
                    ])
                    ->schema([
                        TextInput::make('trx_id')->label('TrxID (any text, no format check)')->required()->maxLength(20)
                            ->unique(ProPayment::class, 'trx_id', ignoreRecord: true),
                        TextInput::make('amount')->label('Money received (Tk)')->numeric()->minValue(0)->maxValue(100000),
                        TextInput::make('sender')->label('Their bKash number')->maxLength(20),
                        TextInput::make('note')->label('Note')->maxLength(200),
                    ])
                    ->action(function (ProPayment $record, array $data): void {
                        $record->forceFill([
                            'trx_id' => trim($data['trx_id']),
                            'amount' => filled($data['amount'] ?? null) ? $data['amount'] : null,
                            'sender' => filled($data['sender'] ?? null) ? trim($data['sender']) : null,
                            'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
                        ])->save();
                        Notification::make()->title('Payment updated')->success()->send();
                    }),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->visible(fn (ProPayment $record): bool => $record->status === 'approved')
                    ->requiresConfirmation()
                    ->modalDescription(fn (ProPayment $record): string => "Take back this payment? {$record->days} days come off {$record->user?->name}'s Pro.")
                    ->schema([TextInput::make('note')->label('Reason')->maxLength(200)])
                    ->action(fn (ProPayment $record, array $data) => app(BkashPayments::class)->revoke($record, $data['note'] ?? null)),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (ProPayment $record): bool => $record->isPending())
                    ->schema([TextInput::make('note')->label('Reason (the admin sees it)')->maxLength(200)])
                    ->action(fn (ProPayment $record, array $data) => app(BkashPayments::class)->reject($record, $data['note'] ?? null)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProPayments::route('/'),
        ];
    }
}
