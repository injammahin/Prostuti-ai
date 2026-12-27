<?php

use App\Services\CoverImages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 9 (27 Dec 2026), stored in seeders/data/posts.json: 15 Bengali grammar, GK, math and job-process guides.
     *
     * Each goes live by itself at its own time: slug => minutes after this migration runs.
     */
    private const GOES_LIVE_AFTER = [
        'bangla-karok-bibhakti-rules-job-exam' => 0,
        'bangla-ek-kothay-prokash-job-exam' => 0,
        'english-voice-narration-rules-job-exam' => 0,
        'english-subject-verb-agreement-rules-job-exam' => 0,
        'english-one-word-substitution-job-exam' => 0,
        'bangladesh-constitution-amendments-gk' => 0,
        'countries-capitals-currencies-gk' => 0,
        'everyday-science-gk-questions-job-exam' => 0,
        'bangladesh-ancient-medieval-history-gk' => 0,
        'language-movement-1952-gk-questions' => 0,
        'percentage-profit-loss-shortcuts-job-exam' => 0,
        'time-work-speed-distance-shortcuts-job-exam' => 0,
        'ntrca-written-exam-preparation-guide' => 0,
        'govt-job-medical-test-joining-process' => 0,
        'university-admission-english-preparation-guide' => 0,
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
                'is_featured' => false,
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
