<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 8 (27 Dec 2026), stored in seeders/data/posts.json: 15 Bengali job-exam and admission guides.
     *
     * Each goes live by itself at its own time: slug => minutes after this migration runs.
     */
    private const GOES_LIVE_AFTER = [
        'bangla-sandhi-rules-examples-job-exam' => 0,
        'bangla-samas-rules-examples-job-exam' => 37,
        'bangla-shuddho-banan-rules-job-exam' => 74,
        'english-preposition-rules-appropriate-preposition-job-exam' => 111,
        'bcs-written-math-preparation-guide' => 148,
        'bank-written-math-preparation-solved-examples' => 185,
        'bangladesh-rivers-gk-questions-job-exam' => 222,
        'important-international-treaties-conventions-gk' => 259,
        'bangladesh-international-organization-membership' => 296,
        'bcs-written-bangladesh-affairs-answer-writing' => 333,
        'bcs-written-computer-ict-preparation' => 370,
        'govt-job-written-exam-answer-writing-tips' => 407,
        'primary-assistant-teacher-viva-questions-answers' => 444,
        'university-admission-gk-preparation-guide' => 481,
        'bangladesh-geography-gk-facts-job-exam' => 518,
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
        $scale = max(0, min(1, $left / max(self::GOES_LIVE_AFTER)));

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
