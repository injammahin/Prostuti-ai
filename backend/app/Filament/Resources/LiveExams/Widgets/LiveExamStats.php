<?php

namespace App\Filament\Resources\LiveExams\Widgets;

use App\Models\LiveExam;
use App\Models\LiveExamRegistration;
use App\Models\LiveExamSubmission;
use Carbon\CarbonInterface;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Str;

class LiveExamStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    /** Two per row on phones instead of four tall stacked cards. */
    protected int|array|null $columns = ['default' => 2, 'lg' => 4];

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $totalExams = LiveExam::query()->count();
        $upcomingExams = LiveExam::query()->where('starts_at', '>', now())->count();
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
            $this->nextExamStat($nextExam),
            Stat::make('Live exams', number_format($totalExams))
                ->description($upcomingExams > 0 ? "{$upcomingExams} coming up" : 'None coming up')
                ->icon(Heroicon::OutlinedTrophy)
                ->color('primary'),
            Stat::make('Registrations', number_format($totalRegistrations))
                ->description('Across all live exams')
                ->icon(Heroicon::OutlinedUsers)
                ->color('info'),
            Stat::make('Took the exam', number_format($totalSubmissions))
                ->description("{$attendancePct}% of registered students")
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
        ];
    }

    /** "Live now" or "2 days 4 hours from now" with the exam's name and time; a nudge when nothing is scheduled. */
    private function nextExamStat(?LiveExam $nextExam): Stat
    {
        if ($nextExam === null) {
            return Stat::make('Next live exam', 'None')
                ->description('Click "New live exam" to schedule one')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('warning');
        }

        $isLive = $nextExam->phase() === 'live';
        $value = $isLive
            ? 'Live now'
            : $nextExam->starts_at->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, parts: 2);

        return Stat::make($isLive ? 'Running now' : 'Next live exam starts in', $value)
            ->description(Str::limit($nextExam->title, 28).' · '.$nextExam->starts_at->copy()->timezone('Asia/Dhaka')->format('D, g:i A'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color($isLive ? 'danger' : 'primary');
    }
}
