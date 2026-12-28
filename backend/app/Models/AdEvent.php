<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A house banner seen (view) or clicked (click) by a visitor.
 */
#[Fillable(['kind', 'campaign', 'path', 'visitor_id', 'user_id', 'device', 'browser', 'created_at'])]
class AdEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var array<string, string>
     */
    public const KINDS = ['view' => 'View', 'click' => 'Click'];

    /**
     * @var array<string, string>
     */
    public const CAMPAIGNS = ['nexolio' => 'Nexolio IT'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
