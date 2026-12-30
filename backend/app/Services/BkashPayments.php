<?php

namespace App\Services;

use App\Mail\ProReceiptMail;
use App\Models\BkashSms;
use App\Models\ProPayment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Pro by bKash Send Money. The student sends the price and types the TrxID; the admin's phone forwards bKash's
 * "You have received Tk ..." SMS. When both are here with the same TrxID, enough money and (if given) the same
 * sender number, Pro turns on by itself. Anything else waits for the admin.
 */
class BkashPayments
{
    /** The price now: the launch price until the launch ends, then the regular price. */
    public static function price(): int
    {
        return self::priceAt(now());
    }

    /** The price at a moment, so a student who paid before the launch ended keeps the launch price. */
    public static function priceAt(\DateTimeInterface $moment): int
    {
        $launchEnds = self::launchEnds();

        return $launchEnds === null || $moment <= $launchEnds
            ? (int) config('services.bkash.price', 99)
            : self::regularPrice();
    }

    public static function regularPrice(): int
    {
        return max((int) config('services.bkash.price', 99), (int) config('services.bkash.regular_price', 149));
    }

    /** The last moment of the launch price (end of that day in Bangladesh), or null when there is no launch offer. */
    public static function launchEnds(): ?Carbon
    {
        $date = config('services.bkash.launch_until');

        return $date ? Carbon::parse((string) $date, 'Asia/Dhaka')->endOfDay()->setTimezone(config('app.timezone')) : null;
    }

    /** The launch offer while it runs: its last day (Y-m-d, Bangladesh) and the price after it; null when over. */
    public static function launch(): ?array
    {
        $ends = self::launchEnds();
        if ($ends === null || $ends->isPast() || self::regularPrice() <= self::price()) {
            return null;
        }

        return ['until' => $ends->copy()->timezone('Asia/Dhaka')->toDateString(), 'regular_price' => self::regularPrice()];
    }

    /**
     * A blog Pro box written with "৳৯৯" shows today's price: during the launch "৳৯৯ (৩১ জানুয়ারি পর্যন্ত; এরপর ৳১৪৯)"
     * once in its price line, afterwards the regular price everywhere in the box.
     */
    public static function priceInProBox(string $box): string
    {
        $written = '৳'.Bangla::digits(99);
        $price = '৳'.Bangla::digits(self::price());
        $box = str_replace($written, $price, $box);
        $launch = self::launch();
        if ($launch === null) {
            return $box;
        }
        $ends = Carbon::parse($launch['until']);
        $months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $note = ' (লঞ্চ অফার '.Bangla::digits($ends->day).' '.$months[$ends->month - 1].' পর্যন্ত; এরপর ৳'.Bangla::digits($launch['regular_price']).')';

        return (string) preg_replace('/(একবারই '.preg_quote($price, '/').')/u', '$1'.$note, $box, 1);
    }

    /** The last moment of Pro for one payment (the end of the 52nd BCS), or null when Pro is sold by days. */
    public static function until(): ?Carbon
    {
        $date = config('services.bkash.until');
        if (! $date) {
            return null;
        }
        $until = Carbon::parse((string) $date, 'Asia/Dhaka')->endOfDay()->setTimezone(config('app.timezone'));

        return $until->isFuture() ? $until : null;
    }

    /** What one payment gives, in Bangla: "৫২তম বিসিএস শেষ পর্যন্ত (৩১ ডিসেম্বর ২০২৭)" or "৩০ দিনের". */
    public static function periodBn(): string
    {
        $until = self::until();
        if ($until === null) {
            return Bangla::digits(self::days()).' দিনের';
        }
        $until->timezone('Asia/Dhaka');
        $months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

        return '৫২তম বিসিএস শেষ পর্যন্ত ('.Bangla::digits($until->day).' '.$months[$until->month - 1].' '.Bangla::digits($until->year).')';
    }

    /** Days one payment gives: until the end date when there is one, otherwise PRO_DAYS. */
    public static function days(): int
    {
        $until = self::until();

        return $until !== null
            ? (int) ceil(now()->diffInSeconds($until) / 86400)
            : (int) config('services.bkash.days', 30);
    }

