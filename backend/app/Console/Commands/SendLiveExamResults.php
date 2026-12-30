<?php

namespace App\Console\Commands;

use App\Mail\LiveExamResultMail;
use App\Models\LiveExam;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendLiveExamResults extends Command
{
    protected $signature = 'live-exams:send-results';

    protected $description = 'Compute national ranks and send result emails 30 minutes after a live exam ends';

    public function handle(): int
    {
        // Off by default (services.live_exam.result_email): the rank is on the site at 9:30 pm.
        if (! config('services.live_exam.result_email')) {
            return self::SUCCESS;
        }

        $exams = LiveExam::query()
            ->published()
            ->whereNull('results_sent_at')
            ->where('results_at', '<=', now())
            // Wait out the 2-minute auto-submit grace so late submissions get their rank email too.
            ->where('ends_at', '<=', now()->subMinutes(3))
            ->get();

        foreach ($exams as $exam) {
            $total = $exam->computeRanks();
            $sent = 0;

            foreach ($exam->submissions()->whereNull('result_sent_at')->get() as $submission) {
                try {
                    Mail::to($submission->email)->send(new LiveExamResultMail($exam, $submission, $total));
                    $submission->forceFill(['result_sent_at' => now()])->save();
                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('Live exam result mail failed: '.$e->getMessage(), [
                        'live_exam_id' => $exam->id,
                        'email' => $submission->email,
                    ]);
                }
            }

            $exam->forceFill(['results_sent_at' => now()])->save();
            $this->info("Published ranks for {$total} participant(s) and sent {$sent} result email(s) for {$exam->title}");
        }

        return self::SUCCESS;
    }
}
