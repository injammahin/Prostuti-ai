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
 * Sent once to a student who opened the Pro page but did not pay: how to finish, and where to ask.
 */
class ProUnfinishedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'আপনার Pro এখনো বাকি: ৩ ধাপে চালু করুন',
            replyTo: [new Address((string) config('mail.support'), 'bd3schools')],
        );
    }

    public function content(): Content
    {
        $appUrl = rtrim((string) config('app.frontend_url'), '/');
        $whatsapp = preg_replace('/\D/', '', (string) config('mail.support_whatsapp'));

        return new Content(
            view: 'emails.pro-unfinished',
            with: [
                'user' => $this->user,
                'price' => (int) config('services.bkash.price'),
                'period' => BkashPayments::periodBn(),
                'number' => (string) config('services.bkash.number'),
                'proUrl' => "{$appUrl}/app/pro",
                'whatsappUrl' => $whatsapp !== '' ? "https://wa.me/{$whatsapp}" : null,
            ],
        );
    }
}
