<?php

namespace App\Services;

use App\Models\Notice;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The notice board (/notices and /notices/category/{key}) and the page of each notice.
 */
class NoticePages
{
    public const PER_PAGE = 20;

    /** Dates in structured data are given in Bangladesh time. */
    private const TIMEZONE = 'Asia/Dhaka';

    /** How many of the newest notices React keeps for search, the calendar and the app. */
    public const PRELOADED = 150;

    /** Removed copies of a circular => the one page kept for it, so their old links and search results still work. */
    private const MOVED = [
        'nsi-job-circular-2026-2' => 'nsi-job-circular-2026',
        'nsi-job-circular-2026-3' => 'nsi-job-circular-2026',
    ];

    /**
     * The page that took over a removed notice's address, if any.
     */
    public static function moved(string $path): ?string
    {
        $slug = str_starts_with($path, '/notices/') ? substr($path, strlen('/notices/')) : null;

        return isset(self::MOVED[$slug]) ? '/notices/'.self::MOVED[$slug] : null;
    }

    /** Notices about the same exam or job: each is the first related notice of the other. */
    private const PAIRS = [
        ['46th-bcs-final-gazette-2026', '46th-bcs-assistant-commissioner-posting-joining-2026'],
        ['51st-special-bcs-exam-instructions', '51st-bcs-special-exam-held-result-2026'],
        ['51st-special-bcs-exam-date', '51st-bcs-special-exam-held-result-2026'],
        ['bari-preparer-written-exam-2026', 'bari-preparer-written-result-2026'],
        ['lged-job-circular-2026', 'ministry-of-land-surveyor-job-circular-2026'],
    ];

    /** Exams prepared for in the app: slug => [English, Bangla]. */
    private const PREP_EXAMS = [
        'bcs-general' => ['BCS', 'বিসিএস'],
        'ntrca' => ['NTRCA', 'এনটিআরসিএ'],
        'primary-teacher' => ['Primary Teacher', 'প্রাথমিক শিক্ষক'],
        'combined-bank' => ['Bank Job', 'ব্যাংক জব'],
        'bangladesh-bank' => ['Bangladesh Bank', 'বাংলাদেশ ব্যাংক'],
        'nsi' => ['NSI', 'এনএসআই'],
        'petrobangla' => ['Petrobangla', 'পেট্রোবাংলা'],
    ];

    /**
     * The free preparation offered on a notice: its own exam, else the organisation's, else its section's; any other
     * government job gets the general (BCS preliminary) preparation, which covers the same subjects.
     *
     * Admission notices are for students, not job seekers, so they get none.
     *
     * @param  array<string, mixed>  $details
     * @return array{slug: string, title: string, title_bn: string, post: ?string}|null
     */
    public static function preparation(array $details): ?array
    {
        if ($details['category'] === 'admission') {
            return null;
        }

        $org = (string) $details['org'];
        $slug = match (true) {
            isset(self::PREP_EXAMS[$details['exam'] ?? '']) => $details['exam'],
            (bool) preg_match('/petrobangla|bogmc|পেট্রোবাংলা/iu', $org) => 'petrobangla',
            (bool) preg_match('/^nsi$|national security intelligence|নিরাপত্তা গোয়েন্দা/iu', $org) => 'nsi',
            (bool) preg_match('/^bangladesh bank$/i', trim($org)) => 'bangladesh-bank',
            default => self::SECTION_EXAMS[$details['category']] ?? null,
        };

        // The first post, without its discipline list: "Assistant Manager (Administration)" → "Assistant Manager".
        $post = collect($details['posts'] ?? [])->pluck('name')->first();
        $post = $post ? trim((string) preg_split('/\s*[(:]/', $post)[0]) : null;

        if ($slug === null) {
            return ['slug' => 'bcs-general', 'title' => 'Free govt job exam preparation', 'title_bn' => 'ফ্রি সরকারি চাকরির প্রস্তুতি', 'post' => $post];
        }

        [$name, $nameBn] = self::PREP_EXAMS[$slug];

        return [
            'slug' => $slug,
            'title' => 'Free '.$name.($post && in_array($slug, ['nsi', 'petrobangla', 'bangladesh-bank'], true) ? " {$post}" : '').' preparation',
            'title_bn' => "ফ্রি {$nameBn} প্রস্তুতি",
            'post' => $post,
        ];
    }

    /** The exam whose guide, past questions and model tests suit a notice of each section. */
    private const SECTION_EXAMS = [
        'bcs' => 'bcs-general',
        'bank' => 'combined-bank',
        'primary' => 'primary-teacher',
        'ntrca' => 'ntrca',
    ];

