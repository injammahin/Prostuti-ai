<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveExamSubmission extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'answers' => 'array',
        'section_scores' => 'array',
        'score' => 'decimal:2',
        'result_sent_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function liveExam(): BelongsTo
    {
        return $this->belongsTo(LiveExam::class, 'live_exam_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LiveExamRegistration::class, 'registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
