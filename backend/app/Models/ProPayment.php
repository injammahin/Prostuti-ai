<?php

namespace App\Models;

use Database\Factories\ProPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A student's claim that they sent the Pro price by bKash, with the TrxID bKash gave them.
 * It turns approved when a forwarded bKash SMS with the same TrxID and enough money arrives, or when the admin approves it.
 */
#[Fillable(['user_id', 'trx_id', 'sender', 'amount', 'status', 'days', 'note', 'approved_at'])]
class ProPayment extends Model
{
    /** @use HasFactory<ProPaymentFactory> */
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Waiting',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sms(): HasOne
    {
        return $this->hasOne(BkashSms::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }
}
