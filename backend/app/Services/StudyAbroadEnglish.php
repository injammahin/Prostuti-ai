<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * bd3schools Abroad in English (/study-abroad/en): country guides, comparison, scholarships, tests, tools and official links
 * for students from any country. The texts are in study-abroad-en.json; every figure keeps the official source that
 * study-abroad.json has at the same position.
 */
class StudyAbroadEnglish
{
    public const HOME = '/study-abroad/en';

    /** @var array<string, array{string, string, string}> tool slug => [name, what it does, icon] */
    public const TOOLS = [
        'cost-calculator' => ['Study Abroad Cost Calculator', 'Add tuition, living costs, visa fees and flights, and see your first-year total in your own currency.', 'calculator'],
        'ielts-band-calculator' => ['IELTS Band Score Calculator', 'Enter your four scores and get your overall band with the official rounding rule.', 'award'],
        'timeline-planner' => ['Study Abroad Timeline Planner', 'Pick your intake and get a month-by-month plan with dates you can tick off.', 'calendar'],
    ];

    /** @var list<array{int, string, string}> months before the course starts => [title, what to do] */
    public const ROADMAP = [
        [12, 'Choose a country and course', 'Compare costs and work rights, then list 6 to 8 programmes.'],
        [10, 'Take your English test', 'Book IELTS, PTE or the test your universities accept. Leave time for one retake.'],
        [9, 'Prepare your documents', 'Transcripts, passport, CV, statement of purpose and reference letters.'],
        [8, 'Apply to universities', 'Apply early. Many scholarships close at the same time as admission.'],
        [6, 'Compare your offers', 'Look at total cost, scholarships and whether the course leads to a work visa.'],
        [5, 'Arrange your funds', 'Some countries want the money in your account for a set period.'],
        [4, 'Apply for your visa', 'Only after the official form arrives: CAS, I-20, CoE or letter of acceptance.'],
        [2, 'Book housing and health cover', 'Use university housing or verified sites. Never pay a deposit to a stranger.'],
        [1, 'Book your flight', 'Once the visa is in your passport. Carry originals of every document by hand.'],
    ];

    /** The English page at this address, below /study-abroad/en. */
    public static function resolve(string $path): ?PublicPage
    {
        $parts = explode('/', trim(substr($path, strlen(self::HOME)), '/'));

        return match (true) {
            $parts === [''] => self::home(),
            $parts === ['compare'] => self::compare(),
            $parts === ['scholarships'] => self::scholarshipPage(),
            $parts === ['tests'] => self::testPage(),
            $parts === ['tools'] => self::toolList(),
            $parts === ['resources'] => self::resources(),
            $parts === ['guides'] => self::guides(),
            count($parts) === 2 && $parts[0] === 'guides' => self::guide($parts[1]),
            count($parts) === 2 && $parts[0] === 'tools' => self::tool($parts[1]),
            count($parts) === 1 => self::country($parts[0]),
            default => null,
        };
    }

    /**
     * @return Collection<string, Carbon> path => last check
     */
    public static function paths(): Collection
    {
        $checked = Carbon::parse(StudyAbroadPages::data()['checked']);

        return collect(['', '/compare', '/scholarships', '/tests', '/tools', '/resources', '/guides'])
            ->concat(self::countries()->map(fn (array $country): string => "/{$country['slug']}"))
            ->concat(array_map(fn (string $tool): string => "/tools/{$tool}", array_keys(self::TOOLS)))
            ->mapWithKeys(fn (string $path): array => [self::HOME.$path => $checked])
            ->merge(StudyAbroadGuides::all()->mapWithKeys(fn (array $guide): array => [$guide['url'] => Carbon::parse($guide['updated'])]));
    }

