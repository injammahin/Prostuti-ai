<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A university that takes students through a cluster's shared test (shown on the cluster's page).
 */
#[Fillable(['admission_institution_id', 'name_en', 'name_bn', 'seats', 'seats_note', 'sort'])]
class AdmissionClusterMember extends Model
{
    /**
     * @return BelongsTo<AdmissionInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(AdmissionInstitution::class, 'admission_institution_id');
    }
}
