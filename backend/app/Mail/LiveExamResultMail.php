<?php

namespace App\Mail;

use App\Models\LiveExam;
use App\Models\LiveExamSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LiveExamResultMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LiveExam $exam,
        public LiveExamSubmission $submission,
        public int $totalParticipants,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Rank #{$this->submission->rank} — {$this->exam->title}",
        );
    }

    public function content(): Content
    {
        $appUrl = rtrim((string) config('app.frontend_url'), '/');

        return new Content(
            view: 'emails.live-exam-result',
            with: [
                'appUrl' => $appUrl,
                'rankUrl' => "{$appUrl}/app/live-exams/{$this->exam->slug}/rank",
            ],
        );
    }
}
