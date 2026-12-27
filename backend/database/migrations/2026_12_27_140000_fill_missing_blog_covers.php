<?php

use App\Services\CoverImages;
use App\Services\CurrentAffairPages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEFAULT_COVER = '/covers/blog/blog-default.jpg';

    /**
     * Give every post without a cover one: the cover in posts.json, else a file named after the slug,
     * else the weekly or the default cover. All covers are then stored in the database.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $fromJson = collect(json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true, flags: JSON_THROW_ON_ERROR))
            ->pluck('cover_image', 'slug');
        $exists = fn (?string $path): bool => $path !== null && $path !== ''
            && (is_file(base_path('../frontend/public').$path) || is_file(public_path().$path));

        $posts = DB::table('posts')->where(fn ($query) => $query->whereNull('cover_image')->orWhere('cover_image', ''))->get(['id', 'slug', 'category']);

        foreach ($posts as $post) {
            $cover = collect([$fromJson[$post->slug] ?? null])
                ->merge(collect(['jpg', 'webp', 'png'])->map(fn (string $type) => "/covers/blog/{$post->slug}.{$type}"))
                ->first($exists)
                ?? ($post->category === 'current-affairs' ? CurrentAffairPages::COVER : self::DEFAULT_COVER);

            DB::table('posts')->where('id', $post->id)->update(['cover_image' => $cover]);
        }

        CoverImages::storeFromRepository();
        PageShell::refresh();
    }

    /**
     * Covers are kept.
     */
    public function down(): void {}
};
