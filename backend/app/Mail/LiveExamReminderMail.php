<?php

namespace App\Mail;

use App\Models\LiveExam;
use App\Models\LiveExamRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LiveExamReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LiveExam $exam,
        public LiveExamRegistration $registration,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Starts in 1 Hour: {$this->exam->title}",
        );
    }

    public function content(): Content
    {
        $appUrl = rtrim((string) config('app.frontend_url'), '/');

        return new Content(
            view: 'emails.live-exam-reminder',
            with: [
                'appUrl' => $appUrl,
                // The personal link: a visitor who registered without an account joins from any phone with it.
                'examUrl' => "{$appUrl}/live-exam/{$this->exam->slug}?token={$this->registration->token}",
                'startsDhaka' => $this->exam->starts_at->copy()->timezone('Asia/Dhaka')->format('l, d M Y · g:i A').' (BD Time)',
            ],
        );
    }
}
