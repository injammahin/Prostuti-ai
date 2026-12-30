<?php

namespace App\Models;

use App\Observers\IndexNowObserver;
use App\Services\BkashPayments;
use App\Services\ExamPages;
use Database\Factories\PostFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A blog article shown on the website (/blog), written in the admin panel.
 */
#[ObservedBy(IndexNowObserver::class)]
#[Fillable(['slug', 'title', 'category', 'lang', 'excerpt', 'body', 'cover_image', 'author', 'tags', 'attachments', 'is_featured', 'meta_title', 'meta_description', 'published_at', 'is_published'])]
class Post extends Model
{
    /** The team members who can be shown as an article's writer (see the About page). */
    public const AUTHORS = ['Nowrin', 'Injam', 'Mahin Nur', 'Parvez'];

    /** @use HasFactory<PostFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'guide' => 'Preparation guide',
        'bcs' => 'BCS',
        'bank' => 'Bank jobs',
        'ntrca' => 'NTRCA',
        'primary' => 'Primary teacher',
        'tips' => 'Study tips',
        'news' => 'News & updates',
        'current-affairs' => 'Current affairs',
    ];

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Words of an address that say nothing about its topic. */
    private const COMMON_WORDS = ['bcs', 'job', 'exam', 'exams', 'preparation', 'guide', 'question', 'questions', 'solution', 'for', 'the', 'and', 'to', 'how', 'of', 'in', 'pdf', '2026', '2027', 'bangla', 'bangladesh'];

    /**
     * The published articles closest to this one: by the words of their address and their tags, then the same category.
     *
     * @return Collection<int, Post>
     */
    public function related(int $limit = 6): Collection
    {
        $words = fn (string $slug): array => array_diff(explode('-', $slug), self::COMMON_WORDS);
        $tags = fn (Post $post): array => array_map(mb_strtolower(...), $post->tags ?? []);
        [$ownWords, $ownTags] = [$words($this->slug), $tags($this)];

        $ids = self::query()->published()->whereKeyNot($this->id)->orderByDesc('published_at')->get(['id', 'slug', 'tags', 'category', 'lang'])
            ->sortByDesc(fn (Post $other): int => 3 * count(array_intersect($ownWords, $words($other->slug)))
                + 2 * count(array_intersect($ownTags, $tags($other)))
                + ($other->category === $this->category ? 2 : 0)
                + ($other->lang === $this->lang ? 1 : 0))
            ->take($limit)->pluck('id');

        return self::query()->whereKey($ids)->get()->sortBy(fn (Post $post): int => (int) $ids->search($post->id))->values()->toBase();
    }

    /** Its address: solutions of BCS papers have their own pages under /bcs. */
    public function path(): string
    {
        return ExamPages::moved("/blog/{$this->slug}") ?? "/blog/{$this->slug}";
    }

