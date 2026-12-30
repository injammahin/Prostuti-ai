<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Actions\EmailStudentsAction;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withMax(['tokens' => fn (Builder $tokens): Builder => $tokens->where('name', 'web')], 'last_used_at'))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100, 'all'])
            ->defaultPaginationPageOption(10)
            ->persistRecordsPerPageInSession(false)
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('phone')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('track')
                    ->label('Portal')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'university' ? 'info' : 'gray')
                    ->formatStateUsing(fn (?string $state): string => $state === 'university' ? 'University admission' : 'Job')
                    ->placeholder('Job'),
                TextColumn::make('main_exam')
                    ->label('Preparing for')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => UserForm::EXAMS[$state] ?? (string) $state),
                IconColumn::make('has_google')
                    ->label('Google')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->google_id !== null)
                    ->toggleable(),
                // Signing in sets last_login_at, but students stay signed in for weeks: every request they make
                // stamps their token's last_used_at, so the later of the two is when they were last on the site. Only
                // their own sign-in tokens ("web") count, not the admin's "Log in as".
                TextColumn::make('tokens_max_last_used_at')
                    ->label('Last active')
                    ->getStateUsing(fn (User $record): ?Carbon => collect([$record->last_login_at, $record->tokens_max_last_used_at ? Carbon::parse($record->tokens_max_last_used_at) : null])->filter()->max())
                    ->since()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('tokens_max_last_used_at', $direction)->orderBy('last_login_at', $direction))
                    ->placeholder('Never'),
                TextColumn::make('pro_until')
                    ->label('Pro')
                    ->badge()
                    ->getStateUsing(fn (User $record): ?string => $record->pro_until?->isFuture() ? 'Pro until '.$record->pro_until->format('j M') : ($record->pro_until ? 'Ended '.$record->pro_until->format('j M') : null))
                    ->color(fn (User $record): string => $record->pro_until?->isFuture() ? 'success' : 'gray')
                    ->sortable()
                    ->placeholder('Free'),
                TextColumn::make('created_at')
                    ->label('Joined')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('track')
                    ->label('Portal')
                    ->options(['job' => 'Job', 'university' => 'University admission']),
                SelectFilter::make('main_exam')
                    ->label('Preparing for')
                    ->options(UserForm::EXAMS),
                // Students who have not been back: pick them, then "Send email".
                SelectFilter::make('inactive')
                    ->label('Not active for')
                    ->options([1 => '1+ day', 3 => '3+ days', 7 => '7+ days', 14 => '14+ days', 30 => '30+ days'])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        $since = now()->subDays((int) $data['value']);

                        return $query
                            ->where(fn (Builder $q): Builder => $q->whereNull('last_login_at')->orWhere('last_login_at', '<', $since))
                            ->whereDoesntHave('tokens', fn (Builder $tokens): Builder => $tokens->where('name', 'web')->where('last_used_at', '>=', $since));
                    }),
                SelectFilter::make('pro')
                    ->label('Pro')
                    ->options(['active' => 'Pro now', 'ended' => 'Pro ended', 'never' => 'Never Pro'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'active' => $query->where('pro_until', '>', now()),
                        'ended' => $query->where('pro_until', '<=', now()),
                        'never' => $query->whereNull('pro_until'),
                        default => $query,
                    }),
                TernaryFilter::make('emails_unsubscribed_at')
                    ->label('Email unsubscribed')
                    ->nullable(),
            ])
            ->recordActions([
                UserResource::loginAsAction(),
                ActionGroup::make([
                    Action::make('givePro')
                        ->label(fn (User $record): string => $record->pro_until?->isFuture() ? 'Extend Pro' : 'Give Pro')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('success')
                        ->schema([TextInput::make('days')->label('Days of Pro')->numeric()->minValue(1)->maxValue(3650)->default(30)->required()])
                        ->action(function (User $record, array $data): void {
                            $record->extendPro((int) $data['days']);
                            Notification::make()->title("{$record->name} is Pro until ".$record->pro_until->format('j M Y'))->success()->send();
                        }),
                    Action::make('endPro')
                        ->label('End Pro')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->visible(fn (User $record): bool => (bool) $record->pro_until?->isFuture())
                        ->requiresConfirmation()
                        ->modalDescription('Pro stops now. Their payments stay in the list.')
                        ->action(fn (User $record) => $record->forceFill(['pro_until' => null])->save()),
                ])
                    ->label(fn (User $record): string => $record->pro_until?->isFuture() ? 'Pro ✓' : 'Pro')
                    ->icon(fn (User $record): Heroicon => $record->pro_until?->isFuture() ? Heroicon::Star : Heroicon::OutlinedStar)
                    ->color(fn (User $record): string => $record->pro_until?->isFuture() ? 'warning' : 'primary')
                    ->button()->size('sm'),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                EmailStudentsAction::make(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
