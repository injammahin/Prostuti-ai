<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SLUGS = [
        'bcs-preliminary-syllabus-marks-distribution',
        'how-to-use-previous-bcs-questions',
        'bcs-negative-marking-strategy',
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
