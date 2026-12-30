<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * The public blog: published articles, newest first.
 */
class PostController extends Controller
{
    public function index(): JsonResponse
    {
        $posts = Post::query()
            ->published()
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Post $post): array => $post->toWebsite());

        return response()->json([
            'data' => $posts,
            'categories' => Post::CATEGORIES,
        ]);
    }

    /**
     * One article with its full text, plus the ones closest to its topic.
     */
    public function show(string $slug): JsonResponse
    {
        $post = Post::query()->published()->where('slug', $slug)->firstOrFail();
        Post::withoutEvents(fn () => Post::withoutTimestamps(fn () => $post->increment('views')));

        $related = $post->related()->map(fn (Post $other): array => $other->toWebsite());

        return response()->json([
            'data' => $post->toWebsite(withBody: true),
            'related' => $related,
            // The most-read articles also show the live model test near the top.
            'popular' => in_array($post->slug, self::mostRead(), true),
        ]);
    }

    /**
     * Slugs of the 10 most-read published articles, counted again every hour.
     *
     * @return list<string>
     */
    private static function mostRead(): array
    {
        return Cache::remember('blog-most-read-10', 3600, fn (): array => Post::query()->published()->orderByDesc('views')->limit(10)->pluck('slug')->all());
    }
}
