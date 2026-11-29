<?php

namespace App\Filament\Resources\LiveExams\Widgets;

use App\Models\LiveExam;
use App\Models\LiveExamRegistration;
use App\Models\LiveExamSubmission;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LiveExamStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $totalExams = LiveExam::query()->count();
        $totalRegistrations = LiveExamRegistration::query()->count();
        $totalSubmissions = LiveExamSubmission::query()->count();
        $nextExam = LiveExam::query()
            ->published()
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->first();

        $attendancePct = $totalRegistrations > 0
            ? round(($totalSubmissions / $totalRegistrations) * 100)
            : 0;

        return [
            Stat::make('Total Live Exams', number_format($totalExams))
                ->description('Scheduled & past weekly tests')
                ->icon(Heroicon::OutlinedTrophy)
                ->color('primary'),
            Stat::make('Total Registered Users', number_format($totalRegistrations))
                ->description('Across all live exams')
                ->icon(Heroicon::OutlinedUsers)
                ->color('info'),
            Stat::make('Exam Submissions', number_format($totalSubmissions))
                ->description("{$attendancePct}% overall attendance")
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
            Stat::make(
                'Next / Active Exam',
                $nextExam ? $nextExam->starts_at->copy()->timezone('Asia/Dhaka')->format('D, d M · g:i A') : 'None scheduled'
            )
                ->description($nextExam ? $nextExam->title : 'Create a new live exam')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color($nextExam && $nextExam->phase() === 'live' ? 'danger' : 'warning'),
        ];
    }
}