    /**
     * Countries with their texts and, beside each fact, its official source.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function countries(): Collection
    {
        static $countries;

        return $countries ??= collect(StudyAbroadPages::data()['countries'])->map(function (array $base): array {
            $text = self::data()['countries'][$base['slug']];

            return [
                ...$text,
                'slug' => $base['slug'],
                'name' => $base['name_en'],
                'url' => self::HOME."/{$base['slug']}",
                'universities' => $base['universities'],
                'facts' => collect($text['facts'])->map(fn (?array $fact, int $index): ?array => $fact ? [...$fact, $base['facts'][$index]['source']] : null)->filter()->values()->all(),
                'links' => collect($text['links'])->map(fn (string $label, int $index): array => [$label, $base['links'][$index][1]])->all(),
                'pr' => collect($text['pr'])->map(fn (array $route, int $index): array => [...$route, $base['pr'][$index][2]])->all(),
                'search' => [$text['search'], $base['uni_search'][1]],
                'after_source' => $base['work_after_source'],
                'calc' => $base['calc'],
                'bars' => self::bars($base['calc']),
            ];
        });
    }

    private static function home(): PublicPage
    {
        $faq = [
            ['Which country is best for international students?', 'It depends on your budget and your plan after graduation. Canada, Australia and the UK offer a graduate work visa. The USA gives extra time to STEM graduates. Germany and Malaysia publish low visa and processing fees. Compare them side by side before you decide.'],
            ['Can I apply without an agent?', 'Yes. You can apply to universities and for your visa yourself on the official websites. If you do use an agent, check their registration and never give them false documents to submit.'],
            ['How early should I start?', 'Start 10 to 12 months before your course begins. English tests, applications, scholarships and visa appointments all take longer than most students expect.'],
            ['Is this website free?', 'Yes. Every guide and tool is free, and we do not sell admission or visa services.'],
        ];

        return self::page('', 'Study Abroad Guide 2027: Costs, Visas, Scholarships', 'Free study abroad guides for international students: visa costs, proof of funds, work rights and scholarships in 8 countries, each with its official source.', 'home', [
            'faq' => $faq,
            'stats' => self::stats(count(self::TOOLS)),
            'search' => self::searchIndex(),
            'guides' => StudyAbroadGuides::all()->take(6),
        ], [ReferencePages::faqLd($faq)], [], 'website', StudyAbroadPages::HOME, '/images/abroad/hero.webp');
    }

    private static function country(string $slug): ?PublicPage
    {
        $country = self::countries()->firstWhere('slug', $slug);

        if (! $country) {
            return null;
        }

        $year = self::year();
        $faq = [
            ["How much money do I need to study in {$country['in']}?", collect($country['facts'])->first(fn (array $fact): bool => (bool) preg_match('/funds|costs/i', $fact[0]), ['', "{$country['quick']['funds']}. Visa or processing fee: {$country['quick']['fee']}"])[1].'.'],
            ["Can I work while studying in {$country['in']}?", $country['work']],
            ["Can I stay in {$country['in']} after graduation?", $country['after']],
            ["When are the intakes in {$country['in']}?", implode('; ', $country['intakes']).'.'],
        ];

        return self::page("/{$slug}", "Study in {$country['name']} {$year}: Cost, Visa and Work Rights", PublicPage::fit("Study in {$country['in']}: visa fee, proof of funds, documents, steps, work hours and options after graduation. Every figure links to the official source.", 160), 'country', [
            'country' => $country,
            'faq' => $faq,
            'scholarships' => self::scholarships()->where('country', $slug)->values(),
            'others' => self::countries()->where('slug', '!=', $slug)->take(4)->values(),
        ], [
            self::article("/{$slug}", "Study in {$country['name']}: cost, visa and work rights", $country['intro']),
            ReferencePages::faqLd($faq),
        ], [$country['name'] => "/{$slug}"], 'article', "/study-abroad/{$slug}", "/images/abroad/{$slug}.webp");
    }

    private static function compare(): PublicPage
    {
        return self::page('/compare', 'Compare Study Abroad Countries: Cost, Visa, Work', 'Compare Canada, Australia, the USA, the UK, Germany, Malaysia, Japan and South Korea side by side: visa fee, funds, work hours and stay after graduation.', 'compare', [
            'rows' => ['Money to show' => 'funds', 'Visa or processing fee' => 'fee', 'Work during term' => 'work', 'After graduation' => 'after'],
        ], [], ['Compare countries' => '/compare'], 'website', '/study-abroad/compare');
    }

    private static function scholarshipPage(): PublicPage
    {
        return self::page('/scholarships', 'Scholarships for International Students '.self::year(), 'Government scholarships for international students: Chevening, Commonwealth, MEXT, DAAD, GKS, Fulbright and MIS. Who can apply, what they cover and their status.', 'scholarships', [
            'scholarships' => self::scholarships(),
        ], [self::article('/scholarships', 'Scholarships for international students', 'Government scholarships with their status and official links.')], ['Scholarships' => '/scholarships'], 'article', '/study-abroad/scholarships');
    }

    private static function testPage(): PublicPage
    {
        $tests = collect(StudyAbroadPages::data()['tests'])->map(function (array $base, string $slug): array {
            $text = self::data()['tests'][$slug];

            return [...$text, 'name' => $base['name'], 'full' => $base['full'], 'official' => $base['links'][0][1],
                'facts' => collect($text['facts'])->map(fn (array $fact, int $index): array => [...$fact, $base['facts'][$index][2]])->all()];
        });

        return self::page('/tests', 'IELTS vs PTE vs Duolingo vs GRE: Which Test to Take', 'IELTS, PTE Academic, Duolingo English Test and GRE compared: score scale, length, validity and fee, with links to each official test page.', 'tests', [
            'tests' => $tests,
        ], [self::article('/tests', 'IELTS, PTE, Duolingo and GRE compared', 'Score, length, validity and fee of each test.')], ['English tests' => '/tests'], 'article', '/study-abroad/tests');
    }

    private static function toolList(): PublicPage
    {
        return self::page('/tools', 'Free Study Abroad Tools and Calculators', 'Free study abroad tools: a cost calculator in your own currency, an IELTS band calculator and a timeline planner for your intake.', 'tools', [], [], ['Tools' => '/tools'], 'website', '/study-abroad/tools');
    }

    private static function tool(string $slug): ?PublicPage
    {
        if (! isset(self::TOOLS[$slug])) {
            return null;
        }

        [$name, $about] = self::TOOLS[$slug];
        $props = match ($slug) {
            'cost-calculator' => ['countries' => self::countries()->map(fn (array $c): array => ['slug' => $c['slug'], 'name' => $c['name'], 'currency' => $c['calc']['currency'], 'source' => $c['facts'][0][2],
                'living' => $c['calc']['living_year'] ?? (isset($c['calc']['monthly']) ? $c['calc']['monthly']['outside'] * $c['calc']['months'] : null),
                'fees' => collect([...$c['calc']['fees'] ?? [], ...$c['calc']['yearly'] ?? []])->sum(1)])->values()],
            'timeline-planner' => ['steps' => self::ROADMAP],
            default => [],
        };

        return self::page("/tools/{$slug}", $name, $about, 'tool', ['slug' => $slug, 'name' => $name, 'about' => $about, 'props' => $props], [[
            '@type' => 'WebApplication', 'name' => $name, 'url' => PublicPage::absolute(self::HOME."/tools/{$slug}"), 'description' => $about,
            'applicationCategory' => 'EducationalApplication', 'operatingSystem' => 'Any', 'inLanguage' => 'en', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
        ]], ['Tools' => '/tools', $name => "/tools/{$slug}"], 'website', isset(StudyAbroadPages::TOOLS[$slug]) ? "/study-abroad/tools/{$slug}" : null);
    }

    private static function resources(): PublicPage
    {
        return self::page('/resources', 'Official Study Abroad Websites by Country', 'A directory of official study abroad websites: student visa pages, recognised university lists, scholarship portals and English test sites for 8 countries.', 'resources', [
            'groups' => self::officialLinks(),
        ], [], ['Official links' => '/resources'], 'website', '/study-abroad/resources');
    }

    /**
     * @return list<array{int, string}> the figures under the home page's picture
     */
    public static function stats(int $tools): array
    {
        return [[self::countries()->count(), 'country guides'], [count(StudyAbroadPages::data()['scholarships']), 'scholarships'], [self::officialLinks()->flatten(1)->unique(1)->count(), 'official links'], [$tools, 'free tools']];
    }

