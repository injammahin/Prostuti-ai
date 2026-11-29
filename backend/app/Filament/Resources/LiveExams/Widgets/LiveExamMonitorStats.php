<?php

namespace App\Filament\Resources\LiveExams\Widgets;

use App\Models\LiveExam;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LiveExamMonitorStats extends StatsOverviewWidget
{
    public ?LiveExam $record = null;

    protected ?string $pollingInterval = '15s';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        if (! $this->record) {
            return [];
        }

        $regCount = $this->record->registrations()->count();
        $subCount = $this->record->submissions()->count();
        $attendancePct = $regCount > 0 ? round(($subCount / $regCount) * 100) : 0;

        $topScore = $this->record->submissions()->max('score');
        $avgScore = $this->record->submissions()->avg('score');

        $phase = $this->record->phase();
        $phaseLabel = match ($phase) {
            'live' => 'LIVE NOW',
            'upcoming' => 'Upcoming',
            'awaiting_results' => 'Computing Results',
            default => 'Completed',
        };

        $phaseDesc = match ($phase) {
            'live' => 'Ends ' . $this->record->ends_at->copy()->timezone('Asia/Dhaka')->format('g:i A') . ' (BD)',
            'upcoming' => 'Starts ' . $this->record->starts_at->copy()->timezone('Asia/Dhaka')->format('D, d M · g:i A'),
            'awaiting_results' => 'Results at ' . $this->record->results_at->copy()->timezone('Asia/Dhaka')->format('g:i A'),
            default => $this->record->results_sent_at ? 'Result emails sent' : 'Ranks published',
        };

        return [
            Stat::make('Exam Status', $phaseLabel)
                ->description($phaseDesc)
                ->icon(Heroicon::OutlinedSignal)
                ->color(match ($phase) {
                    'live' => 'danger',
                    'upcoming' => 'info',
                    'awaiting_results' => 'warning',
                    default => 'success',
                }),
            Stat::make('Registered Users', number_format($regCount))
                ->description($this->record->registration_open ? 'Registration is open' : 'Registration is closed')
                ->icon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make('Joined & Submitted', number_format($subCount))
                ->description("{$attendancePct}% attendance rate")
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
            Stat::make('Top / Average Score', $topScore !== null ? (string) $topScore : '—')
                ->description($avgScore !== null ? 'Average: ' . number_format((float) $avgScore, 2) : 'No submissions yet')
                ->icon(Heroicon::OutlinedTrophy)
                ->color('warning'),
        ];
    }
}
