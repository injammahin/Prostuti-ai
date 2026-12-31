<?php

namespace App\Console\Commands;

use App\Jobs\SendPushMessage;
use App\Mail\LiveExamReminderMail;
use App\Models\LiveExam;
use App\Models\PushMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendLiveExamReminders extends Command
{
    protected $signature = 'live-exams:send-reminders';

    protected $description = 'Send 1-hour reminder emails to registered participants for upcoming live exams';

    public function handle(): int
    {
        $windowStart = now();
        $windowEnd = now()->addMinutes(65);

        $exams = LiveExam::query()
            ->published()
            // Exams already reminded stay in: a registration whose email failed is tried again on the next run (every 5 minutes) until the start.
            ->whereBetween('starts_at', [$windowStart, $windowEnd])
            ->with('registrations')
            ->get();

        foreach ($exams as $exam) {
            $sent = 0;
            foreach ($exam->registrations as $registration) {
                if ($registration->reminder_sent_at !== null) {
                    continue;
                }

                try {
                    Mail::to($registration->email)->send(new LiveExamReminderMail($exam, $registration));
                    $registration->forceFill(['reminder_sent_at' => now()])->save();
                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('Live exam reminder mail failed: '.$e->getMessage(), [
                        'live_exam_id' => $exam->id,
                        'email' => $registration->email,
                    ]);
                }
            }

            if ($exam->reminder_sent_at !== null) {
                if ($sent > 0) {
                    $this->info("Sent {$sent} late reminder(s) for {$exam->title}");
                }

                continue;
            }
            $exam->forceFill(['reminder_sent_at' => now()])->save();

            $push = PushMessage::query()->create([
                'title' => "১ ঘণ্টা পরে লাইভ পরীক্ষা: {$exam->title}",
                'body' => 'প্রস্তুত হয়ে নিন — সময়মতো যোগ দিয়ে জাতীয় র‍্যাঙ্কে নিজের অবস্থান দেখুন।',
                'url' => "/live-exam/{$exam->slug}",
                'topics' => ['live'],
                'automatic' => true,
                'source_type' => 'live_exam',
                'source_id' => $exam->id,
            ]);
            SendPushMessage::dispatchSync($push->id);
            $this->info("Sent {$sent} reminder(s) for {$exam->title}");
        }

        return self::SUCCESS;
    }
}
