<?php

namespace App\Mail;

use App\Models\User;
use App\Services\BkashPayments;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent 3 days before Pro ends, so the student can renew in time.
 */
class ProExpiringMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'আপনার bd3schools Pro ৩ দিনের মধ্যে শেষ হবে',
            replyTo: [new Address((string) config('mail.support'), 'bd3schools')],
        );
    }

    public function content(): Content
    {
        $appUrl = rtrim((string) config('app.frontend_url'), '/');

        return new Content(
            view: 'emails.pro-expiring',
            with: [
                'user' => $this->user,
                'until' => $this->user->pro_until?->copy()->timezone('Asia/Dhaka')->format('d M Y, g:i A'),
                'price' => BkashPayments::price(),
                'renewUrl' => "{$appUrl}/app/pro",
            ],
        );
    }
}