    /**
     * Published notices for the lists (board, sections, home page, calendar, app), newest first.
     *
     * A circular whose application deadline has passed leaves the lists by itself the next day. Its own page stays
     * (marked "Application closed") so links and search results keep working, and it comes back to the lists when an
     * admit card, exam date or result is added to it.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function all(): Collection
    {
        return Notice::query()->published()->with('exam:id,slug')->orderByDesc('published_on')->orderByDesc('id')->get()
            ->toBase()
            ->map(fn (Notice $notice): array => $notice->toWebsite())
            ->reject(fn (array $notice): bool => $notice['status'] === 'closed')
            ->values();
    }

    /** What each section of the board holds and where to check it: section => [Bangla, English, guides]. */
    private const INTROS = [
        'bcs' => [
            'বাংলাদেশ সরকারি কর্ম কমিশনের (বিপিএসসি) বিসিএস বিজ্ঞপ্তি, প্রিলিমিনারি ও লিখিত পরীক্ষার তারিখ, প্রবেশপত্র, ফলাফল ও গেজেট এখানে এক জায়গায় পাবেন। প্রতিটি নোটিশে অফিসিয়াল উৎসের লিংক দেওয়া আছে। আবেদনের আগে তারিখ ও যোগ্যতা বিপিএসসির ওয়েবসাইটে মিলিয়ে নিন।',
            'BCS circulars, exam dates, admit cards, results and gazettes from the Bangladesh Public Service Commission, each with its official source.',
            ['/bcs' => 'বিসিএস প্রশ্ন ব্যাংক', '/exams/bcs-general' => 'বিসিএস সিলেবাস ও নম্বর বণ্টন', '/age-calculator' => 'বয়স ক্যালকুলেটর'],
        ],
        'bank' => [
            'বাংলাদেশ ব্যাংক, সমন্বিত ব্যাংক ও অন্যান্য ব্যাংকের নিয়োগ বিজ্ঞপ্তি, পরীক্ষার তারিখ, প্রবেশপত্র ও ফলাফল এই পাতায় থাকে। আবেদনের শেষ তারিখ পার হলে বিজ্ঞপ্তিটি তালিকা থেকে সরে যায়, তাই এখানে চলমান ও আসন্ন নোটিশই আগে দেখবেন।',
            'Bank job circulars, exam dates, admit cards and results in Bangladesh. Circulars leave this list when their application deadline passes.',
            ['/bank-jobs' => 'ব্যাংক নিয়োগের প্রশ্ন ও সিলেবাস', '/exams/bangladesh-bank' => 'বাংলাদেশ ব্যাংক পরীক্ষার কাঠামো', '/model-tests' => 'মডেল টেস্ট'],
        ],
        'primary' => [
            'প্রাথমিক শিক্ষা অধিদপ্তরের (ডিপিই) সহকারী শিক্ষক ও অন্যান্য পদের নিয়োগ বিজ্ঞপ্তি, জেলাভিত্তিক পরীক্ষার তারিখ, প্রবেশপত্র, লিখিত ফল ও ভাইভার নোটিশ এখানে পাবেন। প্রতিটি নোটিশে অফিসিয়াল উৎসের লিংক আছে।',
            'Primary teacher circulars, exam dates, admit cards, written results and viva notices from the Directorate of Primary Education.',
            ['/primary-teacher' => 'প্রাথমিক শিক্ষক নিয়োগের প্রশ্ন ও সিলেবাস', '/model-tests' => 'মডেল টেস্ট', '/current-affairs' => 'সাপ্তাহিক সাম্প্রতিক বিষয়াবলি'],
        ],
        'ntrca' => [
            'বেসরকারি শিক্ষক নিবন্ধন ও প্রত্যয়ন কর্তৃপক্ষের (এনটিআরসিএ) নিবন্ধন পরীক্ষা, গণবিজ্ঞপ্তি, শূন্য পদ, পরীক্ষার তারিখ, ফলাফল ও সুপারিশের নোটিশ এখানে এক জায়গায় পাবেন। আবেদনের আগে নিয়মগুলো এনটিআরসিএর ওয়েবসাইটে মিলিয়ে নিন।',
            'NTRCA teacher registration exams, public circulars, vacancies, results and recommendations, each with its official source.',
            ['/ntrca' => 'শিক্ষক নিবন্ধনের প্রশ্ন ও সিলেবাস', '/model-tests' => 'মডেল টেস্ট', '/age-calculator' => 'বয়স ক্যালকুলেটর'],
        ],
        'govt' => [
            'মন্ত্রণালয়, অধিদপ্তর ও দপ্তরের নিয়োগ বিজ্ঞপ্তি, পরীক্ষার তারিখ, প্রবেশপত্র ও ফলাফল এখানে পাবেন। প্রতিটি বিজ্ঞপ্তিতে পদ, গ্রেড, আবেদনের শেষ সময় ও অফিসিয়াল লিংক আলাদা করে দেওয়া আছে। বেশির ভাগ আবেদন টেলিটকের মাধ্যমে অনলাইনে হয়।',
            'Circulars of ministries, departments and directorates with posts, grades, deadlines and the official link. Most applications are made online through Teletalk.',
            ['/bcs' => 'চাকরির পরীক্ষার প্রশ্ন ব্যাংক', '/age-calculator' => 'আবেদনের বয়স হিসাব', '/photo-signature-resizer' => 'ছবি ও স্বাক্ষর রিসাইজ'],
        ],
        'autonomous' => [
            'স্বায়ত্তশাসিত ও রাষ্ট্রায়ত্ত প্রতিষ্ঠান, কর্তৃপক্ষ, বোর্ড ও কর্পোরেশনের নিয়োগ বিজ্ঞপ্তি, পরীক্ষার তারিখ ও ফলাফল এখানে পাবেন। এসব প্রতিষ্ঠানের বেতন কাঠামো, বয়সসীমা ও আবেদনের নিয়ম আলাদা হতে পারে, তাই আবেদনের আগে মূল বিজ্ঞপ্তিটি পড়ে নিন।',
            'Circulars of autonomous bodies, state-owned companies, boards and corporations. Pay, age limits and application rules can differ, so read the original circular first.',
            ['/exams/petrobangla' => 'পেট্রোবাংলা পরীক্ষার কাঠামো', '/exams/nsi' => 'এনএসআই পরীক্ষার কাঠামো', '/photo-signature-resizer' => 'ছবি ও স্বাক্ষর রিসাইজ'],
        ],
        'admission' => [
            'পাবলিক বিশ্ববিদ্যালয়, গুচ্ছ ও মেডিকেল ভর্তি পরীক্ষার বিজ্ঞপ্তি, আবেদনের সময়, পরীক্ষার তারিখ, প্রবেশপত্র ও ফলাফল এখানে পাবেন। আসন ও যোগ্যতার শর্ত বিশ্ববিদ্যালয়ভেদে আলাদা, তাই প্রতিটি নোটিশের অফিসিয়াল লিংক দেখে নিন।',
            'University, cluster and medical admission circulars, application dates, admit cards and results, each with its official source.',
            ['/admission' => 'বিশ্ববিদ্যালয় ভর্তি প্রশ্নব্যাংক', '/current-affairs' => 'সাপ্তাহিক সাম্প্রতিক বিষয়াবলি'],
        ],
        'others' => [
            'অন্য বিভাগে পড়ে না এমন সরকারি নোটিশ, যেমন ছুটির তালিকা, নীতিমালা, প্রশিক্ষণ ও বিভিন্ন পরীক্ষার ঘোষণা এখানে পাবেন। প্রতিটি নোটিশে প্রকাশের তারিখ ও অফিসিয়াল উৎস দেওয়া আছে।',
            'Official notices that do not belong to another section, such as holiday lists, rules, training and other announcements.',
            ['/holidays-2027' => 'সরকারি ছুটির তালিকা ২০২৭', '/calendar' => 'পরীক্ষার ক্যালেন্ডার'],
        ],
    ];

