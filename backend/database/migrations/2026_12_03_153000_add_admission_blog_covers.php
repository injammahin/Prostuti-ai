<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SLUGS = [
        'du-a-unit-admission-preparation-guideline-2026-27',
        'du-b-unit-arts-law-social-science-preparation-2026',
        'du-c-unit-business-studies-preparation-2026',
        'du-10-years-previous-question-analysis',
        'ru-admission-2026-27-unit-wise-syllabus-tips',
        'ju-admission-2026-27-a-b-c-d-e-unit-guide',
        'cu-admission-2026-27-units-marks-strategy',
        'jnu-admission-2026-27-own-test-preparation',
        'ku-admission-2026-27-science-life-science-guide',
        'buet-admission-2026-27-preliminary-written-guide',
        'kuet-ruet-engineering-admission-preparation-2026',
        'mist-admission-2026-27-a-b-c-unit-guide',
        'gst-cluster-admission-2026-27-20-universities-guide',
        'agri-cluster-admission-2026-27-9-universities-guide',
        'medical-mbbs-bds-admission-2026-27-preparation',
        'university-admission-english-grammar-vocabulary-mastery',
        'university-admission-bangla-1st-2nd-paper-tips',
        'admission-negative-marking-safe-attempt-formula',
        'hsc-to-university-admission-30-day-study-routine',
        'how-to-choose-university-units-science-arts-commerce',
    ];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();
        foreach (self::SLUGS as $slug) {
            DB::table('posts')
                ->where('slug', $slug)
                ->update([
                    'cover_image' => "/covers/blog/{$slug}.jpg",
                    'updated_at' => $now,
                ]);
        }

        PageShell::refresh();
    }

    public function down(): void
    {
        DB::table('posts')->whereIn('slug', self::SLUGS)->update(['cover_image' => null]);
    }
};
