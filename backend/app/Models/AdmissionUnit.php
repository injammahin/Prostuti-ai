<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One admission test of a university or cluster (e.g. DU Science unit, GST A unit), with its tentative date.
 */
#[Fillable(['admission_institution_id', 'code', 'slug', 'short', 'name_en', 'name_bn', 'aliases', 'covers', 'usual_groups', 'groups_status', 'exam_date', 'date_status', 'note', 'sort'])]
class AdmissionUnit extends Model
{
    /** How sure a date or group list is: confirmed (2+ outlets), reported (one), previous session, or still to check. */
    public const STATUSES = [
        'confirmed' => 'Confirmed by 2+ news reports',
        'reported' => 'Reported by one source',
        'previous_session' => 'From the 2025-26 session',
        'verify' => 'Not confirmed: check the circular',
    ];

    /**
     * @return BelongsTo<AdmissionInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(AdmissionInstitution::class, 'admission_institution_id');
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /**
     * @return HasMany<AdmissionQuestionSet, $this>
     */
    public function questionSets(): HasMany
    {
        return $this->hasMany(AdmissionQuestionSet::class, 'admission_unit_id')->orderByDesc('session');
    }

    /**
     * "DU · Science unit", for lists in the admin panel.
     */
    public function label(): string
    {
        return ($this->institution?->short_en ?: $this->institution?->name_en).' · '.$this->name_en;
    }

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'usual_groups' => 'array',
            'exam_date' => 'date',
        ];
    }
}
