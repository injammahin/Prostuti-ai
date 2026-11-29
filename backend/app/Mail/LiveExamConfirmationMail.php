<?php

namespace App\Mail;

use App\Models\LiveExam;
use App\Models\LiveExamRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LiveExamConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LiveExam $exam,
        public LiveExamRegistration $registration,
    ) {}

    public function envelope(): Envelope
    {
        $subject = filled($this->exam->custom_email_subject)
            ? $this->exam->custom_email_subject
            : "Registration Confirmed: {$this->exam->title}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $appUrl = rtrim((string) config('app.frontend_url'), '/');

        return new Content(
            view: 'emails.live-exam-confirmation',
            with: [
                'appUrl' => $appUrl,
                'examUrl' => "{$appUrl}/live-exam/{$this->exam->slug}",
                'startsDhaka' => $this->exam->starts_at->copy()->timezone('Asia/Dhaka')->format('l, d M Y · g:i A') . ' (BD Time)',
            ],
        );
    }
}
