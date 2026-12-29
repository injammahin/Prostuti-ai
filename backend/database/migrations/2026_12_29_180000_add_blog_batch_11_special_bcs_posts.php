<?php

use App\Services\CoverImages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 11 (29 Dec 2026): 20 posts on the 52nd special BCS circular, stored in seeders/data/posts.json. Also marks the older update post as overtaken by the circular.
     *
     * Each goes live by itself at its own time: slug => minutes after this migration runs.
     */
    private const GOES_LIVE_AFTER = [
        '52nd-special-bcs-circular-2026-published' => 0,
        '52nd-special-bcs-mark-distribution' => 0,
        '52nd-special-bcs-syllabus' => 0,
        '52nd-special-bcs-online-apply-guide' => 0,
        '52nd-special-bcs-age-eligibility' => 20,
        '52nd-special-bcs-physical-requirements' => 40,
        '52nd-special-bcs-intelligence-test' => 60,
        '52nd-special-bcs-viva-preparation' => 80,
        '52nd-special-bcs-75-day-study-plan' => 100,
        '52nd-special-bcs-bangla-preparation' => 120,
        '52nd-special-bcs-english-preparation' => 140,
        '52nd-special-bcs-bangladesh-affairs-preparation' => 160,
        '52nd-special-bcs-international-affairs-preparation' => 180,
        '52nd-special-bcs-math-reasoning-preparation' => 200,
        '52nd-special-bcs-negative-marking-strategy' => 220,
        '52nd-special-bcs-admin-vs-police-cadre' => 240,
        '52nd-special-bcs-rumors-fact-check' => 260,
        '52nd-special-bcs-vs-general-bcs' => 280,
        '52nd-special-bcs-most-repeated-topics' => 300,
        '52nd-special-bcs-last-week-exam-day-guide' => 320,
    ];

    private const OLD_POST_NOTE = '<blockquote><strong>হালনাগাদ (২৯ ডিসেম্বর ২০২৬):</strong> পিএসসি ৫২তম বিশেষ বিসিএসের বিজ্ঞপ্তি প্রকাশ করেছে। প্রশাসনে ৪০০ ও পুলিশে ৩০০ পদ, আবেদন ১০ থেকে ৩১ জানুয়ারি ২০২৭, বয়স ১ ডিসেম্বর ২০২৬ ধরে ২১–৩২ বছর। নিচের লেখাটি বিজ্ঞপ্তির আগের; সর্বশেষ সব তথ্য পড়ুন <a href="/blog/52nd-special-bcs-circular-2026-published">৫২তম বিশেষ বিসিএসের বিজ্ঞপ্তি প্রকাশ</a> লেখায়।</blockquote>'."\n";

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

        // The older post said the circular had not come out yet: point it to the new one.
        $old = DB::table('posts')->where('slug', '52nd-special-bcs-police-admin-update')->first();
        if ($old && ! str_starts_with((string) $old->body, '<blockquote><strong>হালনাগাদ')) {
            DB::table('posts')->where('id', $old->id)->update(['body' => self::OLD_POST_NOTE.$old->body, 'updated_at' => $now]);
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
