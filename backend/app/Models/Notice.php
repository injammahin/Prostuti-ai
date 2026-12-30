<?php

namespace App\Models;

use App\Observers\IndexNowObserver;
use App\Observers\NoticePushObserver;
use App\Services\Bangla;
use App\Services\PublicPage;
use Database\Factories\NoticeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A job circular, exam date, admit card, result or other official update shown on the website.
 * Its dates also feed the "Exam dates" calendar.
 */
#[ObservedBy([IndexNowObserver::class, NoticePushObserver::class])]
#[Fillable(['slug', 'title', 'title_bn', 'org', 'org_bn', 'exam_id', 'type', 'summary', 'summary_bn', 'meta_description', 'url', 'apply_url', 'published_on', 'apply_from', 'apply_until', 'exam_date', 'verified_on', 'changes', 'is_published', 'category', 'status', 'post_name', 'posts', 'vacancies', 'eligibility', 'age_limit', 'fee', 'how_to_apply', 'attachment'])]
class Notice extends Model
{
    /** @use HasFactory<NoticeFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'circular' => 'Job circular',
        'deadline' => 'Deadline extended',
        'admit' => 'Admit card',
        'schedule' => 'Exam date',
        'seat' => 'Seat plan',
        'syllabus' => 'Syllabus change',
        'result' => 'Result',
        'viva' => 'Viva schedule',
        'other' => 'Other',
    ];

    /** Notices published within this many days are marked "New". */
    public const NEW_FOR_DAYS = 3;

    /** Sections of the notice board ([English, Bangla]); each has its own page at /notices/category/{key}. */
    public const CATEGORIES = [
        'bcs' => ['BCS', 'বিসিএস'],
        'bank' => ['Bank', 'ব্যাংক'],
        'primary' => ['Primary', 'প্রাথমিক'],
        'ntrca' => ['NTRCA', 'এনটিআরসিএ'],
        'govt' => ['Govt', 'সরকারি'],
        'autonomous' => ['Autonomous', 'স্বায়ত্তশাসিত'],
        'admission' => ['Admission', 'ভর্তি'],
        'others' => ['Others', 'অন্যান্য'],
    ];

    /** @var array<string, array{string, string}> */
    public const STATUSES = [
        'upcoming' => ['Application opens soon', 'শীঘ্রই আবেদন শুরু'],
        'open' => ['Application open', 'আবেদন চলছে'],
        'closing' => ['Closing soon', 'আবেদনের শেষ সময় ঘনিয়ে এসেছে'],
        'closed' => ['Application closed', 'আবেদন শেষ'],
        'admit' => ['Admit card published', 'প্রবেশপত্র প্রকাশিত'],
        'exam' => ['Exam date published', 'পরীক্ষার তারিখ প্রকাশিত'],
        'result' => ['Result published', 'ফলাফল প্রকাশিত'],
    ];

