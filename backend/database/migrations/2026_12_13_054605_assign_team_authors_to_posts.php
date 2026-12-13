<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Bylines that named the site instead of a person. */
    private const GENERIC = ['bd3schools', 'bd3schools Team'];

    /** The content writers, picked by the slug so every copy of the site gets the same byline. */
    private const WRITERS = ['Nowrin', 'Injam'];

    /**
     * Give every article signed by "bd3schools" a writer from the team.
     */
    public function up(): void
    {
        DB::table('posts')->whereIn('author', self::GENERIC)->orderBy('id')->get(['id', 'slug'])
            ->each(fn (object $post) => DB::table('posts')->where('id', $post->id)->update([
                'author' => self::WRITERS[crc32($post->slug) % count(self::WRITERS)],
            ]));
    }

    public function down(): void
    {
        DB::table('posts')->whereIn('author', self::WRITERS)->update(['author' => 'bd3schools Team']);
    }
};