    public static function list(?string $category = null, int $page = 1): ?PublicPage
    {
        $all = self::all();
        $notices = $category ? $all->where('category', $category)->values() : $all;
        $pages = max(1, (int) ceil($notices->count() / self::PER_PAGE));

        if (($category !== null && ! isset(Notice::CATEGORIES[$category])) || $page < 1 || $page > $pages) {
            return null;
        }

        [$name, $nameBn] = $category ? Notice::CATEGORIES[$category] : ['Govt', 'সরকারি চাকরির'];
        $part = $page > 1 ? " – Page {$page}" : '';
        $address = fn (int $number): string => PublicPages::address('/notices', ['category' => $category, 'page' => $number]);

        return new PublicPage(
            path: $address($page),
            title: "{$name} Job Circular 2026 | {$nameBn} নিয়োগ বিজ্ঞপ্তি{$part} | bd3schools",
            description: $category
                ? "{$name} job circulars, exam dates, admit cards and results with official links. {$nameBn} নিয়োগ বিজ্ঞপ্তি ও ফলাফল{$part}।"
                : "BCS, NTRCA, Primary and bank job circulars, exam dates and results with official links. সরকারি চাকরির বিজ্ঞপ্তি{$part}।",
            view: 'seo.notices',
            viewData: [
                'notices' => $notices->forPage($page, self::PER_PAGE)->values(),
                'category' => $category,
                'heading' => "{$name} job circulars",
                'headingBn' => "{$nameBn} নিয়োগ বিজ্ঞপ্তি",
                'intro' => self::INTROS[$category] ?? null,
                'counts' => $all->countBy('category'),
                'total' => $all->count(),
                'page' => $page,
                'pages' => $pages,
                'address' => $address,
            ],
            crumbs: ['Home' => '/', 'Notices' => '/notices', ...($category ? [$name => $address(1)] : [])],
            links: array_filter(['prev' => $page > 1 ? $address($page - 1) : null, 'next' => $page < $pages ? $address($page + 1) : null]),
            index: $category === null || $notices->isNotEmpty(),
        );
    }

