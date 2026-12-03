<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single admission-test paper (one unit + one session, e.g. DU Science 2025-26).
 * Only sets with status "published" are shown on public pages.
 */
#[Fillable([
    'admission_unit_id',
    'session',
    'exam_date',
    'total_marks',
    'duration_min',
    'negative_mark',
    'source',
    'source_urls',
    'verified',
    'status',
])]
class AdmissionQuestionSet extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * @return BelongsTo<AdmissionUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(AdmissionUnit::class, 'admission_unit_id');
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'question_set_id')->orderBy('number_in_paper');
    }

    /**
     * @param  Builder<AdmissionQuestionSet>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED);
    }

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'negative_mark' => 'float',
            'source_urls' => 'array',
            'verified' => 'boolean',
        ];
    }
}