    /** An open application is "closing soon" this many days before its deadline. */
    public const CLOSING_DAYS = 3;

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** Official websites by organisation (as written in the admin panel, in lower case). */
    private const OFFICIAL_SITES = [
        'bpsc' => 'https://bpsc.gov.bd',
        'ntrca' => 'https://ntrca.gov.bd',
        'dpe' => 'https://dpe.gov.bd',
        'bangladesh bank' => 'https://www.bb.org.bd',
        'bscs' => 'https://erecruitment.bb.org.bd',
    ];

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->where('published_on', '<=', now()->toDateString());
    }

    /** Its address on the website. */
    public function path(): string
    {
        return "/notices/{$this->slug}";
    }

    /**
     * Its section of the notice board: as chosen in the admin panel, otherwise from its exam and organisation.
     */
    public function section(): string
    {
        return $this->category ?: match (true) {
            $this->exam?->slug === 'bcs-general' => 'bcs',
            in_array($this->exam?->slug, ['combined-bank', 'bangladesh-bank'], true) => 'bank',
            $this->exam?->slug === 'primary-teacher' => 'primary',
            $this->exam?->slug === 'ntrca' => 'ntrca',
            preg_match('/^bpsc$|public service commission|সরকারি কর্ম কমিশন/iu', $this->org) === 1 => 'bcs',
            preg_match('/ntrca|শিক্ষক নিবন্ধন/iu', $this->org) === 1 => 'ntrca',
            preg_match('/^dpe$|primary education|প্রাথমিক শিক্ষা/iu', $this->org) === 1 => 'primary',
            preg_match('/\bbank\b|ব্যাংক|bscs|bankers/iu', $this->org) === 1 => 'bank',
            preg_match('/ministry|division|directorate|department|office|commission|মন্ত্রণালয়|বিভাগ|অধিদপ্তর|অধিদফতর|দপ্তর|কার্যালয়/iu', $this->org) === 1 => 'govt',
            preg_match('/authority|corporation|board|university|institute|company|council|কর্তৃপক্ষ|কর্পোরেশন|করপোরেশন|বোর্ড|বিশ্ববিদ্যালয়|ইনস্টিটিউট|কাউন্সিল/iu', $this->org) === 1 => 'autonomous',
            default => 'others',
        };
    }

    /**
     * Where it stands: as chosen in the admin panel, otherwise from its type and deadline.
     */
    public function currentStatus(): ?string
    {
        $byDeadline = match (true) {
            $this->apply_until === null => null,
            $this->apply_until->endOfDay()->isPast() => 'closed',
            $this->apply_from?->isFuture() => 'upcoming',
            $this->apply_until->lte(today()->addDays(self::CLOSING_DAYS)) => 'closing',
            default => 'open',
        };

        // "Open" set by hand still follows the deadline: it becomes "closing soon" and then "closed" by itself.
        if (in_array($this->status, ['upcoming', 'open', 'closing'], true)) {
            return $byDeadline ?? $this->status;
        }

        return $this->status ?: match (true) {
            $this->type === 'result' => 'result',
            $this->type === 'admit' => 'admit',
            in_array($this->type, ['schedule', 'seat', 'viva'], true) => 'exam',
            default => $byDeadline,
        };
    }

    /**
     * The permanent web address of a circular: "{organisation}-job-circular-{year}", numbered when already taken.
     */
    public static function circularSlug(string $org, int $year, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($org), 80, '') ?: 'govt';
        $slug = "{$base}-job-circular-{$year}";
        $free = $slug;
        $number = 2;

        while (self::query()->where('slug', $free)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $free = "{$slug}-{$number}";
            $number++;
        }

        return $free;
    }

    /**
     * The notice of the same circular: the same application portal (http/https, "www." and a trailing slash do not
     * matter) and the same opening date. A portal alone is not enough: one portal can hold several circulars.
     */
    public static function sameCircular(?string $applyUrl, mixed $applyFrom): ?self
    {
        if (blank($applyUrl) || blank($applyFrom)) {
            return null;
        }

        $portal = self::portalKey($applyUrl);

        return self::query()
            ->whereNotNull('apply_url')
            ->whereDate('apply_from', Carbon::parse($applyFrom)->toDateString())
            ->get()
            ->first(fn (self $notice): bool => self::portalKey((string) $notice->apply_url) === $portal);
    }

    /**
     * "https://BEPZA.teletalk.com.bd/" and "http://bepza.teletalk.com.bd" are the same portal.
     */
    public static function portalKey(string $url): string
    {
        return rtrim(Str::lower((string) preg_replace('#^https?://(www\.)?#i', '', trim($url))), '/');
    }

    /** A job circular gets the bilingual "নিয়োগ বিজ্ঞপ্তি | Job Circular" title, heading and description. */
    public function isCircular(): bool
    {
        return $this->type === 'circular';
    }

    public function year(): int
    {
        return (int) ($this->published_on ?? now())->format('Y');
    }

    /**
     * "বাংলাদেশ ব্যাংক নিয়োগ বিজ্ঞপ্তি ২০২৬: ১৫০টি পদ | Bangladesh Bank Job Circular 2026: 150 Posts". The number of
     * posts keeps two circulars of one organisation apart in search results.
     */
    public function circularHeading(): string
    {
        $orgBn = $this->org_bn ?: $this->org;
        $total = $this->totalVacancies();
        $bangla = $total ? ': '.Bangla::digits($total).'টি পদ' : '';
        $english = $total ? ": {$total} Posts" : '';

        return "{$orgBn} নিয়োগ বিজ্ঞপ্তি ".Bangla::digits($this->year())."{$bangla} | {$this->org} Job Circular {$this->year()}{$english}";
    }

    /**
     * The heading shown in lists, on the page and in search results, Bangla first because most readers search in Bangla:
     * a circular's "<Org BN> নিয়োগ বিজ্ঞপ্তি … | <Org> Job Circular …", any other notice "<Bangla title> | <English title>".
     */
    public function heading(): ?string
    {
        if ($this->isCircular()) {
            return $this->circularHeading();
        }

        return filled($this->title_bn) ? "{$this->title_bn} | {$this->title}" : null;
    }

    /**
     * The short title for search results: the Bangla part only, since most searches are in Bangla and a long bilingual
     * title gets cut off. The full bilingual heading stays as the page's H1.
     */
    public function seoTitle(): string
    {
        if ($this->isCircular()) {
            $total = $this->totalVacancies();
            $rest = ' নিয়োগ বিজ্ঞপ্তি '.Bangla::digits($this->year()).($total ? ': '.Bangla::digits($total).'টি পদ' : '');

            return $this->shortOrgName(mb_strlen($rest)).$rest;
        }

        return $this->title_bn ?: $this->title;
    }

    /**
     * The organisation's Bangla name, shortened when the whole title would not fit in a search result: a name in
     * brackets ("… কার্যক্রম (ইসলামিক ফাউন্ডেশন)") is the one people search, an abbreviation ("(জিএসবি)") is dropped.
     */
    private function shortOrgName(int $room): string
    {
        $name = (string) ($this->org_bn ?: $this->org);
        if (mb_strlen($name) + $room <= PublicPage::TITLE_LENGTH || ! preg_match('/^(.+?)\s*\((.+)\)\s*$/u', $name, $parts)) {
            return $name;
        }

        return str_contains(trim($parts[2]), ' ') ? trim($parts[2]) : trim($parts[1]);
    }

    /** At most this many posts of one circular are described for job search. */
    private const JOB_POSTINGS = 10;

    /**
     * Structured data for job search (schema.org JobPosting), one for each post: only while applications are open, as
     * search engines ask. Nothing is guessed: pay is left out because circulars here are stored without it.
     *
     * @return list<array<string, mixed>>
     */
    public function jobPostings(): array
    {
        if (! $this->isCircular() || ! $this->apply_until || $this->currentStatus() === 'closed') {
            return [];
        }

        $posts = collect($this->posts ?? [])->filter(fn (array $post): bool => filled($post['name'] ?? null));
        $list = $posts->map(fn (array $post): string => '<li>'.e($post['name']).(filled($post['vacancies'] ?? null) ? ' – '.e($post['vacancies']).' vacancies' : '').(filled($post['grade'] ?? null) ? ' (Grade '.e($post['grade']).')' : '').'</li>')->join('');
        $description = collect([
            '<p>'.e((string) ($this->summary ?: $this->title)).'</p>',
            $list !== '' ? "<ul>{$list}</ul>" : null,
            filled($this->eligibility) ? '<p><strong>Eligibility:</strong> '.nl2br(e($this->eligibility)).'</p>' : null,
            filled($this->age_limit) ? '<p><strong>Age limit:</strong> '.e($this->age_limit).'</p>' : null,
            filled($this->fee) ? '<p><strong>Application fee:</strong> '.e($this->fee).'</p>' : null,
            filled($this->apply_url) ? '<p><strong>Apply:</strong> '.e($this->apply_url).'</p>' : null,
        ])->filter()->join('');
        $site = $this->officialSite();
        $number = fn (mixed $value): ?int => ((int) preg_replace('/\D/', '', (string) $value)) ?: null;
        $roles = $posts->isEmpty() ? collect([['name' => $this->post_name ?: $this->title, 'vacancies' => $this->totalVacancies()]]) : $posts->unique('name')->take(self::JOB_POSTINGS);

        return $roles->map(fn (array $post): array => array_filter([
            '@type' => 'JobPosting',
            'title' => Str::limit((string) $post['name'], 100, '…'),
            'identifier' => ['@type' => 'PropertyValue', 'name' => $this->org, 'value' => $this->slug.'-'.Str::slug(Str::limit((string) $post['name'], 60, ''))],
            'description' => $description,
            'datePosted' => ($this->published_on ?? $this->created_at)?->toDateString(),
            'validThrough' => $this->apply_until->copy()->setTimezone('Asia/Dhaka')->setTime(23, 59, 59)->toIso8601String(),
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $this->org, 'sameAs' => $site['url'] ?? null]),
            'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'BD']],
            // Posts with a grade are permanent jobs on the national pay scale.
            'employmentType' => filled($post['grade'] ?? null) ? 'FULL_TIME' : null,
            'totalJobOpenings' => $number($post['vacancies'] ?? null),
            'directApply' => false,
        ], fn (mixed $value): bool => $value !== null))->values()->all();
    }

    /**
     * About 150 characters in both languages: how many posts and until when.
     */
    public function metaDescription(): string
    {
        if (filled($this->meta_description)) {
            return Str::squish((string) $this->meta_description);
        }

        if (! $this->isCircular()) {
            return self::wholeSentences((string) ($this->summary_bn ?: $this->summary), $this->title_bn ? $this->title : null);
        }

        // Bangla first (most searches are in Bangla), then the English keywords, then the post names while they fit.
        $total = $this->totalVacancies();
        $year = $this->year();
        $orgBn = $this->org_bn ?: $this->org;
        $bangla = "{$orgBn} নিয়োগ ".Bangla::digits($year).($total ? ': '.Bangla::digits($total).'টি পদ' : '').($this->apply_until ? ', আবেদন শেষ '.Bangla::date($this->apply_until) : '').'।';
        $english = "{$this->org} Job Circular {$year}".($total ? ": {$total} posts" : '').($this->apply_until ? ', apply by '.$this->apply_until->format('j M') : '').'.';
        $both = "{$bangla} {$english}";
        $room = self::DESCRIPTION_LENGTH - mb_strlen($both);
        $posts = collect($this->posts ?? [])->pluck('name')->filter()->join(', ') ?: (string) $this->post_name;

        return $posts !== '' && $room > 15 ? "{$bangla} ".rtrim($english, '.').' – '.Str::limit($posts, $room - 4, '…').'.' : $both;
    }

    /** Longest search description; Google cuts off longer ones. */
    public const DESCRIPTION_LENGTH = 155;

    /**
     * As many whole sentences as fit (never one cut in the middle), then the English title when there is room for it.
     */
    private static function wholeSentences(string $text, ?string $english): string
    {
        $sentences = preg_split('/(?<=[।.!?])\s+/u', Str::squish($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $description = '';

        foreach ($sentences as $sentence) {
            $next = trim("{$description} {$sentence}");

            if (mb_strlen($next) > self::DESCRIPTION_LENGTH) {
                break;
            }

            $description = $next;
        }

        if ($description === '') {
            return Str::limit(Str::squish($text), self::DESCRIPTION_LENGTH - 1, '…');
        }

        return $english && mb_strlen("{$description} {$english}") <= self::DESCRIPTION_LENGTH ? "{$description} {$english}" : $description;
    }

    /**
     * Total vacancies: as written in the circular, otherwise the sum of the posts.
     */
    public function totalVacancies(): ?string
    {
        if (filled($this->vacancies)) {
            return (string) $this->vacancies;
        }

        $sum = collect($this->posts ?? [])->sum(fn (array $post): int => (int) preg_replace('/\D/', '', (string) ($post['vacancies'] ?? '')));

        return $sum > 0 ? (string) $sum : null;
    }

    /**
     * The circular itself, when it was uploaded.
     *
     * @return array{url: string, image: bool}|null
     */
    public function circular(): ?array
    {
        return filled($this->attachment)
            ? ['url' => Storage::disk('public')->url($this->attachment), 'image' => ! str_ends_with(Str::lower($this->attachment), '.pdf')]
            : null;
    }

    /**
     * New information about the same notice (admit card, exam date, result …): the page stays, and what changed is
     * kept for students to see.
     *
     * @param  array<string, mixed>  $data
     */
    public function applyUpdate(array $data): void
    {
        $this->fill($data);

        $labels = [
            'type' => ['Type', fn (?string $value): ?string => self::TYPES[$value] ?? $value],
            'status' => ['Status', fn (?string $value): ?string => self::STATUSES[$value][0] ?? $value],
            'apply_until' => ['Application deadline', fn (mixed $value): ?string => $value ? Carbon::parse($value)->format('j M Y') : null],
            'exam_date' => ['Exam date', fn (mixed $value): ?string => $value ? Carbon::parse($value)->format('j M Y') : null],
        ];
        // Inside the model, "$this->changes" is Eloquent's own list of changed attributes, not the column.
        $changes = $this->getAttribute('changes') ?? [];

        foreach ($labels as $field => [$label, $show]) {
            if ($this->isDirty($field)) {
                $changes[] = ['field' => $label, 'old' => $show($this->getRawOriginal($field)) ?? '—', 'new' => $show($this->getAttributes()[$field]) ?? '—', 'at' => now()->toDateString()];
            }
        }

        $this->setAttribute('changes', $changes);
        $this->verified_on = now();
        $this->save();
    }

    /**
     * A new draft that starts from this notice: same organisation and details, its own address, dates and history.
     */
    public function duplicate(): self
    {
        $copy = $this->replicate(['slug', 'changes', 'verified_on', 'attachment', 'apply_from', 'apply_until', 'exam_date', 'status']);
        $copy->forceFill([
            'title' => Str::limit($this->title.' (copy)', 255, ''),
            'is_published' => false,
            'published_on' => today(),
        ])->save();

        return $copy;
    }

    /**
     * A plain summary from the details, for a notice saved without one.
     */
    private function draftSummary(): string
    {
        $date = fn (?Carbon $date): ?string => $date?->format('j F Y');

        return collect([
            "{$this->org}: {$this->title}.",
            filled($this->post_name) ? "Post: {$this->post_name}." : null,
            filled($this->vacancies) ? "Vacancies: {$this->vacancies}." : null,
            $this->apply_from || $this->apply_until ? 'Application: '.collect([$date($this->apply_from), $date($this->apply_until)])->filter()->join(' to ').'.' : null,
            $this->exam_date ? "Exam: {$date($this->exam_date)}." : null,
            'See the official notice for full details.',
        ])->filter()->join(' ');
    }

    /**
     * The organisation's own website: known ones by name, otherwise the site the notice was published on.
     *
     * @return array{name: string, url: string}|null
     */
    public function officialSite(): ?array
    {
        $url = self::OFFICIAL_SITES[Str::lower(trim($this->org))] ?? null;

        if (! $url && preg_match('#^https?://[^/]+#', (string) $this->url, $matches)) {
            $url = $matches[0];
        }

        return $url ? ['name' => $this->org, 'url' => $url] : null;
    }

    /**
     * The shape the website expects (same fields as the original sample data).
     *
     * @return array<string, mixed>
     */
    public function toWebsite(): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'title_bn' => $this->title_bn,
            'org' => $this->org,
            'org_bn' => $this->org_bn,
            'heading' => $this->heading(),
            'exam' => $this->exam?->slug,
            'type' => $this->type,
            'published' => $this->published_on?->toDateString(),
            'applyFrom' => $this->apply_from?->toDateString(),
            'applyUntil' => $this->apply_until?->toDateString(),
            'examDate' => $this->exam_date?->toDateString(),
            'verifiedAt' => $this->verified_on?->toDateString(),
            'summary' => $this->summary,
            'summary_bn' => $this->summary_bn,
            'url' => $this->url,
            'applyUrl' => $this->apply_url,
            'official' => $this->officialSite(),
            'updated' => $this->updated_at?->toIso8601String(),
            'category' => $this->section(),
            'status' => $this->currentStatus(),
            'post' => $this->post_name ?: (collect($this->posts ?? [])->pluck('name')->filter()->join(', ') ?: null),
            'posts' => array_values(array_filter($this->posts ?? [], fn (mixed $post): bool => is_array($post) && filled($post['name'] ?? null))),
            'vacancies' => $this->totalVacancies(),
            'eligibility' => $this->eligibility,
            'ageLimit' => $this->age_limit,
            'fee' => $this->fee,
            'howToApply' => collect(preg_split('/\R/u', (string) $this->how_to_apply))->map(fn (string $step): string => trim($step))->filter()->values()->all(),
            'circular' => $this->circular(),
            'changes' => $this->getAttribute('changes') ?? [],
            'isNew' => $this->published_on !== null && $this->published_on->gte(now()->subDays(self::NEW_FOR_DAYS)->startOfDay()),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Notice $notice): void {
            // Same default as the database column, known here so the address can be made from it.
            $notice->type ??= 'circular';

            if (blank($notice->slug)) {
                $notice->slug = $notice->isCircular() && filled($notice->org)
                    ? self::circularSlug($notice->org, $notice->year())
                    : Str::limit(Str::slug((string) $notice->title), 120, '');
            }
        });

        static::saving(function (Notice $notice): void {
            if (blank($notice->summary)) {
                $notice->summary = $notice->draftSummary();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'apply_from' => 'date',
            'apply_until' => 'date',
            'exam_date' => 'date',
            'verified_on' => 'date',
            'changes' => 'array',
            'posts' => 'array',
            'is_published' => 'boolean',
        ];
    }
}
