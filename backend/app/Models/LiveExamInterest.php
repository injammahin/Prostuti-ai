<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A click on "interested" for a live exam (or for the weekly live exam in general when live_exam_id is null).
 */
class LiveExamInterest extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function liveExam(): BelongsTo
    {
        return $this->belongsTo(LiveExam::class, 'live_exam_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
