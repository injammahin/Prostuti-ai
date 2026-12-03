<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

/**
 * A public university that holds its own admission test, or a cluster: one shared test for many universities.
 */
#[Fillable(['code', 'name_en', 'name_bn', 'short_en', 'short_bn', 'admission_type', 'official_url', 'total_seats', 'application_note', 'note', 'sources', 'sort', 'is_active'])]
class AdmissionInstitution extends Model
{
    public const TYPES = ['own_test' => 'Own admission test', 'cluster' => 'Cluster (shared test)'];

    /**
     * @return HasMany<AdmissionUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(AdmissionUnit::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<AdmissionClusterMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(AdmissionClusterMember::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /**
     * Adds the universities, units and cluster members of an admission list file. Ones already there (same code) are
     * left as they are, so edits made in the admin panel are never overwritten.
     */
    public static function importFromFile(string $path): int
    {
        $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $added = 0;

        foreach ($data['institutions'] as $sort => $item) {
            if (self::query()->where('code', $item['code'])->exists()) {
                continue;
            }

            $institution = self::query()->create([
                ...Arr::only($item, ['code', 'name_en', 'name_bn', 'short_en', 'short_bn', 'admission_type', 'official_url', 'total_seats', 'application_note', 'note', 'sources']),
                'sort' => $sort,
            ]);

            foreach ($item['units'] ?? [] as $unitSort => $unit) {
                $institution->units()->create([
                    ...Arr::only($unit, ['code', 'short', 'name_en', 'name_bn', 'covers', 'usual_groups', 'groups_status', 'exam_date', 'date_status', 'note']),
                    'sort' => $unitSort,
                ]);
            }

            foreach ($item['members'] ?? [] as $memberSort => $member) {
                $institution->members()->create([...Arr::only($member, ['name_en', 'name_bn', 'seats', 'seats_note']), 'sort' => $memberSort]);
            }

            $added++;
        }

        return $added;
    }

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
