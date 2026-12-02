<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Drafts switched on in the post list before posts got a date by themselves (see Post::booted()) stayed hidden,
     * because the website only shows posts with a publish date: they are published now.
     */
    public function up(): void
    {
        DB::table('posts')->where('is_published', true)->whereNull('published_at')->update(['published_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Nothing to undo: the posts were meant to be on the website.
    }
};
