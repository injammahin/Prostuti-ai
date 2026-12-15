<?php

namespace App\Services;

/**
 * Everything one public page needs in its HTML: search tags, structured data, visible content, and the API data React
 * starts with (so it shows the same content without loading it again).
 */
class PublicPage
{
    /**
     * @param  array<string, mixed>  $viewData
     * @param  list<array<string, mixed>>  $jsonLd
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $crumbs  name => path, from the home page to this one: shown and marked up the same
     * @param  array<string, string>  $links  "prev" / "next" => path
     * @param  array<string, string>  $alternates  language (hreflang) => path of the same page in it
     */
    public function __construct(
        public string $path,
        public string $title,
        public string $description,
        public string $view,
        public array $viewData = [],
        public string $lang = 'en',
        public string $type = 'website',
        public ?string $image = null,
        public array $jsonLd = [],
        public array $data = [],
        public bool $index = true,
        public array $crumbs = [],
        public array $links = [],
        public array $alternates = [],
    ) {
        $this->description = self::sentences($description, 160);
    }

    /**
     * For descriptions: whole sentences that fit (when they fill at least half of it), so search results don't show a
     * sentence cut off with "…"; a single long sentence is shortened at a word.
     */
    public static function sentences(string $text, int $length): string
    {
        $text = str($text)->squish()->toString();

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        preg_match_all('/[^।.!?]+[।.!?]+(?=\s|$)/u', $text, $matches);
        $kept = '';

        foreach ($matches[0] as $sentence) {
            $next = trim($kept.' '.trim($sentence));

            if (mb_strlen($next) > $length) {
                break;
            }

            $kept = $next;
        }

        return mb_strlen($kept) >= $length / 2 ? $kept : self::fit($text, $length);
    }

    /**
     * Shortened at a word, so nothing is cut off in search results.
     */
    /**
     * A mailto link with the address written as HTML character codes: shown normally, but not plain text for address scrapers.
     */
    public static function emailLink(string $email, string $class = ''): string
    {
        $encoded = implode('', array_map(fn (string $char): string => '&#'.mb_ord($char).';', mb_str_split($email)));

        return '<a href="&#109;&#97;&#105;&#108;&#116;&#111;&#58;'.$encoded.'"'.($class ? ' class="'.e($class).'"' : '').'>'.$encoded.'</a>';
    }

    public static function fit(string $text, int $length): string
    {
        $text = str($text)->squish()->toString();

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return preg_replace(['/\s+\S*$/u', '/[\s,;:–—|-]+$/u'], '', mb_substr($text, 0, $length - 1)).'…';
    }

    /** Longest <title> we send; longer ones are cut off in search results. */
    public const TITLE_LENGTH = 70;

    /**
     * A <title> of at most 70 characters: "<title> | bd3schools" when the brand fits, otherwise the title alone.
     */
    public static function searchTitle(string $title): string
    {
        $title = (string) preg_replace('/\s*[|—–-]\s*bd3schools.*$/u', '', str($title)->squish()->toString());
        $branded = "{$title} | bd3schools";

        return mb_strlen($branded) <= self::TITLE_LENGTH ? $branded : self::fit($title, self::TITLE_LENGTH);
    }

    /**
     * Structured data of this page.
     *
     * @return list<array<string, mixed>>
     */
    public function graph(): array
    {
        return $this->crumbs ? [...$this->jsonLd, self::breadcrumbs($this->crumbs)] : $this->jsonLd;
    }

    /**
     * Its visible content.
     */
    public function content(): string
    {
        return view($this->view, [...$this->viewData, 'crumbs' => $this->crumbs])->render();
    }

    /** The language and country for share previews (og:locale). The website is for Bangladesh, its English study abroad pages for everyone. */
    public function locale(): string
    {
        return str_starts_with("{$this->path}/", StudyAbroadEnglish::HOME.'/') ? 'en_US' : 'bn_BD';
    }

    public function url(): string
    {
        return self::absolute($this->path);
    }

    public static function absolute(string $path): string
    {
        if (preg_match('#^https?://#', $path)) {
            return $path;
        }

        return config('seo.site').($path === '/' ? '/' : '/'.trim($path, '/'));
    }

    /**
     * @param  array<string, string>  $items  name => path, from the home page to this one
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $items): array
    {
        $position = 0;

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->map(function (string $path, string $name) use (&$position): array {
                return ['@type' => 'ListItem', 'position' => ++$position, 'name' => $name, 'item' => self::absolute($path)];
            })->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(string $path, string $headline, string $description, ?string $published, ?string $modified, ?string $image, string $lang, string $type = 'Article', ?string $basedOn = null, ?array $author = null): array
    {
        $organization = ['@id' => config('seo.site').'/#organization'];

        return array_filter([
            '@type' => $type,
            '@id' => self::absolute($path).'#article',
            'mainEntityOfPage' => self::absolute($path),
            'headline' => str($headline)->limit(107)->toString(),
            'description' => $description,
            'image' => self::absolute($image ?: ShareImage::forPath($path) ?: '/icon-512.png'),
            'datePublished' => $published,
            'dateModified' => $modified ?: $published,
            'inLanguage' => $lang,
            'author' => $author ?? $organization,
            'publisher' => $organization,
            'isBasedOn' => $basedOn,
        ], fn (mixed $value): bool => $value !== null);
    }
}
