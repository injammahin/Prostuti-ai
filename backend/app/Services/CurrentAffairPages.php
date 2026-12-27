<?php

namespace App\Services;

use App\Models\CurrentAffair;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Weekly current affairs pages: the hub (/current-affairs), one page per week, and one page per question.
 */
class CurrentAffairPages
{
    public const HUB = '/current-affairs';

    /** Cover image shared by every weekly current-affairs blog post. */
    public const COVER = '/covers/blog/current-affairs-weekly.jpg';

    private const FULL_WORDS = 25;

    private const HUB_NAME = 'সাম্প্রতিক বিষয়াবলি';

    public static function resolve(string $path): ?PublicPage
    {
        return match (true) {
            $path === self::HUB => self::hub(),
            (bool) preg_match('#^/current-affairs/week/(\d{4}-\d{2}-\d{2})$#', $path, $matches) => self::week($matches[1]),
            (bool) preg_match('#^/current-affairs/([a-z0-9-]+)$#', $path, $matches) => self::item($matches[1]),
            default => null,
        };
    }

    /**
     * Every week that has questions, newest first, with its national and international counts.
     *
     * @return Collection<int, array{week: string, path: string, label: string, national: int, international: int, updated: Carbon|null}>
     */
    public static function weeks(): Collection
    {
        return CurrentAffair::query()->published()
            ->selectRaw('week_start, scope, count(*) as total, max(updated_at) as updated')
            ->groupBy('week_start', 'scope')
            ->orderByDesc('week_start')
            ->get()
            ->groupBy(fn (CurrentAffair $row): string => $row->week_start->toDateString())
            ->map(fn (Collection $rows, string $week): array => [
                'week' => $week,
                'path' => CurrentAffair::weekPath($week),
                'label' => CurrentAffair::weekLabel($week),
                'national' => (int) ($rows->firstWhere('scope', 'national')?->total ?? 0),
                'international' => (int) ($rows->firstWhere('scope', 'international')?->total ?? 0),
                'updated' => $rows->max(fn (CurrentAffair $row): ?Carbon => $row->updated ? Carbon::parse($row->updated) : null),
            ])
            ->values();
    }

    /**
     * Sitemap entries: the hub, every week and every question.
     *
     * @return Collection<string, Carbon|null>
     */
    public static function paths(): Collection
    {
        $weeks = self::weeks();

        return collect([self::HUB => $weeks->max('updated')])
            ->merge($weeks->mapWithKeys(fn (array $week): array => [$week['path'] => $week['updated']]))
            ->merge(CurrentAffair::query()->published()->orderByDesc('week_start')->get(['slug', 'detail', 'created_at', 'updated_at'])
                ->filter(self::isWorthIndexing(...))
                ->mapWithKeys(fn (CurrentAffair $item): array => [$item->path() => $item->updated_at]));
    }

    /**
     * @return Collection<string, Collection<int, CurrentAffair>> national and international questions of one week
     */
    public static function itemsOf(string $week): Collection
    {
        $items = CurrentAffair::query()->published()->whereDate('week_start', $week)->orderBy('position')->orderBy('id')->get();

        return collect(CurrentAffair::SCOPES)->map(fn (string $label, string $scope): Collection => $items->where('scope', $scope)->values());
    }

