<?php

use App\Services\CoverImages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 52nd special BCS (police and administration) update post (29 Dec 2026), stored in seeders/data/posts.json.
     *
     * Each goes live by itself at its own time: slug => minutes after this migration runs.
     */
    private const GOES_LIVE_AFTER = [
        'bcs-preliminary-last-30-days-revision-plan' => 0,
        'bcs-preliminary-subject-wise-target-marks' => 0,
        'bcs-written-bangla-preparation-guide' => 0,
        'bcs-written-international-affairs-preparation' => 0,
        'bcs-written-general-science-technology-preparation' => 0,
        'bcs-written-data-quotation-source-bank' => 0,
        'bcs-technical-professional-cadre-written-preparation' => 0,
        'bcs-preliminary-to-written-transition-plan' => 0,
        'bcs-viva-dress-code-etiquette-body-language' => 0,
        'bcs-viva-cadre-wise-questions' => 0,
        'bank-exam-data-interpretation-practice' => 0,
        'bank-exam-analytical-ability-puzzle' => 0,
        'medical-admission-biology-chapter-wise-preparation' => 0,
        'primary-teacher-exam-bangla-preparation' => 0,
        'primary-teacher-exam-gk-preparation' => 0,
        'ntrca-viva-preparation-guide' => 0,
        'bangla-to-english-translation-govt-job-exam' => 0,
        'govt-job-viva-documents-checklist' => 0,
        'how-to-read-govt-job-circular' => 0,
        'ministry-directorate-exam-common-questions' => 0,
    ];

    /**
     * Add the new posts. Every post already on the site is left as it is.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $posts = collect(json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');
        $existing = DB::table('posts')->whereIn('slug', array_keys(self::GOES_LIVE_AFTER))->pluck('slug')->all();
        $now = now();

        // All on the same day in Bangladesh: run late in the day, the gaps between them become shorter.
        $left = $now->diffInMinutes(Carbon::now('Asia/Dhaka')->setTime(23, 50), false);
        $longest = max(self::GOES_LIVE_AFTER);
        $scale = $longest > 0 ? max(0, min(1, $left / $longest)) : 0;

        foreach (self::GOES_LIVE_AFTER as $slug => $minutes) {
            if (in_array($slug, $existing, true)) {
                continue;
            }

            $post = $posts[$slug];
            $publishedAt = $now->copy()->addSeconds((int) round($minutes * 60 * $scale))->utc()->toDateTimeString();

            DB::table('posts')->insert([
                'slug' => $slug,
                'title' => $post['title'],
                'category' => $post['category'],
                'lang' => $post['lang'],
                'excerpt' => $post['excerpt'],
                'body' => $post['body'],
                'cover_image' => $post['cover_image'],
                'author' => $post['author'],
                'tags' => json_encode($post['tags'], JSON_UNESCAPED_UNICODE),
                'meta_title' => $post['meta_title'],
                'meta_description' => $post['meta_description'],
                'is_featured' => (bool) $post['is_featured'],
                'is_published' => true,
                'published_at' => $publishedAt,
                'created_at' => $now,
                'updated_at' => $publishedAt,
            ]);
        }

        CoverImages::storeFromRepository();
        PageShell::refresh();
    }

    /**
     * Remove only these posts.
     */
    public function down(): void
    {
        DB::table('posts')->whereIn('slug', array_keys(self::GOES_LIVE_AFTER))->delete();
    }
};
