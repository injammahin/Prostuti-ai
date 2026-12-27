<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\TopicFrequencyController;
use App\Http\Middleware\PageCache;
use App\Models\LiveExam;
use App\Models\Post;
use App\Services\AdmissionPages;
use App\Services\Bangla;
use App\Services\ExamPages;
use App\Services\NoticePages;
use App\Services\PageShell;
use App\Services\PastPapers;
use App\Services\PublicPage;
use App\Services\PublicPages;
use App\Services\QuestionPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * The website's public pages with their real content in the HTML. React then takes over with the same content.
 */
class PublicPageController extends Controller
{
    /** Pages of the app itself: served as they are, never shown in search results. */
    private const PRIVATE_PATHS = ['app', 'app/*', 'uni', 'uni/*', 'login', 'signup', 'onboarding', 'prepare', 'prepare/*', 'go/*', 'search', 'questions', 'admission/subject/*', 'bcs-papers', 'bcs-papers/*'];

    /** Never answered with a web page. */
    public const OTHER_PATHS = ['api', 'api/*', 'admin', 'admin/*', 'livewire*', 'filament/*', 'storage/*', 'build/*', 'assets/*', 'css/*', 'js/*', 'fonts/*', 'vendor/*'];

    public function home(Request $request): Response|RedirectResponse
    {
        if (PageShell::path() === null) {
            return redirect('/admin');
        }

        return $this->page($request, function (): PublicPage {
            $content = PageShell::content();

            return new PublicPage(
                path: '/',
                title: 'বিসিএস ও চাকরির ফ্রি প্রস্তুতি | bd3schools',
                description: 'বিসিএস, ব্যাংক, প্রাইমারি ও ভর্তি পরীক্ষার ফ্রি প্রস্তুতি: বিগত প্রশ্ন সমাধান, মডেল টেস্ট ও চাকরির নোটিশ।',
                view: 'seo.home',
                lang: 'bn',
                viewData: [
                    'content' => $content,
                    'notices' => $this->notices()->take(10),
                    'posts' => $this->posts()->take(3),
                    'papers' => collect(PastPapers::numbers())->take(8)->map(fn (int $number): array => ['name' => PastPapers::source($number), 'name_bn' => Bangla::ordinal($number).' বিসিএস', 'path' => ExamPages::paperPath($number)]),
                ],
                data: ['notices' => $this->notices()->take(30)->values()],
            );
        });
    }

    public function blog(Request $request): Response|RedirectResponse
    {
        return $this->page($request, fn (): PublicPage => new PublicPage(
            path: '/blog',
            title: 'BCS Preparation Blog & Guides | বিসিএস প্রস্তুতি ব্লগ | bd3schools',
            description: 'Free guides and BCS question solutions with explanations. ১০ম থেকে ৪৮তম বিসিএস প্রশ্ন সমাধান, সিলেবাস, নম্বর বণ্টন ও প্রস্তুতির কৌশল — বিনামূল্যে।',
            view: 'seo.blog',
            viewData: ['posts' => $this->posts()],
            crumbs: ['Home' => '/', 'Blog' => '/blog'],
            data: ['blog' => (new PostController)->index()->getData(true)],
        ));
    }

