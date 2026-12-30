<?php

use App\Services\CoverImages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 13 (31 Dec 2026): 8 posts on the 52nd special BCS intelligence test with sample questions and a Pro box, stored in seeders/data/posts.json.
     *
     * Each goes live by itself at its own time: slug => minutes after this migration runs.
     */
    private const GOES_LIVE_AFTER = [
        '52nd-special-bcs-intelligence-test-preparation' => 0,
        'bcs-intelligence-number-series-tricks' => 0,
        'bcs-intelligence-coding-decoding-tricks' => 0,
        'bcs-intelligence-blood-relation-direction' => 0,
        'bcs-intelligence-syllogism-logic-questions' => 30,
        'bcs-intelligence-calendar-clock-questions' => 60,
        'bcs-intelligence-practice-questions-with-answers' => 90,
        'bcs-intelligence-test-30-day-plan' => 120,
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
