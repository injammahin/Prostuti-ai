<?php

namespace App\Console\Commands;

use App\Services\LiveExamSets;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ScheduleWeeklyLiveExams extends Command
{
    protected $signature = 'live-exam:schedule-weekly {--weeks=2 : How many upcoming Fridays to prepare}';

    protected $description = 'Make sure the next Fridays have their published 8 pm (Dhaka) live model test, built from the question set files';

    public function handle(LiveExamSets $sets): int
    {
        $weeks = max(1, (int) $this->option('weeks'));
        $friday = now(LiveExamSets::TIMEZONE)->startOfDay();
        if (! $friday->isFriday()) {
            $friday = $friday->next(Carbon::FRIDAY);
        }

        $done = 0;
        while ($done < $weeks) {
            $start = $friday->copy()->setTime(LiveExamSets::START_HOUR, 0);
            $friday->addWeek();

            if ($start->copy()->addMinutes(LiveExamSets::DURATION_MINUTES)->isPast()) {
                continue;
            }

            $result = $sets->ensureWeekly($start);
            $this->line("{$start->format('Y-m-d H:i')} Dhaka: {$result}");
            $done++;
        }

        return self::SUCCESS;
    }
}