    /**
     * The week's blog post (/blog/current-affairs-YYYY-MM-DD): the questions with short answers, each linking to its
     * own page. Made or rewritten from the week's questions; unpublished when the week has none.
     */
    public static function syncBlogPost(string $week): ?Post
    {
        $items = self::itemsOf($week);
        $all = $items->flatten(1);
        $slug = "current-affairs-{$week}";
        $post = Post::query()->firstWhere('slug', $slug);

        if ($all->isEmpty()) {
            $post?->update(['is_published' => false]);

            return $post;
        }

        $label = CurrentAffair::weekLabel($week);
        $body = '<p>'.e("{$label} সপ্তাহের গুরুত্বপূর্ণ জাতীয় ও আন্তর্জাতিক সাম্প্রতিক বিষয়াবলি প্রশ্নোত্তর আকারে। বিসিএস, ব্যাংক, প্রাইমারি, এনটিআরসিএ ও বিশ্ববিদ্যালয় ভর্তি পরীক্ষার প্রস্তুতির জন্য। প্রতিটি প্রশ্নে ক্লিক করলে সংক্ষিপ্ত তথ্য ও সূত্র পাবেন।").'</p>';

        foreach (CurrentAffair::SCOPES as $scope => $scopeLabel) {
            if ($items[$scope]->isEmpty()) {
                continue;
            }

            $body .= '<h2>'.e("{$scopeLabel} সাম্প্রতিক বিষয়াবলি").'</h2><ol>';
            foreach ($items[$scope] as $item) {
                $body .= '<li><a href="'.e($item->path()).'">'.e($item->question).'</a><br><strong>উত্তর:</strong> '.e($item->answer).'</li>';
            }
            $body .= '</ol>';
        }

        $body .= '<p><a href="'.e(CurrentAffair::weekPath($week)).'">এই সপ্তাহের সব প্রশ্ন দেখুন →</a> · <a href="'.self::HUB.'">সব সপ্তাহের সাম্প্রতিক বিষয়াবলি →</a></p>';

        $title = "সাপ্তাহিক সাম্প্রতিক বিষয়াবলি: {$label}";
        $first = $all->first();

        $post ??= new Post(['slug' => $slug]);
        $post->fill([
            'title' => $title,
            'category' => 'current-affairs',
            'lang' => 'bn',
            'excerpt' => "{$label} সপ্তাহের জাতীয় ({$items['national']->count()}টি) ও আন্তর্জাতিক ({$items['international']->count()}টি) সাম্প্রতিক বিষয়াবলি প্রশ্নোত্তর।",
            'body' => $body,
            'author' => $post->author ?: 'bd3schools',
            'cover_image' => $post->cover_image ?: self::COVER,
            'tags' => ['সাম্প্রতিক বিষয়াবলি', 'current affairs', 'জাতীয়', 'আন্তর্জাতিক', 'বিসিএস', 'চাকরির পরীক্ষা'],
            'meta_title' => PublicPage::searchTitle($title),
            'meta_description' => Str::limit("{$label}: জাতীয় ও আন্তর্জাতিক সাম্প্রতিক বিষয়াবলি প্রশ্নোত্তর। যেমন: {$first->question} উত্তর: {$first->answer}", 158),
            'is_published' => true,
            'published_at' => $post->published_at ?? Carbon::parse($week)->addDays(7)->setTime(8, 0)->min(now()),
        ])->save();

        return $post;
    }

