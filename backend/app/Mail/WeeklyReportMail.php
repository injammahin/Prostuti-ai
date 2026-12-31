<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * A Pro student's weekly progress report: what they did, weak topics, the estimated score and next week's plan.
 */
class WeeklyReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(public User $user, public array $report) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'আপনার সাপ্তাহিক প্রস্তুতি রিপোর্ট | bd3schools Pro',
            replyTo: [new Address((string) config('mail.support'), 'bd3schools')],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        $appUrl = rtrim((string) config('app.frontend_url'), '/');

        return new Content(
            view: 'emails.weekly-report',
            with: [
                'user' => $this->user,
                'r' => $this->report,
                'appUrl' => $appUrl,
                'unsubscribeUrl' => $this->unsubscribeUrl(),
            ],
        );
    }

    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('email.unsubscribe', ['user' => $this->user->id]);
    }
}
