<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 5 (10 Dec 2026), stored in seeders/data/posts.json: 10 published Bengali posts on BCS, admission
     * tests, SSC/HSC 2027 and Ramadan 2027, each with a WebP cover in frontend/public/covers/blog.
     */
    private const SLUGS = [
        'repeat-cadre-50th-bcs-result-delay',
        '51st-special-bcs-exam-instructions-question-solution',
        'du-admission-2026-27-question-solution',
        'du-admission-result-2026-27',
        'medical-admission-test-2026-27-question-solution-result',
        'psc-non-cadre-recruitment-2026',
        'ramadan-calendar-2027-sehri-iftar-time',
        'ssc-exam-2027-date-routine',
        'hsc-routine-2027',
        '46th-bcs-gazette-2026-joining',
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