    /**
     * The questions and answers of its "সাধারণ জিজ্ঞাসা (FAQ)" section: each <h3> question with the paragraphs below it.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function faq(): array
    {
        $parts = preg_split('#<h2[^>]*>[^<]*(?:FAQ|সাধারণ জিজ্ঞাসা)[^<]*</h2>#iu', (string) $this->body, 2);

        if (count($parts) < 2) {
            return [];
        }

        $section = preg_split('#<h2[\s>]#i', $parts[1])[0];
        preg_match_all('#<h3[^>]*>(.*?)</h3>(.*?)(?=<h3[\s>]|$)#is', $section, $matches, PREG_SET_ORDER);

        return collect($matches)
            ->map(fn (array $match): array => [
                'question' => trim(html_entity_decode(strip_tags($match[1]))),
                'answer' => trim(html_entity_decode(strip_tags($match[2]))),
            ])
            ->filter(fn (array $item): bool => $item['question'] !== '' && $item['answer'] !== '')
            ->values()
            ->all();
    }

    /** Roughly how long the article takes to read (about 200 words a minute). */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body)) / 200));
    }

    /**
     * The fields the website needs; the full body only on the article page.
     *
     * @return array<string, mixed>
     */
    public function toWebsite(bool $withBody = false): array
    {
        return [
            'slug' => $this->slug,
            'url' => $this->path(),
            'title' => $this->title,
            'category' => $this->category,
            'category_label' => self::CATEGORIES[$this->category] ?? Str::headline($this->category),
            'lang' => $this->lang,
            'excerpt' => $this->excerpt,
            'cover_image' => $this->coverUrl(),
            'author' => $this->author,
            'tags' => $this->tags ?? [],
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'reading_minutes' => $this->readingMinutes(),
            'is_featured' => $this->is_featured,
            ...($withBody ? [
                'meta_title' => $this->meta_title ?: $this->title,
                'meta_description' => $this->meta_description ?: Str::limit($this->excerpt, 160),
                'body' => $this->renderedBody(),
                'attachments' => $this->downloadableFiles(),
            ] : []),
        ];
    }

    /**
     * The article as safe HTML: images added in the editor get their public URL,
     * and anything the editor doesn't support (e.g. scripts) is dropped.
     * Each h2 gets an id (s1, s2, …) so a table of contents can link to it.
     */
    public function renderedBody(): string
    {
        $section = 0;
        $boxes = [];

        // The editor has no boxes, so a Pro box (<div class="pro-box"> … <div class="pro-cta">links</div></div>) is taken out,
        // its inside cleaned like the rest, and put back in its frame.
        $body = (string) preg_replace_callback('#<div class="pro-box">(.*?)<div class="pro-cta">(.*?)</div>\s*</div>#s', function (array $match) use (&$boxes): string {
            $links = preg_replace('#^<p>|</p>$#', '', trim(self::clean('<p>'.$match[2].'</p>')));
            $boxes[] = BkashPayments::priceInProBox('<div class="pro-box">'.self::clean($match[1]).'<div class="pro-cta">'.$links.'</div></div>');

            return '<p>%%PRO-BOX-'.(count($boxes) - 1).'%%</p>';
        }, (string) $this->body);

        $html = self::clean($body);

        foreach ($boxes as $index => $box) {
            $html = str_replace("<p>%%PRO-BOX-{$index}%%</p>", $box, $html);
        }

        return (string) preg_replace_callback('/<h2(?=[\s>])/', function () use (&$section): string {
            $section++;

            return "<h2 id=\"s{$section}\"";
        }, $html);
    }

    /**
     * Article HTML as the editor would show it: unsupported tags (scripts, styles) are dropped.
     */
    private static function clean(string $html): string
    {
        return RichContentRenderer::make($html)
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->toHtml();
    }

    /**
     * PDFs and other files attached for download.
     *
     * @return list<array{title: string, url: string, type: string, size: ?int}>
     */
    public function downloadableFiles(): array
    {
        return collect($this->attachments ?? [])
            ->filter(fn (array $file): bool => filled($file['file'] ?? null))
            ->map(fn (array $file): array => [
                'title' => $file['title'] ?? basename($file['file']),
                'url' => $this->publicUrl($file['file']),
                'type' => Str::upper(pathinfo($file['file'], PATHINFO_EXTENSION)),
                'size' => $file['size'] ?? (Storage::disk('public')->exists($file['file']) ? Storage::disk('public')->size($file['file']) : (file_exists(public_path(ltrim($file['file'], '/'))) ? filesize(public_path(ltrim($file['file'], '/'))) : null)),
            ])
            ->values()
            ->all();
    }

    private function coverUrl(): ?string
    {
        return blank($this->cover_image) ? null : $this->publicUrl($this->cover_image);
    }

    /** Uploads live on the public disk; full URLs and site paths are used as they are. */
    private function publicUrl(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * A post put on the website without a publish date (a draft switched on from the list) is published now; the
     * website only shows posts whose publish date has come.
     */
    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            if ($post->is_published && $post->published_at === null) {
                $post->published_at = now();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'attachments' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }
}
