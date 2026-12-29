<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A "money received" SMS from bKash, forwarded by the admin's phone. The balance is cut out before it is stored.
 */
#[Fillable(['trx_id', 'sender', 'amount', 'text', 'pro_payment_id'])]
class BkashSms extends Model
{
    protected $table = 'bkash_sms';

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ProPayment::class, 'pro_payment_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }
}
