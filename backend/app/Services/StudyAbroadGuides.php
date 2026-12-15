<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The long guides of bd3schools Abroad: one Markdown file each in resources/data/abroad-guides, named after its address.
 *
 * The file starts with "key: value" lines between two "---": title, meta_title, description, keywords, topic, image, date,
 * updated and related (addresses of other guides). "## Common questions" with "### question" becomes the questions box,
 * a quote that starts with **Tip:**, **Warning:** or **Official:** becomes a coloured note. A guide dated in the future
 * appears on its day.
 */
class StudyAbroadGuides
{
    /**
     * @return Collection<string, array<string, mixed>> slug => guide, newest first
     */
    public static function all(): Collection
    {
        static $guides;

        $guides ??= collect(glob(resource_path('data/abroad-guides/*.md')) ?: [])
            ->mapWithKeys(fn (string $file): array => [basename($file, '.md') => self::read($file)]);

        return $guides
            ->filter(fn (array $guide): bool => Carbon::parse($guide['date'], 'Asia/Dhaka')->isPast())
            ->sortBy([['date', 'desc'], ['order', 'asc']]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        return self::all()->get($slug);
    }

    /**
     * The guides its author chose, then others on the same topic.
     *
     * @param  array<string, mixed>  $guide
     * @return Collection<int, array<string, mixed>>
     */
    public static function related(array $guide): Collection
    {
        $others = self::all()->except($guide['slug']);

        return collect($guide['related'])->map(fn (string $slug): ?array => $others->get($slug))->filter()
            ->concat($others->where('topic', $guide['topic']))
            ->concat($others)
            ->unique('slug')->take(6)->values();
    }

    /**
     * @return array<string, mixed>
     */
    private static function read(string $file): array
    {
        $slug = basename($file, '.md');
        [, $head, $text] = explode("---\n", str_replace("\r\n", "\n", (string) file_get_contents($file)), 3);
        $meta = collect(explode("\n", trim($head)))->mapWithKeys(fn (string $line): array => [Str::before($line, ':') => trim(Str::after($line, ':'))])->all();

        $parts = preg_split('/^## Common questions\n/m', $text, 2);
        $faq = [];
        preg_match_all('/^### (.+)\n+([\s\S]+?)(?=^### |\z)/m', $parts[1] ?? '', $questions, PREG_SET_ORDER);
        foreach ($questions as [, $question, $answer]) {
            $faq[] = [trim($question), Str::squish($answer)];
        }

        $sections = [];
        $html = (string) preg_replace_callback('#<h2>(.*?)</h2>#', function (array $match) use (&$sections): string {
            $id = Str::slug(html_entity_decode(strip_tags($match[1])));
            $sections[$id] = html_entity_decode(strip_tags($match[1]));

            return "<h2 id=\"{$id}\">{$match[1]}</h2>";
        }, Str::markdown($parts[0]));

        $notes = ['Tip' => 'is-tip', 'Warning' => 'is-warning', 'Official' => 'is-official'];
        $html = (string) preg_replace_callback('#<blockquote>\s*<p><strong>(Tip|Warning|Official):#', fn (array $match): string => "<blockquote class=\"{$notes[$match[1]]}\"><p><strong>{$match[1]}:", $html);
        $html = str_replace(['<table>', '</table>', '<a href="http'], ['<div class="table"><table>', '</table></div>', '<a target="_blank" rel="noopener" href="http'], $html);
        $html = (string) preg_replace('#<p><img src="([^"]+)" alt="([^"]*)" title="([^"]*)" /></p>#', '<figure><img src="$1" alt="$2" width="1280" height="640" loading="lazy" decoding="async"><figcaption>$3</figcaption></figure>', $html);

        $words = str_word_count(strip_tags($html)) + str_word_count(implode(' ', array_merge(...($faq ?: [['']]))));

        return [
            'updated' => $meta['date'],
            'order' => 99,
            ...$meta,
            'slug' => $slug,
            'url' => StudyAbroadEnglish::HOME."/guides/{$slug}",
            'image' => "/images/abroad/guides/{$slug}.webp",
            'card' => "/images/abroad/guides/{$slug}-card.webp",
            'related' => array_filter(array_map('trim', explode(',', $meta['related'] ?? ''))),
            'credit' => self::credits()[$slug] ?? null,
            'sections' => $sections,
            'html' => $html,
            'faq' => $faq,
            'words' => $words,
            'minutes' => max(1, (int) round($words / 220)),
        ];
    }

    /**
     * @return array<string, array{string, string, string}> slug => [photographer, licence, page of the photo]
     */
    private static function credits(): array
    {
        static $credits;

        return $credits ??= json_decode((string) @file_get_contents(resource_path('data/abroad-guides/credits.json')), true) ?: [];
    }
}