    private static function guides(): PublicPage
    {
        $guides = StudyAbroadGuides::all();

        return self::page('/guides', 'Study Abroad Guides for International Students', 'Step-by-step study abroad guides: choosing a country, statement of purpose, proof of funds, IELTS plans, visa interviews and avoiding scams.', 'guides', [
            'guides' => $guides,
            'topics' => $guides->groupBy('topic'),
        ], [['@type' => 'ItemList', 'name' => 'Study abroad guides', 'itemListElement' => $guides->values()->map(fn (array $guide, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $guide['title'], 'url' => PublicPage::absolute($guide['url'])])->all()]], ['Guides' => '/guides']);
    }

    private static function guide(string $slug): ?PublicPage
    {
        $guide = StudyAbroadGuides::find($slug);

        if (! $guide) {
            return null;
        }

        $article = PublicPage::article($guide['url'], $guide['title'], $guide['description'], "{$guide['date']}T09:00:00+06:00", "{$guide['updated']}T09:00:00+06:00", $guide['image'], 'en');

        return self::page("/guides/{$slug}", $guide['meta_title'], $guide['description'], 'guide', [
            'guide' => $guide,
            'faq' => $guide['faq'],
            'related' => StudyAbroadGuides::related($guide),
        ], array_values(array_filter([
            [...$article, 'keywords' => $guide['keywords'], 'wordCount' => $guide['words']],
            $guide['faq'] ? ReferencePages::faqLd($guide['faq']) : null,
        ])), ['Guides' => '/guides', $guide['title'] => "/guides/{$slug}"], 'article', null, $guide['image']);
    }