    public static function show(string $slug): ?PublicPage
    {
        $notice = Notice::query()->published()->with('exam:id,slug')->firstWhere('slug', $slug);

        return $notice ? self::page($notice) : null;
    }

    /**
     * A notice's page. A preview (of a draft, from the admin panel) is never indexed.
     */
    public static function page(Notice $notice, bool $preview = false): PublicPage
    {
        $notice->loadMissing('exam:id,slug');
        $path = "/notices/{$notice->slug}";
        $details = $notice->toWebsite();
        $others = self::all()->where('slug', '!=', $notice->slug);
        $paired = collect(self::PAIRS)->filter(fn (array $pair): bool => in_array($notice->slug, $pair, true))->flatten();
        $related = $others->whereIn('slug', $paired)
            ->concat($others->where('org', $notice->org))
            ->concat($others->where('category', $details['category']))
            ->unique('slug')->take(5)->values();
        [$section] = Notice::CATEGORIES[$details['category']] ?? ['Others'];

        return new PublicPage(
            path: $path,
            title: self::title($notice),
            description: $notice->metaDescription(),
            view: 'seo.notice',
            viewData: [
                'notice' => $details,
                'related' => $related,
                'typeLabel' => Notice::TYPES[$notice->type] ?? 'Notice',
                'study' => self::studyLinks($details['exam'] ?? null, $details['category']),
                'guides' => self::guides($notice),
                'prep' => self::preparation($details),
                'preview' => $preview,
            ],
            type: 'article',
            image: ShareImage::forNotice($notice),
            jsonLd: array_values(array_filter([
                PublicPage::article(
                    $path,
                    $notice->seoTitle(),
                    $notice->metaDescription(),
                    $notice->published_on ? Carbon::parse($notice->published_on->toDateString(), self::TIMEZONE)->toIso8601String() : null,
                    $notice->updated_at?->copy()->setTimezone(self::TIMEZONE)->toIso8601String(),
                    ShareImage::forNotice($notice),
                    'bn-BD',
                    'NewsArticle',
                    $notice->url,
                ),
                ...$notice->jobPostings(),
            ])),
            index: ! $preview,
            crumbs: ['Home' => '/', 'Notices' => '/notices', $section => PublicPages::address('/notices', ['category' => $details['category']]), $notice->title => $path],
            data: ['notices' => [$details]],
        );
    }

    /** Blog guides written for one notice: notice slug => post slugs, best first. */
    private const NOTICE_GUIDES = [
        '46th-bcs-final-gazette-2026' => ['46th-bcs-joining-documents-checklist', 'bcs-cadre-salary-2026', 'bcs-cadre-choice-guide'],
        '50th-bcs-final-result-status' => ['52nd-bcs-circular-preparation-plan', 'bcs-cadre-choice-guide'],
        '52nd-bcs-circular-status' => ['52nd-bcs-circular-preparation-plan', 'bcs-cadre-choice-guide', 'how-to-start-bcs-preparation'],
        'government-holiday-list-2027' => ['government-holiday-list-2027-calendar'],
        'bank-holiday-list-2027' => ['government-holiday-list-2027-calendar'],
        'police-trc-2026-updates' => ['police-constable-trc-written-exam-preparation-2026', '3rd-4th-class-job-viva-questions'],
    ];

