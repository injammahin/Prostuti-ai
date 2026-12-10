<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SLUG = '51st-special-bcs-question-solution-2026';

    /**
     * A draft for the 51st special BCS question solution (exam on 11 Dec 2026), stored in seeders/data/posts.json:
     * the solution images are added in the admin panel after the exam and the post is published from there.
     */
    public function up(): void
    {
        if (app()->runningUnitTests() || DB::table('posts')->where('slug', self::SLUG)->exists()) {
            return;
        }

        $post = collect(json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true, flags: JSON_THROW_ON_ERROR))
            ->firstWhere('slug', self::SLUG);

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
            'is_published' => false,
            'published_at' => '2026-12-11 06:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('posts')->where('slug', self::SLUG)->where('is_published', false)->delete();
    }
};
