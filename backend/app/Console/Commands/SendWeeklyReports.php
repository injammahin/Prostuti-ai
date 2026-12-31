<?php

namespace App\Console\Commands;

use App\Mail\WeeklyReportMail;
use App\Models\User;
use App\Services\WeeklyReports;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Every Saturday morning: the weekly progress report to each Pro student who practised in the last two weeks,
 * at most once in six days, never to anyone who unsubscribed.
 */
class SendWeeklyReports extends Command
{
    protected $signature = 'pro:weekly-reports';

    protected $description = 'Email Pro students their weekly progress report';

    public function handle(): int
    {
        $sent = 0;
        User::query()
            ->where('pro_until', '>', now())
            ->where('is_admin', false)
            ->whereNull('emails_unsubscribed_at')
            ->where(fn ($query) => $query->whereNull('weekly_report_sent_at')->orWhere('weekly_report_sent_at', '<', now()->subDays(6)))
            ->each(function (User $user) use (&$sent): void {
                $report = WeeklyReports::for($user);
                if ($report === null) {
                    return;
                }
                try {
                    Mail::to($user->email)->send(new WeeklyReportMail($user, $report));
                } catch (Throwable $error) {
                    report($error);

                    return;
                }
                $user->forceFill(['weekly_report_sent_at' => now()])->save();
                $sent++;
            });

        $this->info("Sent {$sent} weekly reports.");

        return self::SUCCESS;
    }
}
