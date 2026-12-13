<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 6 (13 Dec 2026), stored in seeders/data/posts.json: 5 published Bengali study guides (English vocabulary, grammar and literature, Bangla literature),
     * each with a WebP cover in frontend/public/covers/blog.
     */
    private const SLUGS = [
        'bcs-synonym-antonym-bangla-meaning',
        'english-literature-poets-authors-works-bcs',
        'bangla-sahitya-kobi-lekhok-grontho-bcs',
        'fill-in-the-blanks-bcs-govt-job',
        'choose-the-correct-sentence-bcs',
    ];

    /**
     * Add the new posts. Every post already on the site (and any of these already added) is left as it is.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $posts = collect(json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true, flags: JSON_THROW_ON_ERROR))
            ->whereIn('slug', self::SLUGS);
        $existing = DB::table('posts')->whereIn('slug', self::SLUGS)->pluck('slug')->all();
        $now = now();

        foreach ($posts as $post) {
            if (in_array($post['slug'], $existing, true)) {
                continue;
            }

            DB::table('posts')->insert([
                'slug' => $post['slug'],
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
                'published_at' => Carbon::parse($post['published_at'])->utc()->toDateTimeString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        PageShell::refresh();
    }

    /**
     * Remove only these posts.
     */
    public function down(): void
    {
        DB::table('posts')->whereIn('slug', self::SLUGS)->delete();
    }
};