    /** Blog guides for a section of the board, after the ones above. */
    private const SECTION_GUIDES = [
        'bcs' => ['52nd-bcs-circular-preparation-plan', 'bcs-cadre-choice-guide', 'how-to-start-bcs-preparation'],
        'bank' => ['govt-bank-previous-question-solution', 'bank-job-preparation-guide', 'bank-job-salary-govt-vs-private-2026', 'bank-written-focus-writing'],
        'ntrca' => ['ntrca-question-solution-all', 'ntrca-preparation-guide'],
        'primary' => ['primary-assistant-teacher-question-solution-2026', 'primary-teacher-recruitment-preparation'],
    ];

    /**
     * Up to three published blog guides for a notice: its own, then by organisation (DC offices, tax offices), then by
     * the kind of posts, then by section. Drafts are skipped, so a guide shows up here the moment it is published.
     *
     * @return list<array{title: string, url: string}>
     */
    public static function guides(Notice $notice): array
    {
        $org = (string) $notice->org;
        $postNames = collect($notice->posts ?? [])->pluck('name')->join(' ').' '.$notice->post_name;
        $isCircular = $notice->isCircular();

        $slugs = array_merge(
            self::NOTICE_GUIDES[$notice->slug] ?? [],
            preg_match('/^dc office|deputy commissioner|জেলা প্রশাসক/iu', $org) ? ['dc-office-job-question-solution'] : [],
            preg_match('/tax(es)? (zone|appeal|inspection)|কর অঞ্চল|কর পরিদর্শন/iu', $org) ? ['taxes-zone-job-exam-question-syllabus'] : [],
            $isCircular && preg_match('/computer|typist|operator|data entry|stenograph|কম্পিউটার|মুদ্রাক্ষরিক/iu', $postNames) ? ['computer-typing-test-speed-preparation'] : [],
            self::SECTION_GUIDES[$notice->section()] ?? [],
            $isCircular && $notice->section() !== 'admission' ? ['3rd-4th-class-job-viva-questions', 'how-to-apply-govt-jobs-teletalk'] : [],
        );

        if ($slugs === []) {
            return [];
        }

        $published = Post::query()->published()->whereIn('slug', array_unique($slugs))->get(['slug', 'title'])->keyBy('slug');

        return collect(array_unique($slugs))
            ->filter(fn (string $slug): bool => $published->has($slug))
            ->take(3)
            ->map(fn (string $slug): array => ['title' => $published[$slug]->title, 'url' => $published[$slug]->path()])
            ->values()
            ->all();
    }

    /**
     * Up to three current notices for a blog post: from the matching section of the board, otherwise the newest.
     *
     * @return list<array<string, mixed>>
     */
    public static function forPost(Post $post): array
    {
        $section = ['bcs' => 'bcs', 'bank' => 'bank', 'ntrca' => 'ntrca', 'primary' => 'primary'][$post->category] ?? null;
        $notices = self::all();
        $matching = $section ? $notices->where('category', $section) : collect();

        return ($matching->isNotEmpty() ? $matching : $notices)->take(3)->values()->all();
    }

    /**
     * The exam guide, past questions and model tests that go with a notice.
     *
     * @return list<array{label: string, label_bn: string, path: string}>
     */
    public static function studyLinks(?string $exam, string $category): array
    {
        $exam ??= self::SECTION_EXAMS[$category] ?? null;
        $name = $exam ? collect(PageShell::content()['exams'] ?? [])->firstWhere('slug', $exam)['name'] ?? null : null;

        return array_values(array_filter([
            $exam ? ['label' => ($name ?: 'Exam').' syllabus & marks', 'label_bn' => 'সিলেবাস ও নম্বর বণ্টন', 'path' => ExamPages::syllabusPath($exam)] : ['label' => 'Govt job exam guides', 'label_bn' => 'সরকারি চাকরির পরীক্ষা', 'path' => '/exams'],
            ['label' => 'Previous questions with answers', 'label_bn' => 'বিগত প্রশ্ন ও সমাধান', 'path' => ($exam ? ExamPages::examPath($exam) : null) ?? '/bcs'],
            ['label' => 'Free model tests', 'label_bn' => 'ফ্রি মডেল টেস্ট', 'path' => '/model-tests'],
        ]));
    }

    /**
     * The short Bangla title (see Notice::seoTitle()), with the brand when it still fits.
     */
    private static function title(Notice $notice): string
    {
        return PublicPage::searchTitle($notice->seoTitle());
    }
}
