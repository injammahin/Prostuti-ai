<?php

namespace App\Filament\Resources\Feedback\Tables;

use App\Filament\Resources\Feedback\FeedbackResource;
use App\Models\Feedback;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class FeedbackTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->recordClasses(fn (Feedback $record): ?string => $record->status === 'new' && $record->message ? 'bg-primary-50/60 dark:bg-white/5' : null)
            ->columns([
                TextColumn::make('kind')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Feedback::KINDS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'site' => 'warning',
                        'exam' => 'primary',
                        'feedback' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('rating')
                    ->label('Rating')
                    ->state(fn (Feedback $record): string => match (true) {
                        $record->rating !== null => FeedbackResource::stars($record->rating),
                        $record->helpful !== null => $record->helpful ? '👍 Helpful' : '👎 Not helpful',
                        default => Feedback::CATEGORIES[$record->category] ?? '—',
                    })
                    ->color(fn (Feedback $record): string => match (true) {
                        $record->rating !== null => $record->rating >= 4 ? 'success' : ($record->rating <= 2 ? 'danger' : 'warning'),
                        $record->helpful === false, $record->category === 'bug', $record->category === 'wrong' => 'danger',
                        default => 'gray',
                    })
                    ->weight('bold'),
                TextColumn::make('message')
                    ->label('What they said')
                    ->placeholder('—')
                    ->limit(60)
                    ->tooltip(fn (Feedback $record): ?string => $record->message)
                    ->searchable(),
                TextColumn::make('path')
                    ->label('Page / exam')
                    ->state(fn (Feedback $record): ?string => $record->context ?: $record->path)
                    ->description(fn (Feedback $record): ?string => $record->context && $record->path ? Str::limit(rawurldecode($record->path), 55) : null)
                    ->formatStateUsing(fn (?string $state): string => Str::limit(rawurldecode((string) $state), 55))
                    ->size('sm')
                    ->placeholder('—')
                    ->searchable(['path', 'context']),
                TextColumn::make('user.name')
                    ->label('Who')
                    ->placeholder('Guest')
                    ->description(fn (Feedback $record): ?string => $record->email)
                    ->icon(fn (Feedback $record): Heroicon => match ($record->device) {
                        'mobile' => Heroicon::OutlinedDevicePhoneMobile,
                        'tablet' => Heroicon::OutlinedDeviceTablet,
                        default => Heroicon::OutlinedComputerDesktop,
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Feedback::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'info',
                        'done' => 'success',
                        default => 'gray',
                    }),
                IconColumn::make('featured')
                    ->label('On website')
                    ->boolean()
                    ->trueIcon(Heroicon::Star)
                    ->falseIcon(Heroicon::OutlinedStar)
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->tooltip(fn (Feedback $record): string => $record->featured ? 'Shown on the home & about pages' : ($record->rating ? 'Not shown' : 'Only star ratings can be shown'))
                    ->action(fn (Feedback $record) => $record->rating !== null ? $record->update(['featured' => ! $record->featured]) : null),
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M, g:i a', config('app.student_timezone'))
                    ->description(fn (Feedback $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('rating')->label('Stars')->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']),
                SelectFilter::make('category')->label('Feedback type')->options(Feedback::CATEGORIES),
                SelectFilter::make('status')->options(Feedback::STATUSES),
                TernaryFilter::make('featured')->label('On website'),
                SelectFilter::make('helpful')->label('Page vote')->options([1 => '👍 Helpful', 0 => '👎 Not helpful']),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (Feedback $record): string => Feedback::KINDS[$record->kind] ?? 'Review')
                    ->schema([
                        Section::make()
                            ->schema([
                                TextEntry::make('rating')
                                    ->label('Rating')
                                    ->state(fn (Feedback $record): string => $record->rating !== null ? FeedbackResource::stars($record->rating)."  ({$record->rating}/5)" : ($record->helpful !== null ? ($record->helpful ? '👍 Helpful' : '👎 Not helpful') : (Feedback::CATEGORIES[$record->category] ?? '—')))
                                    ->size('lg')
                                    ->weight('bold')
                                    ->color('warning'),
                                TextEntry::make('message')
                                    ->label('What they said')
                                    ->placeholder('No message')
                                    ->prose(),
                            ]),
                        Grid::make(2)->schema([
                            TextEntry::make('user.name')->label('Who')->placeholder('Guest'),
                            TextEntry::make('email')->label('Email (for a reply)')->placeholder('—')->copyable()
                                ->url(fn (Feedback $record): ?string => $record->email ? "mailto:{$record->email}" : null),
                            TextEntry::make('context')->label('Exam')->placeholder('—'),
                            TextEntry::make('path')->label('Page')->placeholder('—')
                                ->url(fn (Feedback $record): ?string => $record->path ? url($record->path) : null, shouldOpenInNewTab: true),
                            TextEntry::make('device')->label('Device')->placeholder('—'),
                            TextEntry::make('created_at')->label('When')->dateTime('j M Y, g:i a', config('app.student_timezone')),
                        ]),
                    ]),
                Action::make('feature')
                    ->label(fn (Feedback $record): string => $record->featured ? 'Hide from website' : 'Show on website')
                    ->icon(fn (Feedback $record): Heroicon => $record->featured ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedStar)
                    ->color(fn (Feedback $record): string => $record->featured ? 'gray' : 'warning')
                    ->iconButton()
                    ->tooltip(fn (Feedback $record): string => $record->featured ? 'Hide from website' : 'Show on home & about pages')
                    ->visible(fn (Feedback $record): bool => $record->rating !== null)
                    ->action(fn (Feedback $record) => $record->update(['featured' => ! $record->featured])),
                Action::make('markDone')
                    ->label('Fixed')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Feedback $record): bool => $record->status !== 'done' && $record->message !== null)
                    ->action(fn (Feedback $record) => $record->update(['status' => 'done'])),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Delete'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('feature')
                        ->label('Show on website')
                        ->icon(Heroicon::OutlinedStar)
                        ->action(fn (Collection $records) => $records->whereNotNull('rating')->each->update(['featured' => true])),
                    BulkAction::make('unfeature')
                        ->label('Hide from website')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (Collection $records) => $records->each->update(['featured' => false])),
                    BulkAction::make('markDone')
                        ->label('Mark as fixed / answered')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'done'])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