    /** TrxIDs are letters and digits; students type them with spaces or in small letters. */
    public static function normalizeTrxId(string $trxId): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $trxId));
    }

    /** 01XXXXXXXXX, from +8801…, 8801… or with spaces and dashes. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/^01\d{9}$/', $digits) ? $digits : null;
    }

    /**
     * Reads a bKash "money received" SMS, e.g. "You have received Tk 49.00 from 01712345678. Fee Tk 0.00.
     * Balance Tk 1,234.00. TrxID CLK7X2ABCD at 29/12/2026 10:30". Returns null for any other message.
     *
     * @return array{amount: float, sender: ?string, trx_id: string, text: string}|null
     */
    public static function parse(string $text): ?array
    {
        if (! preg_match('/received/i', $text)
            || ! preg_match('/TrxID\s*:?\s*([A-Za-z0-9]{8,14})/i', $text, $trx)
            || ! preg_match('/Tk\.?\s*([\d,]+(?:\.\d{1,2})?)/i', $text, $amount)) {
            return null;
        }
        preg_match('/from\s*:?\s*(\+?[\d\s-]{11,16})/i', $text, $from);

        return [
            'amount' => (float) str_replace(',', '', $amount[1]),
            'sender' => self::normalizePhone($from[1] ?? null),
            'trx_id' => self::normalizeTrxId($trx[1]),
            'text' => trim((string) preg_replace('/Balance\s*:?\s*Tk\.?\s*[\d,]+(\.\d{1,2})?\.?/i', '', $text)),
        ];
    }

    /**
     * Stores a forwarded SMS (once per TrxID) and approves the claim waiting for it. Null when it is not a bKash receipt.
     */
    public function recordSms(string $text): ?BkashSms
    {
        $parsed = self::parse($text);
        if ($parsed === null) {
            return null;
        }

        $sms = BkashSms::query()->firstOrCreate(['trx_id' => $parsed['trx_id']], [
            'amount' => $parsed['amount'],
            'sender' => $parsed['sender'],
            'text' => mb_substr($parsed['text'], 0, 1000),
        ]);

        $payment = ProPayment::query()->where('trx_id', $sms->trx_id)->first();
        if ($payment !== null) {
            $this->match($payment, $sms);
        }

        return $sms;
    }

    /**
     * A student's claim. Returns null when this TrxID was already claimed by anyone.
     */
    public function claim(User $user, string $trxId, ?string $sender): ?ProPayment
    {
        $trxId = self::normalizeTrxId($trxId);
        if (ProPayment::query()->where('trx_id', $trxId)->exists()) {
            return null;
        }

        $payment = ProPayment::query()->create([
            'user_id' => $user->id,
            'trx_id' => $trxId,
            'sender' => self::normalizePhone($sender),
            'days' => self::days(),
        ]);

        $sms = BkashSms::query()->where('trx_id', $trxId)->first();
        if ($sms !== null) {
            $this->match($payment, $sms);
        }

        return $payment->refresh();
    }

    /**
     * Pairs a claim with its SMS. Turns Pro on when the money is enough and the sender (if the student gave one)
     * is the same; otherwise leaves it waiting with a note for the admin.
     */
    public function match(ProPayment $payment, BkashSms $sms): void
    {
        DB::transaction(function () use ($payment, $sms): void {
            $payment = ProPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if (! $payment->isPending()) {
                return;
            }

            $sms->forceFill(['pro_payment_id' => $payment->id])->save();
            $payment->amount = $sms->amount;

            if ((float) $sms->amount < self::priceAt($payment->created_at ?? now())) {
                $payment->note = 'Less money than the price: Tk '.$sms->amount;
                $payment->save();

                return;
            }
            if ($payment->sender !== null && $sms->sender !== null && $payment->sender !== $sms->sender) {
                $payment->note = "Sender differs: student typed {$payment->sender}, SMS says {$sms->sender}";
                $payment->save();

                return;
            }

            $payment->save(); // keeps the amount: approve() reads the payment again
            $this->approve($payment, 'Matched with the bKash SMS');
        });
    }

    /** Marks the claim approved: Pro until the end date (or its days added when there is none). */
    public function approve(ProPayment $payment, ?string $note = null): void
    {
        DB::transaction(function () use ($payment, $note): void {
            $payment = ProPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'approved') {
                return;
            }
            $until = self::until();
            if ($until !== null) {
                // The days this payment really adds, so a revoke takes back exactly these.
                $before = $payment->user->pro_until !== null && $payment->user->pro_until->isFuture() ? $payment->user->pro_until : now();
                $payment->days = max(0, (int) round($before->diffInSeconds($until, false) / 86400));
                $payment->user->grantProUntil($until);
            } else {
                $payment->user->extendPro($payment->days);
            }
            $payment->forceFill(['status' => 'approved', 'approved_at' => now(), 'note' => $note ?? $payment->note])->save();
            // A new Pro period: its reminder and "ended" emails may go out again.
            $payment->user->forceFill(['pro_reminder_sent_for' => null, 'pro_expiry_sent_for' => null])->save();

            DB::afterCommit(fn () => $this->sendReceipt($payment));
        });
    }

    /**
     * Takes back an approved payment (refund, fake TrxID): its days come off the student's Pro.
     */
    public function revoke(ProPayment $payment, ?string $note = null): void
    {
        DB::transaction(function () use ($payment, $note): void {
            $payment = ProPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'approved') {
                return;
            }
            $payment->forceFill(['status' => 'rejected', 'note' => $note ?? 'Revoked by the admin'])->save();
            $until = $payment->user->pro_until?->copy()->subDays($payment->days);
            $payment->user->forceFill(['pro_until' => $until !== null && $until->isFuture() ? $until : null])->save();
        });
    }

    /** The thank-you email with the invoice. A mail problem never undoes the payment. */
    private function sendReceipt(ProPayment $payment): void
    {
        try {
            Mail::to($payment->user->email)->send(new ProReceiptMail($payment->fresh('user')));
        } catch (\Throwable $e) {
            Log::warning('Pro receipt email failed', ['payment' => $payment->id, 'error' => $e->getMessage()]);
        }
    }

    public function reject(ProPayment $payment, ?string $note = null): void
    {
        $payment->forceFill(['status' => 'rejected', 'note' => $note ?? $payment->note])->save();
    }
}
