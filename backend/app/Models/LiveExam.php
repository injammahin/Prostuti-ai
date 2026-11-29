<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class LiveExam extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'results_at' => 'datetime',
        'is_published' => 'boolean',
        'registration_open' => 'boolean',
        'reminder_sent_at' => 'datetime',
        'results_sent_at' => 'datetime',
    ];

    public function modelTest(): BelongsTo
    {
        return $this->belongsTo(ModelTest::class, 'model_test_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(LiveExamRegistration::class, 'live_exam_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LiveExamSubmission::class, 'live_exam_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /** Current lifecycle phase: upcoming | live | awaiting_results | completed */
    public function phase(?Carbon $now = null): string
    {
        $now ??= now();

        if ($now->lt($this->starts_at)) {
            return 'upcoming';
        }
        if ($now->lte($this->ends_at)) {
            return 'live';
        }
        if ($now->lt($this->results_at)) {
            return 'awaiting_results';
        }

        return 'completed';
    }

    /** Recompute and persist national ranks for every submission in this live exam. */
    public function computeRanks(): int
    {
        $subs = $this->submissions()
            ->orderByDesc('score')
            ->orderBy('used_seconds')
            ->orderBy('submitted_at')
            ->get();

        $rank = 0;
        $prevKey = null;
        $position = 0;

        foreach ($subs as $sub) {
            $position++;
            $key = $sub->score . '|' . $sub->used_seconds;
            if ($key !== $prevKey) {
                $rank = $position;
                $prevKey = $key;
            }
            if ((int) $sub->rank !== $rank) {
                $sub->rank = $rank;
                $sub->save();
            }
        }

        return $subs->count();
    }

    /** Default next Saturday 9:00 PM Asia/Dhaka timestamp. */
    public static function defaultNextSaturdayNinePm(): Carbon
    {
        $dhaka = now('Asia/Dhaka');
        $target = $dhaka->copy()->next(Carbon::SATURDAY)->setTime(21, 0, 0);
        if ($dhaka->isSaturday() && $dhaka->hour < 21) {
            $target = $dhaka->copy()->setTime(21, 0, 0);
        }

        return $target->utc();
    }
}
