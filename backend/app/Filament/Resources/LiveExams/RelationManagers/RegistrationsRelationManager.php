<?php

namespace App\Filament\Resources\LiveExams\RelationManagers;

use App\Models\LiveExamRegistration;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Registered Users';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email copied!'),
                TextColumn::make('phone')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('joined_status')
                    ->label('Exam Status')
                    ->badge()
                    ->state(function (LiveExamRegistration $record): string {
                        $joined = $record->liveExam
                            ->submissions()
                            ->where(fn ($q) => $q->where('registration_id', $record->id)->orWhere('email', $record->email))
                            ->exists();

                        return $joined ? 'Joined & Submitted' : 'Registered';
                    })
                    ->color(fn (string $state): string => $state === 'Joined & Submitted' ? 'success' : 'gray'),
                IconColumn::make('confirmation_sent_at')
                    ->label('Confirm Email')
                    ->boolean()
                    ->state(fn (LiveExamRegistration $record): bool => $record->confirmation_sent_at !== null)
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock'),
                IconColumn::make('reminder_sent_at')
                    ->label('1h Reminder')
                    ->boolean()
                    ->state(fn (LiveExamRegistration $record): bool => $record->reminder_sent_at !== null)
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock'),
                TextColumn::make('registered_at')
                    ->label('Registered (BD)')
                    ->timezone('Asia/Dhaka')
                    ->dateTime('d M Y · g:i A')
                    ->sortable(),
            ])
            ->defaultSort('registered_at', 'desc')
            ->emptyStateHeading('No registered users yet')
            ->emptyStateDescription('Share your registration link on Facebook, WhatsApp, or Telegram — every registered candidate will appear here with their email & attendance status.')
            ->emptyStateIcon('heroicon-o-users')
            ->headerActions([
                Action::make('export_csv')
                    ->label('Download CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function (): StreamedResponse {
                        $exam = $this->getOwnerRecord();
                        $rows = $exam->registrations()->orderBy('registered_at')->get();

                        return response()->streamDownload(function () use ($rows): void {
                            $out = fopen('php://output', 'w');
                            fputcsv($out, ['Name', 'Email', 'Phone', 'Registered (BD)', 'Confirmation Sent', 'Reminder Sent']);
                            foreach ($rows as $r) {
                                fputcsv($out, [
                                    $r->name,
                                    $r->email,
                                    $r->phone ?? '',
                                    $r->registered_at?->copy()->timezone('Asia/Dhaka')->format('Y-m-d H:i:s'),
                                    $r->confirmation_sent_at ? 'Yes' : 'No',
                                    $r->reminder_sent_at ? 'Yes' : 'No',
                                ]);
                            }
                            fclose($out);
                        }, "{$exam->slug}-registrations.csv");
                    }),
            ])
            ->filters([
                TernaryFilter::make('joined')
                    ->label('Joined Exam')
                    ->queries(
                        true: fn (Builder $query) => $query->whereExists(function ($q) {
                            $q->selectRaw(1)
                                ->from('live_exam_submissions')
                                ->whereColumn('live_exam_submissions.live_exam_id', 'live_exam_registrations.live_exam_id')
                                ->whereColumn('live_exam_submissions.email', 'live_exam_registrations.email');
                        }),
                        false: fn (Builder $query) => $query->whereNotExists(function ($q) {
                            $q->selectRaw(1)
                                ->from('live_exam_submissions')
                                ->whereColumn('live_exam_submissions.live_exam_id', 'live_exam_registrations.live_exam_id')
                                ->whereColumn('live_exam_submissions.email', 'live_exam_registrations.email');
                        }),
                    ),
            ]);
    }
}
