<?php

namespace App\Services;

use App\Models\PageView;
use Illuminate\Support\Carbon;

/**
 * Which pages people reach from a search engine. A short page that is found this way keeps its place in search results;
 * one that nobody found after a fair trial gives it up (see worthIndexing).
 */
class SearchVisits
{
    private const ENGINES = ['google.', 'bing.', 'yahoo.', 'duckduckgo.', 'yandex.', 'ecosia.', 'brave.'];

    /** How far back a visit still counts. */
    private const DAYS = 120;

    /** A new page gets this long to be found, however short it is. */
    private const TRIAL_DAYS = 60;

    /**
     * Whether a short page should still be offered to search engines.
     */
    public static function worthIndexing(string $path, ?Carbon $created): bool
    {
        return $created === null || $created->gt(now()->subDays(self::TRIAL_DAYS)) || self::isFound($path);
    }

    public static function isFound(string $path): bool
    {
        return isset(self::paths()[self::key($path)]);
    }

    /**
     * @return array<string, true> pages with a visit from a search engine, as keys
     */
    private static function paths(): array
    {
        return PageShell::remember('search-visits', fn (): array => PageView::query()
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->where(fn ($query) => collect(self::ENGINES)->each(fn (string $engine) => $query->orWhere('referrer', 'like', "%{$engine}%")))
            ->where(fn ($query) => collect(['/questions/', '/current-affairs/', '/admission/'])->each(fn (string $section) => $query->orWhere('path', 'like', "{$section}%")))
            ->distinct()->pluck('path')
            ->mapWithKeys(fn (string $path): array => [self::key($path) => true])
            ->all());
    }

    /** A question counts by its number: the words after it in the address may have changed. */
    private static function key(string $path): string
    {
        $path = rtrim((string) strtok($path, '?'), '/');

        return preg_match('#^/questions/\d+#', $path, $matches) ? $matches[0] : $path;
    }
}
