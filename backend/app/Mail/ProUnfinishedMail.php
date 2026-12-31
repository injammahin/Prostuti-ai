<?php

namespace App\Mail;

use App\Models\User;
use App\Services\Bangla;
use App\Services\BkashPayments;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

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
        $launch = BkashPayments::launch();
        $deadline = null;
        if ($launch !== null) {
            $ends = Carbon::parse($launch['until']);
            $months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
            $daysLeft = max(1, (int) ceil(now()->diffInSeconds(BkashPayments::launchEnds()) / 86400));
            $deadline = [
                'date' => Bangla::digits($ends->day).' '.$months[$ends->month - 1],
                'days' => Bangla::digits($daysLeft),
                'regular' => Bangla::digits($launch['regular_price']),
            ];
        }

        return new Content(
            view: 'emails.pro-unfinished',
            with: [
                'user' => $this->user,
                'price' => BkashPayments::price(),
                'deadline' => $deadline,
                'period' => BkashPayments::periodBn(),
                'number' => (string) config('services.bkash.number'),
                'proUrl' => "{$appUrl}/app/pro",
                'whatsappUrl' => $whatsapp !== '' ? "https://wa.me/{$whatsapp}" : null,
            ],
        );
    }
}
