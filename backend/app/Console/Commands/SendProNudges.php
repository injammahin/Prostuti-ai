<?php

namespace App\Console\Commands;

use App\Mail\ProUnfinishedMail;
use App\Models\ProEvent;
use App\Models\ProPayment;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * One email to a student who opened the Pro page in the last two days and has not paid: sent an hour later at
 * the earliest, never twice, and never to anyone who has sent a TrxID or already has Pro.
 */
class SendProNudges extends Command
{
    protected $signature = 'pro:send-nudges';

    protected $description = 'Email students who opened the Pro page but did not pay (once each)';

    public function handle(): int
    {
        $viewers = ProEvent::query()
            ->where('event', 'pro_page_view')
            ->whereNotNull('user_id')
            ->whereBetween('created_at', [now()->subDays(2), now()->subHour()])
            ->distinct()
            ->pluck('user_id');

        $sent = 0;
        User::query()
            ->whereIn('id', $viewers)
            ->whereNull('pro_nudge_sent_at')
            ->where('is_admin', false)
            ->where(fn ($query) => $query->whereNull('pro_until')->orWhere('pro_until', '<', now()))
            ->whereNotIn('id', ProPayment::query()->select('user_id'))
            ->each(function (User $user) use (&$sent): void {
                Mail::to($user->email)->send(new ProUnfinishedMail($user));
                $user->forceFill(['pro_nudge_sent_at' => now()])->save();
                $sent++;
            });

        $this->info("Sent {$sent} \"your Pro is still waiting\" emails.");

        return self::SUCCESS;
    }
}
