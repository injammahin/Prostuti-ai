<?php

namespace App\Filament\Resources\LiveExams\Pages;

use App\Filament\Resources\LiveExams\LiveExamResource;
use App\Filament\Resources\LiveExams\Widgets\LiveExamMonitorStats;
use App\Mail\LiveExamReminderMail;
use App\Mail\LiveExamResultMail;
use App\Models\LiveExam;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ViewLiveExam extends ViewRecord
{
    protected static string $resource = LiveExamResource::class;

    protected static ?string $title = 'Live Exam Monitor & Logs';

    protected function getHeaderWidgets(): array
    {
        return [
            LiveExamMonitorStats::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_public')
                ->label('Open Link')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (LiveExam $record): string => rtrim((string) config('app.frontend_url'), '/') . '/live-exam/' . $record->slug, shouldOpenInNewTab: true),

            Action::make('toggle_registration')
                ->label(fn (LiveExam $record): string => $record->registration_open ? 'Close Registration' : 'Open Registration')
                ->icon(fn (LiveExam $record): string => $record->registration_open ? 'heroicon-o-lock-closed' : 'heroicon-o-lock-open')
                ->color(fn (LiveExam $record): string => $record->registration_open ? 'warning' : 'success')
                ->requiresConfirmation()
                ->action(function (LiveExam $record): void {
                    $record->update(['registration_open' => ! $record->registration_open]);
                    Notification::make()
                        ->title($record->registration_open ? 'Registration opened' : 'Registration closed')
                        ->success()
                        ->send();
                }),

            Action::make('send_reminders_now')
                ->label('Send 1h Reminder')
                ->icon('heroicon-o-bell-alert')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Send reminder email to registered users?')
                ->modalDescription('Sends the reminder email to registered candidates.')
                ->form([
                    Toggle::make('resend_all')
                        ->label('Re-send to users who already received a reminder')
                        ->default(false),
                ])
                ->action(function (LiveExam $record, array $data): void {
                    $query = $record->registrations();
                    if (empty($data['resend_all'])) {
                        $query->whereNull('reminder_sent_at');
                    }
                    $targets = $query->get();
                    $sent = 0;
                    $failed = 0;
                    $lastError = null;

                    foreach ($targets as $reg) {
                        try {
                            Mail::to($reg->email)->send(new LiveExamReminderMail($record, $reg));
                            $reg->forceFill(['reminder_sent_at' => now()])->save();
                            $sent++;
                        } catch (\Throwable $e) {
                            $failed++;
                            $lastError = $e->getMessage();
                            Log::warning('Manual live exam reminder failed: ' . $lastError, ['email' => $reg->email]);
                        }
                    }

                    $record->forceFill(['reminder_sent_at' => now()])->save();

                    if ($failed > 0) {
                        Notification::make()
                            ->title("Sent {$sent}, failed {$failed}")
                            ->body((string) $lastError)
                            ->danger()
                            ->send();
                        return;
                    }

                    $already = $record->registrations()->count();
                    Notification::make()
                        ->title($sent > 0 ? "Sent {$sent} reminder email(s)" : "All {$already} registered user(s) already received the reminder")
                        ->success()
                        ->send();
                }),

            Action::make('publish_results_now')
                ->label('Compute & Email Ranks')
                ->icon('heroicon-o-trophy')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Compute national ranks and email participants?')
                ->modalDescription('Calculates final national ranks for all submissions and sends result emails with the "View Your Rank" button.')
                ->form([
                    Toggle::make('resend_all')
                        ->label('Re-send to participants who already received their rank email')
                        ->default(false),
                ])
                ->action(function (LiveExam $record, array $data): void {
                    $total = $record->computeRanks();
                    $query = $record->submissions();
                    if (empty($data['resend_all'])) {
                        $query->whereNull('result_sent_at');
                    }
                    $targets = $query->get();
                    $sent = 0;
                    $failed = 0;
                    $lastError = null;

                    foreach ($targets as $sub) {
                        try {
                            Mail::to($sub->email)->send(new LiveExamResultMail($record, $sub, $total));
                            $sub->forceFill(['result_sent_at' => now()])->save();
                            $sent++;
                        } catch (\Throwable $e) {
                            $failed++;
                            $lastError = $e->getMessage();
                            Log::warning('Manual live exam result mail failed: ' . $lastError, ['email' => $sub->email]);
                        }
                    }

                    $record->forceFill(['results_sent_at' => now()])->save();

                    if ($failed > 0) {
                        Notification::make()
                            ->title("Computed {$total} rank(s): sent {$sent}, failed {$failed}")
                            ->body((string) $lastError)
                            ->danger()
                            ->send();
                        return;
                    }

                    Notification::make()
                        ->title($sent > 0 ? "Computed {$total} rank(s) & sent {$sent} email(s)" : "Computed {$total} rank(s) — all {$total} participant(s) were already emailed")
                        ->success()
                        ->send();
                }),

            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
