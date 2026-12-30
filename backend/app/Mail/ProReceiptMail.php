<?php

namespace App\Mail;

use App\Models\ProPayment;
use App\Services\BkashPayments;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when a Pro payment is approved: a thank-you and a plain black-and-white invoice.
 */
class ProReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProPayment $payment) {}

    /** BD3-2026-000123: the year it was paid and the payment's number. */
    public static function invoiceNumber(ProPayment $payment): string
    {
        return sprintf('BD3-%s-%06d', ($payment->approved_at ?? $payment->created_at)->format('Y'), $payment->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'bd3schools Pro চালু হয়েছে — ইনভয়েস '.self::invoiceNumber($this->payment),
            replyTo: [new Address((string) config('mail.support'), 'bd3schools')],
        );
    }

    public function content(): Content
    {
        $user = $this->payment->user;
        $paidAt = ($this->payment->approved_at ?? now())->copy()->timezone('Asia/Dhaka');
        $until = $user->pro_until?->copy()->timezone('Asia/Dhaka');
        $courseEnd = BkashPayments::until();
        // Pro that runs to the course end is described as "until the 52nd BCS ends": no date is promised.
        $toCourseEnd = $until !== null && $courseEnd !== null && $until->greaterThanOrEqualTo($courseEnd->copy()->subDay());

        return new Content(
            view: 'emails.pro-receipt',
            with: [
                'user' => $user,
                'invoice' => self::invoiceNumber($this->payment),
                'paidAt' => $paidAt->format('d M Y, g:i A'),
                'from' => ($until ?? $paidAt)->copy()->subDays($this->payment->days)->format('d M Y'),
                'until' => $until?->format('d M Y'),
                'toCourseEnd' => $toCourseEnd,
                'amount' => number_format((float) ($this->payment->amount ?? config('services.bkash.price')), 2),
                'appUrl' => rtrim((string) config('app.frontend_url'), '/'),
            ],
        );
    }
}