    private static function hub(): ?PublicPage
    {
        $weeks = self::weeks();
        $latest = $weeks->first();

        return new PublicPage(
            path: self::HUB,
            title: 'সাপ্তাহিক সাম্প্রতিক বিষয়াবলি ২০২৬: জাতীয় ও আন্তর্জাতিক | bd3schools',
            description: 'প্রতি রবিবার হালনাগাদ: সপ্তাহের জাতীয় ও আন্তর্জাতিক সাম্প্রতিক বিষয়াবলি প্রশ্নোত্তর আকারে, তথ্যসূত্রসহ। বিসিএস, ব্যাংক, প্রাইমারি ও ভর্তি পরীক্ষার প্রস্তুতি। Weekly current affairs Bangladesh.',
            view: 'seo.current-affairs-hub',
            viewData: ['weeks' => $weeks, 'latest' => $latest, 'items' => $latest ? self::itemsOf($latest['week']) : collect(), 'updated' => $latest['updated'] ?? null],
            lang: 'bn',
            image: self::COVER,
            jsonLd: $weeks->isEmpty() ? [] : [[
                '@type' => 'ItemList',
                'name' => 'সাপ্তাহিক সাম্প্রতিক বিষয়াবলি',
                'itemListElement' => $weeks->values()->take(52)->map(fn (array $week, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => "সাম্প্রতিক বিষয়াবলি: {$week['label']}",
                    'url' => PublicPage::absolute($week['path']),
                ])->all(),
            ]],
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB],
        );
    }

    private static function week(string $week): ?PublicPage
    {
        $items = self::itemsOf($week);
        $all = $items->flatten(1);

        if ($all->isEmpty()) {
            return null;
        }

        $path = CurrentAffair::weekPath($week);
        $label = CurrentAffair::weekLabel($week);
        $updated = $all->max('updated_at');
        $first = $all->first();

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle("সাম্প্রতিক বিষয়াবলি: {$label}"),
            description: "{$label} সপ্তাহের জাতীয় ({$items['national']->count()}টি) ও আন্তর্জাতিক ({$items['international']->count()}টি) সাম্প্রতিক বিষয়াবলি প্রশ্নোত্তর। যেমন: {$first->question} উত্তর: {$first->answer}।",
            view: 'seo.current-affairs-week',
            viewData: ['label' => $label, 'items' => $items, 'updated' => $updated, 'weeks' => self::weeks(), 'week' => $week],
            lang: 'bn',
            type: 'article',
            image: self::COVER,
            jsonLd: [
                PublicPage::article($path, "সাপ্তাহিক সাম্প্রতিক বিষয়াবলি: {$label}", "{$label} সপ্তাহের জাতীয় ও আন্তর্জাতিক সাম্প্রতিক বিষয়াবলি প্রশ্নোত্তর।", $all->min('created_at')?->toIso8601String(), $updated?->toIso8601String(), self::COVER, 'bn'),
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => $all->take(30)->map(fn (CurrentAffair $item): array => [
                        '@type' => 'Question',
                        'name' => $item->question,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item->answer],
                    ])->values()->all(),
                ],
            ],
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB, $label => $path],
        );
    }

    /** A question with only a line of detail is a thin page: it stays in search results while new, or when people find it there. */
    private static function isWorthIndexing(CurrentAffair $item): bool
    {
        return count(preg_split('/\s+/u', trim(strip_tags((string) $item->detail)), -1, PREG_SPLIT_NO_EMPTY) ?: []) >= self::FULL_WORDS
            || SearchVisits::worthIndexing($item->path(), $item->created_at);
    }

    private static function item(string $slug): ?PublicPage
    {
        $item = CurrentAffair::query()->published()->firstWhere('slug', $slug);

        if (! $item) {
            return null;
        }

        $path = $item->path();
        $weekPath = CurrentAffair::weekPath($item->week_start);
        $label = CurrentAffair::weekLabel($item->week_start);
        $answerText = "উত্তর: {$item->answer}।".($item->answer_en ? " ({$item->answer_en})" : '');

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle($item->question),
            description: "{$answerText} {$item->detail}",
            view: 'seo.current-affairs-item',
            index: self::isWorthIndexing($item),
            viewData: [
                'item' => $item,
                'scopeLabel' => CurrentAffair::SCOPES[$item->scope] ?? '',
                'weekLabel' => $label,
                'weekPath' => $weekPath,
                'updated' => $item->updated_at,
                'related' => CurrentAffair::query()->published()->whereDate('week_start', $item->week_start)->whereKeyNot($item->id)
                    ->orderByRaw('scope = ? desc', [$item->scope])->orderBy('position')->limit(8)->get(),
            ],
            lang: 'bn',
            type: 'article',
            jsonLd: [
                PublicPage::article($path, $item->question, $answerText, $item->created_at?->toIso8601String(), $item->updated_at?->toIso8601String(), null, 'bn'),
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_values(array_filter([
                        ['@type' => 'Question', 'name' => $item->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => "{$item->answer}। {$item->detail}"]],
                        $item->question_en && $item->answer_en ? ['@type' => 'Question', 'name' => $item->question_en, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item->answer_en]] : null,
                    ])),
                ],
            ],
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB, $label => $weekPath, PublicPage::fit($item->question, 40) => $path],
        );
    }
}
