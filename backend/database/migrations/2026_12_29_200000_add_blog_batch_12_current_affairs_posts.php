<?php

use App\Services\CoverImages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 12 (29 Dec 2026): 20 current-affairs posts (10 Bangladesh, 10 international) with a Pro box, stored in seeders/data/posts.json.
     *
     * Each goes live by itself at its own time: slug => minutes after this migration runs.
     */
    private const GOES_LIVE_AFTER = [
        'bangladesh-china-j-10ce-fighter-jet-deal-2026' => 0,
        'cop31-antalya-climate-summit-2026-gk' => 0,
        'bangladesh-turkey-t129-helicopter-deal-2026' => 0,
        'nobel-peace-prize-2026-navi-pillay' => 0,
        'bangladesh-ldc-graduation-extended-2029' => 25,
        'apec-shenzhen-summit-2026-trump-xi-putin-trilateral' => 50,
        'khalilur-rahman-un-general-assembly-president-81st-session' => 75,
        'un-secretary-general-selection-2026-caretaker-catherine-pollard' => 100,
        'rooppur-nuclear-power-plant-national-grid-2026' => 125,
        'uk-new-prime-minister-andy-burnham-2026' => 150,
        'bangladesh-budget-2026-27-key-facts' => 175,
        'g20-miami-summit-2026-doral-declaration' => 200,
        'bangladesh-first-test-win-in-australia-darwin-2026' => 225,
        'russia-ukraine-christmas-ceasefire-2026' => 250,
        'global-hunger-index-2026-bangladesh-rank-84' => 275,
        'brics-summit-2026-new-delhi-declaration' => 300,
        'bangladesh-japan-epa-economic-partnership-agreement-2026' => 325,
        'israel-new-pm-gadi-eisenkot-gaza-stabilization-force-2026' => 350,
        'bangladesh-13th-parliament-election-2026-tarique-rahman-prime-minister' => 375,
        'us-midterm-election-2026-results-gk' => 400,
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