    public function post(Request $request, string $slug): Response|RedirectResponse
    {
        return $this->page($request, function () use ($slug): ?PublicPage {
            $post = Post::query()->published()->firstWhere('slug', $slug);

            if (! $post) {
                return null;
            }

            $article = $post->toWebsite(withBody: true);
            $related = $post->related()->map(fn (Post $other): array => $other->toWebsite())->all();
            $path = "/blog/{$slug}";
            $team = collect(PageShell::content()['legal']['about']['team'] ?? []);
            $writer = $team->firstWhere('name', $post->author);
            $reviewer = $team->firstWhere('slug', 'mahin-nur');

            return new PublicPage(
                path: $path,
                title: PublicPage::searchTitle($article['meta_title']),
                description: $article['meta_description'],
                view: 'seo.post',
                viewData: ['post' => $article, 'related' => $related, 'notices' => NoticePages::forPost($post), 'writer' => $writer, 'reviewer' => $reviewer],
                lang: $post->lang,
                type: 'article',
                image: $article['cover_image'],
                jsonLd: array_values(array_filter([
                    PublicPage::article($path, $article['title'], $article['meta_description'], $article['published_at'], $article['updated_at'], $article['cover_image'], $post->lang, author: $writer ? [
                        '@type' => 'Person',
                        'name' => $writer['name'],
                        'jobTitle' => $writer['role'][0],
                        'url' => PublicPage::absolute("/about#team-{$writer['slug']}"),
                        'worksFor' => ['@id' => PublicPage::absolute('/#organization')],
                    ] : null),
                    ($faq = $post->faq()) ? [
                        '@type' => 'FAQPage',
                        'mainEntity' => array_map(fn (array $item): array => ['@type' => 'Question', 'name' => $item['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']]], $faq),
                    ] : null,
                ])),
                crumbs: ['Home' => '/', 'Blog' => '/blog', $article['title'] => $path],
                data: ["blog-{$slug}" => ['data' => $article, 'related' => $related]],
            );
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function notices(): Collection
    {
        return NoticePages::all()->take(NoticePages::PRELOADED);
    }

    public function calendar(Request $request): Response|RedirectResponse
    {
        return $this->page($request, fn (): PublicPage => new PublicPage(
            path: '/calendar',
            title: 'Govt Exam Calendar | সরকারি চাকরির পরীক্ষার তারিখ | bd3schools',
            description: 'Upcoming BCS, bank, NTRCA and Primary exam dates and application deadlines from official notices. পরীক্ষার তারিখ ও আবেদনের শেষ সময়।',
            view: 'seo.calendar',
            viewData: ['notices' => $this->notices()->filter(fn (array $n): bool => $n['applyUntil'] || $n['examDate'])->sortBy(fn (array $n): string => $n['applyUntil'] ?: $n['examDate'])],
            crumbs: ['Home' => '/', 'Exam calendar' => '/calendar'],
            data: ['notices' => $this->notices()],
        ));
    }

    public function exams(Request $request): Response|RedirectResponse
    {
        return $this->page($request, fn (): ?PublicPage => ($exams = PageShell::content()['exams'] ?? null) ? new PublicPage(
            path: '/exams',
            title: 'Govt Job Exams & Open Circulars | সরকারি চাকরির পরীক্ষা ও বিজ্ঞপ্তি | bd3schools',
            description: 'Open govt, autonomous and bank job circulars by type, deadlines closing soon, and exam format, marks and syllabus for BCS, NTRCA, Primary and bank jobs.',
            view: 'seo.exams',
            viewData: ['exams' => $exams, 'notices' => $this->notices()],
            crumbs: ['Home' => '/', 'Exams' => '/exams'],
            data: ['notices' => $this->notices()],
        ) : null);
    }

    public function exam(Request $request, string $slug): Response|RedirectResponse
    {
        return $this->page($request, function () use ($slug): ?PublicPage {
            $exam = collect(PageShell::content()['exams'] ?? [])->firstWhere('slug', $slug);

            return $exam ? new PublicPage(
                path: "/exams/{$slug}",
                title: $exam['seo']['title'] ?? "{$exam['name']} Syllabus & Marks | সিলেবাস ও নম্বর | bd3schools",
                description: $exam['seo']['description'] ?? "{$exam['nameBn']} সিলেবাস ও নম্বর বণ্টন। {$exam['name']}: {$exam['summary']}",
                view: 'seo.exam',
                viewData: ['exam' => $exam, 'questionsPath' => ExamPages::examPath($slug), 'notices' => $this->notices()->where('exam', $slug)->take(5)],
                crumbs: ['Home' => '/', 'Exams' => '/exams', $exam['name'] => "/exams/{$slug}"],
                data: ['notices' => $this->notices()],
            ) : null;
        });
    }

    public function daily(Request $request): Response|RedirectResponse
    {
        return $this->page($request, fn (): PublicPage => new PublicPage(
            path: '/daily',
            title: "Today's BCS Quiz: 10 Free MCQ Questions | আজকের কুইজ | bd3schools",
            description: 'Take a free 10-question BCS, bank, NTRCA and Primary quiz with explanations. No sign-up. আজকের ফ্রি বিসিএস কুইজ, ব্যাখ্যাসহ।',
            view: 'seo.daily',
            viewData: ['daily' => PageShell::content()['daily'] ?? []],
            crumbs: ['Home' => '/', 'Daily quiz' => '/daily'],
        ));
    }

    public function ageCalculator(Request $request): Response|RedirectResponse
    {
        return $this->page($request, fn (): PublicPage => new PublicPage(
            path: '/age-calculator',
            title: 'সরকারি চাকরির বয়স ক্যালকুলেটর ২০২৬ | Govt Job Age Calculator BD — bd3schools',
            description: 'সরকারি চাকরির বয়স ক্যালকুলেটর (Govt Job Age Calculator Bangladesh): জন্ম তারিখ, ডিগ্রি ও জেলা দিয়ে সঠিক বয়স (বছর, মাস, দিন) হিসাব করুন এবং চলমান কোন কোন সরকারি নিয়োগ বিজ্ঞপ্তিতে আবেদন করতে পারবেন তা দেখুন।',
            view: 'seo.age-calculator',
            viewData: ['notices' => $this->notices()->take(12)],
            crumbs: ['Home' => '/', 'Age calculator' => '/age-calculator'],
            jsonLd: [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => 'সরকারি চাকরির বয়স ক্যালকুলেটর | Govt Job Age Calculator BD',
                'url' => PublicPage::absolute('/age-calculator'),
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'Any',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
            ],
        ));
    }

    public function photoResizer(Request $request): Response|RedirectResponse
    {
        return $this->page($request, function (): ?PublicPage {
            $tool = PageShell::content()['tools']['photoResizer'] ?? null;

            if (! $tool) {
                return null;
            }

            return new PublicPage(
                path: $tool['path'],
                title: $tool['title'],
                description: $tool['description'],
                view: 'seo.tool',
                viewData: ['tool' => $tool],
                lang: 'bn',
                crumbs: ['Home' => '/', 'Photo & signature resizer' => $tool['path']],
                jsonLd: [
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'WebApplication',
                        'name' => $tool['h1En'],
                        'url' => PublicPage::absolute($tool['path']),
                        'applicationCategory' => 'MultimediaApplication',
                        'operatingSystem' => 'Any',
                        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
                    ],
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'FAQPage',
                        'mainEntity' => array_map(fn (array $item): array => ['@type' => 'Question', 'name' => $item[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]]], $tool['faq']),
                    ],
                ],
            );
        });
    }

    public function liveExams(Request $request): Response|RedirectResponse
    {
        return $this->page($request, function (): PublicPage {
            $exams = LiveExam::query()->published()->orderByDesc('starts_at')->limit(12)->get();

            return new PublicPage(
                path: '/live-exams',
                title: 'Weekly Free Live Exams & National Rank | সাপ্তাহিক লাইভ পরীক্ষা — bd3schools',
                description: 'Register free for bd3schools weekly BCS, Bank, NSI, Petrobangla & Primary live exams. Get 1-hour reminder emails, national rank, and a shareable rank card.',
                view: 'seo.live-exams',
                viewData: ['liveExams' => $exams],
                crumbs: ['Home' => '/', 'Live exams' => '/live-exams'],
            );
        });
    }

    public function liveExam(Request $request, string $slug): Response|RedirectResponse
    {
        return $this->page($request, function () use ($slug): ?PublicPage {
            $exam = LiveExam::query()->published()->with('modelTest')->where('slug', $slug)->first();
            if (! $exam) {
                return null;
            }
            $starts = $exam->starts_at?->copy()->timezone('Asia/Dhaka')->format('D, d M Y · g:i A').' (BD Time)';

            return new PublicPage(
                path: "/live-exam/{$slug}",
                title: "{$exam->title} | Weekly Live Exam — bd3schools",
                description: $exam->description ?: "Register free for {$exam->title} on {$starts}. Compete nationwide and get your national rank card on bd3schools.",
                view: 'seo.live-exam',
                viewData: ['exam' => $exam],
                crumbs: ['Home' => '/', 'Live exams' => '/live-exams', $exam->title => "/live-exam/{$slug}"],
                jsonLd: [
                    '@context' => 'https://schema.org',
                    '@type' => 'EducationEvent',
                    'name' => $exam->title,
                    'startDate' => $exam->starts_at?->toIso8601String(),
                    'endDate' => $exam->ends_at?->toIso8601String(),
                    'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
                    'location' => ['@type' => 'VirtualLocation', 'url' => PublicPage::absolute("/live-exam/{$slug}")],
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
                ],
            );
        });
    }

    public function topicMap(Request $request): Response|RedirectResponse
    {
        return $this->page($request, function () use ($request): PublicPage {
            $data = (new TopicFrequencyController)->index($request)->getData(true);
            $summary = $data['summary'] ?? [];

            return new PublicPage(
                path: '/bcs-topic-map',
                title: 'BCS Topic Frequency Map (10th – 50th BCS Analysis) — bd3schools',
                description: 'Data analysis & heatmap of 5,300+ real BCS preliminary questions (10th to 50th BCS) by subject, year, and most frequent topics.',
                view: 'seo.topic-map',
                viewData: ['summary' => $summary],
                crumbs: ['Home' => '/', 'BCS Topic Map' => '/bcs-topic-map'],
                jsonLd: [
                    '@context' => 'https://schema.org',
                    '@type' => 'Dataset',
                    'name' => 'BCS Preliminary Topic Frequency Map (10th to 50th BCS)',
                    'description' => 'Subject and topic frequency analysis across 41 BCS preliminary examinations in Bangladesh.',
                    'url' => PublicPage::absolute('/bcs-topic-map'),
                    'creator' => ['@type' => 'Organization', 'name' => 'bd3schools'],
                ],
            );
        });
    }

    /**
     * Pages written entirely by Laravel (see PublicPages).
     */
    public function serverPage(Request $request): Response|RedirectResponse
    {
        $address = PublicPages::address($request->getPathInfo(), $request->query());

        // One address per page: "?category=bank" becomes /notices/category/bank, and "?page=1" and the like lead to it.
        $path = $request->getPathInfo();
        $isList = $path === '/notices' || str_starts_with($path, '/notices/category/');
        if ($isList && $request->hasAny(['page', 'category'])) {
            $asked = $path.($request->has('page') ? '?page='.$request->query('page') : '');

            if ($request->has('category') || $asked !== $address) {
                return redirect($address, 301);
            }
        }

        return $this->page($request, fn (): ?PublicPage => PublicPages::resolve($address), $address);
    }

    public function legal(Request $request): Response|RedirectResponse
    {
        $key = trim($request->path(), '/');

        return $this->page($request, function () use ($key): ?PublicPage {
            $content = PageShell::content();
            $legal = $content['legal'] ?? null;
            $section = $legal['pages'][$key] ?? null;

            if ($section && $key === 'about' && isset($legal['about'])) {
                return $this->aboutPage($section, $legal, $content['contact'] ?? []);
            }

            return $section ? new PublicPage(
                path: "/{$key}",
                title: $section['seo'],
                description: $section['description'],
                view: 'seo.legal',
                viewData: ['section' => $section, 'updated' => $legal['updated']],
                crumbs: ['Home' => '/', $section['title'][0] => "/{$key}"],
            ) : null;
        });
    }

    /**
     * "Advertise with us": audience numbers, ad formats and how to reach us, for brands looking at the site.
     */
    public function advertise(Request $request): Response|RedirectResponse
    {
        return $this->page($request, function (): ?PublicPage {
            $content = PageShell::content();
            $advertise = $content['advertise'] ?? null;
            $contact = $content['contact'] ?? [];

            return $advertise ? new PublicPage(
                path: '/advertise',
                title: $advertise['seo'],
                description: $advertise['description'],
                view: 'seo.advertise',
                viewData: ['advertise' => $advertise, 'email' => $contact['email'] ?? null, 'phone' => $contact['phone'] ?? null],
                jsonLd: [
                    array_filter([
                        '@type' => 'Organization',
                        '@id' => PublicPage::absolute('/#organization'),
                        'name' => 'bd3schools',
                        'url' => PublicPage::absolute('/'),
                        'contactPoint' => array_filter([
                            '@type' => 'ContactPoint',
                            'contactType' => 'advertising',
                            'telephone' => isset($contact['phone']) ? str_replace([' ', '-'], '', $contact['phone']) : null,
                            'email' => $contact['email'] ?? null,
                            'availableLanguage' => ['Bengali', 'English'],
                        ]),
                    ]),
                    ['@type' => 'WebPage', 'url' => PublicPage::absolute('/advertise'), 'name' => $advertise['title'][0], 'about' => ['@id' => PublicPage::absolute('/#organization')]],
                ],
                crumbs: ['Home' => '/', $advertise['title'][0] => '/advertise'],
            ) : null;
        });
    }

    /**
     * The About page, with who we are for search engines: the organization (its email and Facebook page), and the
     * common questions such as "is bd3schools free / safe?".
     *
     * @param  array<string, mixed>  $section
     * @param  array<string, mixed>  $legal
     * @param  array{email?: string|null, facebook?: string|null}  $contact
     */
    private function aboutPage(array $section, array $legal, array $contact): PublicPage
    {
        $about = $legal['about'];
        $email = $contact['email'] ?? null;
        $facebook = $contact['facebook'] ?? null;
        $founder = isset($about['founder']) ? [
            '@type' => 'Person',
            '@id' => PublicPage::absolute('/about#founder'),
            'name' => $about['founder']['name'],
            'jobTitle' => $about['founder']['role'][0],
            'image' => PublicPage::absolute($about['founder']['photo']),
            'description' => $about['founder']['bio'][0],
            'sameAs' => [$about['founder']['linkedin']],
            'worksFor' => ['@id' => PublicPage::absolute('/#organization')],
        ] : null;

        return new PublicPage(
            path: '/about',
            title: $section['seo'],
            description: $section['description'],
            view: 'seo.about',
            viewData: ['section' => $section, 'about' => $about, 'updated' => $legal['updated'], 'email' => $email, 'facebook' => $facebook],
            jsonLd: [
                array_filter([
                    '@type' => 'Organization',
                    '@id' => PublicPage::absolute('/#organization'),
                    'name' => 'bd3schools',
                    'url' => PublicPage::absolute('/'),
                    'logo' => PublicPage::absolute('/logo-mark.png'),
                    'description' => $about['intro'][0],
                    'email' => $email,
                    'sameAs' => array_values(array_filter([$facebook])),
                    'areaServed' => 'BD',
                    'contactPoint' => $email ? ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => $email, 'availableLanguage' => ['Bengali', 'English']] : null,
                    'founder' => $founder ? ['@id' => $founder['@id']] : null,
                ]),
                ...($founder ? [$founder] : []),
                ['@type' => 'AboutPage', 'url' => PublicPage::absolute('/about'), 'name' => $section['title'][0], 'about' => ['@id' => PublicPage::absolute('/#organization')]],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item[0][0],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1][0]],
                    ], $about['faq']),
                ],
            ],
            crumbs: ['Home' => '/', $section['title'][0] => '/about'],
        );
    }

    /**
     * Anything else: the app's own pages as they are (not for search engines), or a real "not found".
     */
    public function fallback(Request $request): Response|RedirectResponse
    {
        abort_if($request->is(...self::OTHER_PATHS) || PageShell::path() === null, 404);

        if ($request->is(...self::PRIVATE_PATHS)) {
            return $this->privateShell($request);
        }

        if ($moved = ExamPages::moved($request->getPathInfo())) {
            return redirect($moved, 301);
        }

        if ($request->is('index.html')) {
            return redirect('/', 301);
        }

        return $this->notFound();
    }

    /**
     * @param  callable(): ?PublicPage  $build
     */
    private function page(Request $request, callable $build, ?string $address = null): Response|RedirectResponse
    {
        $path = $request->getPathInfo();

        if ($path !== '/' && str_ends_with($path, '/')) {
            return redirect(rtrim($path, '/'), 301);
        }

        // Reports used to have one address per question; the number is now after the "#", which is not an address of its own.
        if ($path === '/contact' && ctype_digit((string) $request->query('question'))) {
            return redirect('/contact#question='.$request->query('question'), 301);
        }

        if ($moved = ExamPages::moved($path) ?? QuestionPages::moved($path) ?? NoticePages::moved($path)) {
            return redirect($moved, 301);
        }

        abort_if(PageShell::path() === null, 404);

        $html = PageShell::html($address ?? $path, $build);

        if ($html === null && $request->is(...self::PRIVATE_PATHS)) {
            return $this->privateShell($request);
        }

        if ($html === null && $replacement = self::replacement($path)) {
            return redirect($replacement, 301);
        }

        return $html === null ? $this->notFound() : $this->respond($html);
    }

    /** Removed pages that search engines still ask for => the page about the same thing. */
    private const REPLACED = [
        '/blog/petrobangla-job-circular-2026' => '/exams/petrobangla',
        '/blog/52nd-bcs-circular' => '/notices/52nd-bcs-circular-status',
        '/blog/primary-assistant-teacher-recruitment' => '/blog/primary-teacher-recruitment-preparation',
        '/blog/important-events-2026-top-questions' => '/current-affairs',
        '/admission/du/AGRI' => '/admission/agri',
    ];

    /**
     * Only asked when nothing is at the address, so a real page is never hidden by it.
     */
    private static function replacement(string $path): ?string
    {
        return self::REPLACED[$path] ?? AdmissionPages::moved($path);
    }

    /** Titles of the pages that are not for search engines; any other one is simply "bd3schools". */
    private const PRIVATE_TITLES = [
        'login' => ['লগ ইন | Sign in | bd3schools', 'bd3schools অ্যাকাউন্টে লগ ইন করুন। Sign in to your bd3schools account.'],
        'signup' => ['ফ্রি অ্যাকাউন্ট খুলুন | Sign up | bd3schools', 'bd3schools-এ ফ্রি অ্যাকাউন্ট খুলুন। Create a free bd3schools account.'],
        'search' => ['প্রশ্ন খুঁজুন | Search questions | bd3schools', 'bd3schools-এর প্রশ্ন ব্যাংকে খুঁজুন। Search the question bank.'],
    ];

    /**
     * The app's own pages: React's empty page, marked "noindex" in the HTML as well as in the header, with a title
     * that does not copy the home page's.
     */
    private function privateShell(Request $request): Response
    {
        [$title, $description] = self::PRIVATE_TITLES[trim($request->getPathInfo(), '/')] ?? ['bd3schools', 'bd3schools'];

        return $this->respond(PageShell::privateShell($title, $description))->header('X-Robots-Tag', 'noindex');
    }

    private function notFound(): Response
    {
        return self::notFoundPage();
    }

    /** The website's own "page not found" page, also used for every other missing address (see bootstrap/app.php). */
    public static function notFoundPage(): Response
    {
        return response(PageShell::render(new PublicPage(
            path: '/404',
            title: 'পাতাটি খুঁজে পাওয়া যায়নি | Page not found | bd3schools',
            description: 'এই পাতাটি নেই। This page does not exist.',
            view: 'seo.not-found',
            index: false,
        )), 404)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-cache');
    }

    /**
     * A public page, the same for every visitor: LiteSpeed may serve it for 10 minutes without running PHP (cleared
     * at once when content changes, see PageCache), and a browser that already has it gets a short "not modified".
     */
    private function respond(string $html, int $status = 200): Response
    {
        $response = response($html, $status)
            ->header('Content-Type', 'text/html; charset=utf-8')
            // Browsers always ask again; "public" lets the servers in between (LiteSpeed, Cloudflare) keep a copy.
            ->header('Cache-Control', 'public, max-age=0, must-revalidate')
            ->header('CDN-Cache-Control', 'public, max-age='.self::CDN_CACHE_SECONDS)
            ->header('X-LiteSpeed-Cache-Control', 'public,max-age='.self::SERVER_CACHE_SECONDS)
            ->header('X-LiteSpeed-Tag', PageCache::TAG);
        $response->setEtag(md5($html));
        $response->isNotModified(request());

        return $response;
    }

    private const SERVER_CACHE_SECONDS = 600;

    /** Short, because Cloudflare is not told when content changes. */
    private const CDN_CACHE_SECONDS = 300;

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function posts(): Collection
    {
        return Post::query()->published()->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id')->get()
            ->map(fn (Post $post): array => $post->toWebsite());
    }
}