    /**
     * @return Collection<string, list<array{string, string}>> group => [label, address]
     */
    public static function officialLinks(): Collection
    {
        return self::countries()->mapWithKeys(fn (array $country): array => [$country['name'] => collect([...$country['links'], $country['search']])->unique(1)->values()->all()])
            ->put('Scholarships', self::scholarships()->map(fn (array $s): array => [$s['name'], $s['url']])->all())
            ->put('English and admission tests', collect(StudyAbroadPages::data()['tests'])->map(fn (array $test): array => [$test['name'], $test['links'][0][1]])->values()->all());
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function scholarships(): Collection
    {
        return collect(StudyAbroadPages::data()['scholarships'])->map(fn (array $base): array => [
            ...self::data()['scholarships'][$base['slug']],
            'name' => $base['name'],
            'country' => $base['country'],
            'country_name' => self::countries()->firstWhere('slug', $base['country'])['name'],
            'url' => $base['url'],
        ]);
    }

    /**
     * What the search box on the home page finds.
     *
     * @return list<array{string, string, string}> [name, kind, address]
     */
    private static function searchIndex(): array
    {
        return [
            ...self::countries()->map(fn (array $c): array => ["Study in {$c['name']}", 'Country guide', $c['url']]),
            ...self::countries()->flatMap(fn (array $c): array => array_map(fn (string $university): array => [$university, $c['name'], "{$c['url']}#universities"], $c['universities'])),
            ...self::scholarships()->map(fn (array $s): array => [$s['name'], "Scholarship, {$s['country_name']}", self::HOME.'/scholarships']),
            ...collect(StudyAbroadPages::data()['tests'])->map(fn (array $test): array => [$test['name'], 'Test', self::HOME.'/tests'])->values(),
            ...StudyAbroadGuides::all()->map(fn (array $guide): array => [$guide['title'], 'Guide', $guide['url']])->values(),
            ...collect(self::TOOLS)->map(fn (array $tool, string $slug): array => [$tool[0], 'Tool', self::HOME."/tools/{$slug}"])->values(),
        ];
    }

    /**
     * Official amounts for the cost chart, where the government publishes them.
     *
     * @param  array<string, mixed>  $calc
     * @return list<array{string, float}>
     */
    public static function bars(array $calc): array
    {
        return match ($calc['currency']) {
            'CAD' => [['Living costs, 1 year', $calc['living_year']], ['Study permit fee', $calc['fees'][0][1]]],
            'GBP' => [['Living costs in London, 9 months', $calc['monthly']['london'] * 9], ['Living costs outside London, 9 months', $calc['monthly']['outside'] * 9], ['Health surcharge, 1 year', $calc['yearly'][0][1]], ['Visa fee', $calc['fees'][0][1]]],
            'MYR' => [['EMGS application', $calc['fees'][0][1]], ['Medical screening', $calc['fees'][1][1]], ['eVAL', $calc['fees'][3][1]], ['Student pass', $calc['fees'][2][1]]],
            default => [],
        };
    }

    private static function year(): int
    {
        return Carbon::parse(StudyAbroadPages::data()['checked'])->year + 1;
    }

    /**
     * @return array<string, mixed>
     */
    private static function article(string $path, string $title, string $description): array
    {
        return PublicPage::article(self::HOME.$path, $title, $description, '2026-12-15', StudyAbroadPages::data()['checked'], null, 'en');
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @param  list<array<string, mixed>>  $jsonLd
     * @param  array<string, string>  $crumbs  name => path below /study-abroad/en
     */
    private static function page(string $path, string $title, string $description, string $view, array $viewData, array $jsonLd, array $crumbs, string $type = 'website', ?string $bangla = null, ?string $image = null): PublicPage
    {
        $address = self::HOME.$path;

        return new PublicPage(
            path: $address,
            title: PublicPage::searchTitle($title),
            description: $description,
            view: "seo.abroad.{$view}",
            viewData: [
                'countries' => self::countries(), 'tools' => self::TOOLS, 'roadmap' => self::ROADMAP, ...$viewData,
                't' => fn (string $text, array $values = []): string => strtr($text, $values),
                'n' => fn (int|string $number): string => (string) $number,
                'link' => fn (string $page): string => self::HOME.($page === '' ? '' : "/{$page}"),
                'english' => true, 'nav' => self::countries(), 'here' => $address, 'switchTo' => $bangla ?? StudyAbroadPages::HOME,
                'checked' => Carbon::parse(StudyAbroadPages::data()['checked'])->format('j F Y'),
            ],
            lang: 'en',
            type: $type,
            image: $image,
            jsonLd: $jsonLd,
            crumbs: ['Study abroad' => self::HOME, ...array_map(fn (string $crumb): string => self::HOME.$crumb, $crumbs)],
            alternates: $bangla ? ['en' => $address, 'bn' => $bangla, 'x-default' => $address] : [],
        );
    }

    /**
     * @return array{countries: array<string, array<string, mixed>>, scholarships: array<string, array<string, mixed>>, tests: array<string, array<string, mixed>>}
     */
    public static function data(): array
    {
        static $data;

        return $data ??= json_decode((string) file_get_contents(resource_path('data/study-abroad-en.json')), true);
    }
}
