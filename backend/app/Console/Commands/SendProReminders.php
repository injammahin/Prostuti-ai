<?php

namespace App\Console\Commands;

use App\Mail\ProExpiredMail;
use App\Mail\ProExpiringMail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Pro emails that depend on the date: "3 days left" before Pro ends, and "Pro has ended" once it has.
 * Each goes out once for each Pro end date, so running it every hour is safe.
 */
class SendProReminders extends Command
{
    protected $signature = 'pro:send-reminders';

    protected $description = 'Email students whose Pro ends within 3 days, or ended in the last week';

    public function handle(): int
    {
        $reminded = 0;
        User::query()
            ->whereBetween('pro_until', [now(), now()->addDays(3)])
            ->where(fn ($query) => $query->whereNull('pro_reminder_sent_for')->orWhereColumn('pro_reminder_sent_for', '!=', 'pro_until'))
            ->each(function (User $user) use (&$reminded): void {
                Mail::to($user->email)->send(new ProExpiringMail($user));
                $user->forceFill(['pro_reminder_sent_for' => $user->pro_until])->save();
                $reminded++;
            });

        $ended = 0;
        User::query()
            ->whereBetween('pro_until', [now()->subDays(7), now()])
            ->where(fn ($query) => $query->whereNull('pro_expiry_sent_for')->orWhereColumn('pro_expiry_sent_for', '!=', 'pro_until'))
            ->each(function (User $user) use (&$ended): void {
                Mail::to($user->email)->send(new ProExpiredMail($user));
                $user->forceFill(['pro_expiry_sent_for' => $user->pro_until])->save();
                $ended++;
            });

        $this->info("Sent {$reminded} \"3 days left\" and {$ended} \"Pro ended\" emails.");

        return self::SUCCESS;
    }
}
