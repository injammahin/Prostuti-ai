<?php

namespace App\Filament\Resources\LiveExams\RelationManagers;

use App\Models\LiveExamSubmission;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Exam Submissions & National Rank Log';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state ? "#{$state}" : 'Pending')
                    ->color(fn ($state): string => match (true) {
                        $state === 1 => 'warning',
                        $state !== null && $state <= 10 => 'success',
                        $state !== null => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('score')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('correct')
                    ->label('Correct')
                    ->numeric()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('wrong')
                    ->label('Wrong')
                    ->numeric()
                    ->color('danger')
                    ->sortable(),
                TextColumn::make('unanswered')
                    ->label('Skipped')
                    ->numeric(),
                TextColumn::make('used_seconds')
                    ->label('Time Used')
                    ->formatStateUsing(fn (int $state): string => sprintf('%dm %02ds', intdiv($state, 60), $state % 60))
                    ->sortable(),
                IconColumn::make('result_sent_at')
                    ->label('Rank Email')
                    ->boolean()
                    ->state(fn (LiveExamSubmission $record): bool => $record->result_sent_at !== null),
                TextColumn::make('submitted_at')
                    ->label('Submitted (BD)')
                    ->timezone('Asia/Dhaka')
                    ->dateTime('d M Y · g:i A')
                    ->sortable(),
            ])
            ->defaultSort('score', 'desc')
            ->emptyStateHeading('No exam submissions yet')
            ->emptyStateDescription('Once candidates start submitting during the live exam window, their scores, time used, and national ranks will appear here.')
            ->emptyStateIcon('heroicon-o-trophy')
            ->headerActions([
                Action::make('export_csv')
                    ->label('Download CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function (): StreamedResponse {
                        $exam = $this->getOwnerRecord();
                        $rows = $exam->submissions()->orderByDesc('score')->orderBy('used_seconds')->get();

                        return response()->streamDownload(function () use ($rows): void {
                            $out = fopen('php://output', 'w');
                            fputcsv($out, ['Rank', 'Name', 'Email', 'Score', 'Correct', 'Wrong', 'Skipped', 'Used Seconds', 'Submitted (BD)']);
                            foreach ($rows as $s) {
                                fputcsv($out, [
                                    $s->rank ?? 'Pending',
                                    $s->name,
                                    $s->email,
                                    $s->score,
                                    $s->correct,
                                    $s->wrong,
                                    $s->unanswered,
                                    $s->used_seconds,
                                    $s->submitted_at?->copy()->timezone('Asia/Dhaka')->format('Y-m-d H:i:s'),
                                ]);
                            }
                            fclose($out);
                        }, "{$exam->slug}-results.csv");
                    }),
                Action::make('recompute_ranks')
                    ->label('Recompute National Ranks')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->action(function (): void {
                        $count = $this->getOwnerRecord()->computeRanks();
                        Notification::make()
                            ->title("Computed ranks for {$count} participant(s)")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
