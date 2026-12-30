<?php

use App\Models\BkashSms;
use App\Models\ProPayment;
use Illuminate\Database\Migrations\Migration;

/**
 * Payments that matched a bKash SMS were approved without their amount being saved; take it from that SMS.
 */
return new class extends Migration
{
    public function up(): void
    {
        ProPayment::query()->whereNull('amount')->each(function (ProPayment $payment): void {
            $amount = BkashSms::query()->where('pro_payment_id', $payment->id)->value('amount');
            if ($amount !== null) {
                $payment->forceFill(['amount' => $amount])->saveQuietly();
            }
        });
    }

    public function down(): void {}
};
