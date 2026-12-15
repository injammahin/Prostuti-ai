<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Study-abroad guides for Bangladeshi students: a hub, a guide and six topic pages per country, scholarships,
 * English-test guides and calculators. Every figure comes from resources/data/study-abroad.json with its
 * official source and is re-checked every three months.
 */
class StudyAbroadPages
{
    /** @var array<string, array{string, string}> topic slug => [Bangla, English] */
    public const TOPICS = [
        'cost' => ['খরচ', 'Cost'],
        'visa-checklist' => ['ভিসা চেকলিস্ট', 'Visa Checklist'],
        'universities' => ['বিশ্ববিদ্যালয়', 'Universities'],
        'scholarships' => ['স্কলারশিপ', 'Scholarships'],
        'part-time-jobs' => ['পার্ট-টাইম কাজ', 'Part-time Jobs'],
        'pr-pathway' => ['পড়া শেষে কাজ ও PR', 'PR Pathway'],
    ];

    /** @var array<string, array{string, string, string}> tool slug => [Bangla, English, what it does] */
    public const TOOLS = [
        'cost-calculator' => ['বিদেশে পড়ার খরচ ক্যালকুলেটর', 'Study Abroad Cost Calculator', 'টিউশন, থাকা-খাওয়া, ভিসা ফি ও বিমানভাড়া মিলিয়ে মোট খরচ টাকায় হিসাব করুন।'],
        'bank-statement-calculator' => ['ব্যাংক স্টেটমেন্ট ক্যালকুলেটর', 'Bank Statement Calculator', 'কানাডা, যুক্তরাজ্য ও যুক্তরাষ্ট্রের ভিসায় ব্যাংকে কত টাকা দেখাতে হবে তা অফিসিয়াল অঙ্ক দিয়ে হিসাব করুন।'],
        'eligibility-checker' => ['স্টুডেন্ট ভিসা প্রস্তুতি যাচাই', 'Eligibility Checker', 'ভিসা আবেদনের আগে আপনার কাগজ ও প্রস্তুতি কতটা সম্পূর্ণ তা যাচাই করুন।'],
        'scholarship-finder' => ['স্কলারশিপ ফাইন্ডার', 'Scholarship Finder', 'দেশ ও পড়ার স্তর অনুযায়ী বাংলাদেশিদের জন্য সরকারি স্কলারশিপ খুঁজুন।'],
        'deadline-tracker' => ['আবেদনের ডেডলাইন ট্র্যাকার', 'Deadline Tracker', 'ইনটেক বেছে নিন — কোন মাসে কী করতে হবে তার টাইমলাইন ও চেকলিস্ট পান।'],
        'cgpa-converter' => ['CGPA কনভার্টার', 'CGPA Converter', 'UGC-র অভিন্ন গ্রেডিং অনুযায়ী CGPA থেকে লেটার গ্রেড ও নম্বরের সীমা, আর নম্বর থেকে গ্রেড পয়েন্ট বের করুন।'],
        'ielts-band-calculator' => ['IELTS ব্যান্ড ক্যালকুলেটর', 'IELTS Band Calculator', 'চার অংশের ব্যান্ড দিয়ে অফিসিয়াল রাউন্ডিং নিয়মে ওভারঅল ব্যান্ড বের করুন।'],
    ];

    /** The Bangla home page: /study-abroad itself opens the English one. */
    public const HOME = '/study-abroad/bn';

    private const HUB = ['Home' => '/', 'বিদেশে উচ্চশিক্ষা' => self::HOME];

    public static function resolve(string $path): ?PublicPage
    {
        $parts = explode('/', trim(substr($path, strlen('/study-abroad')), '/'));
        $tests = self::data()['tests'];

        return match (true) {
            $parts[0] === 'en' => StudyAbroadEnglish::resolve($path),
            $parts === ['bn'] => self::hub(),
            $parts === ['scholarships'] => self::scholarships(null),
            $parts === ['scholarships', '2027'] => self::scholarships(2027),
            $parts === ['tools'] => self::tools(),
            $parts === ['tests'] => self::tests(),
            $parts === ['compare'] => self::compare(),
            $parts === ['resources'] => self::resources(),
            count($parts) === 2 && $parts[0] === 'tools' => self::tool($parts[1]),
            count($parts) === 1 && isset($tests[$parts[0]]) => self::test($parts[0]),
            count($parts) === 1 => self::country($parts[0]),
            count($parts) === 2 && isset(self::TOPICS[$parts[1]]) => self::topic($parts[0], $parts[1]),
            default => null,
        };
    }

    /**
     * @return Collection<string, Carbon> path => last check
     */
    public static function paths(): Collection
    {
        $checked = Carbon::parse(self::data()['checked']);
        $paths = [self::HOME, '/study-abroad/scholarships', '/study-abroad/scholarships/2027', '/study-abroad/tools', '/study-abroad/tests', '/study-abroad/compare', '/study-abroad/resources'];

        foreach (self::countries() as $country) {
            $paths[] = "/study-abroad/{$country['slug']}";
            foreach (array_keys(self::TOPICS) as $topic) {
                $paths[] = "/study-abroad/{$country['slug']}/{$topic}";
            }
        }
        foreach (array_keys(self::data()['tests']) as $test) {
            $paths[] = "/study-abroad/{$test}";
        }
        foreach (array_keys(self::TOOLS) as $tool) {
            $paths[] = "/study-abroad/tools/{$tool}";
        }

        return collect($paths)->mapWithKeys(fn (string $path): array => [$path => $checked]);
    }

    private static function hub(): PublicPage
    {
        $faq = [
            ['বাংলাদেশ থেকে বিদেশে পড়তে প্রথমে কী করতে হয়?', 'দেশ ও কোর্স বাছাই, ইংরেজি দক্ষতার পরীক্ষা (IELTS/PTE ইত্যাদি), বিশ্ববিদ্যালয়ে আবেদন করে অফার লেটার, তারপর আর্থিক কাগজ প্রস্তুত করে সেই দেশের অফিসিয়াল ওয়েবসাইটে ভিসার আবেদন।'],
            ['কোন দেশে পড়ার সময় কাজ করা যায়?', 'কানাডায় টার্মে সপ্তাহে ২৪ ঘণ্টা, অস্ট্রেলিয়ায় প্রতি দুই সপ্তাহে ৪৮ ঘণ্টা, যুক্তরাষ্ট্রে ক্যাম্পাসে সপ্তাহে ২০ ঘণ্টা, জাপানে অনুমতি নিয়ে সপ্তাহে ২৮ ঘণ্টা; মালয়েশিয়ায় শুধু ছুটিতে সপ্তাহে ২০ ঘণ্টা। প্রতিটি দেশের পাতায় অফিসিয়াল সূত্র দেওয়া আছে।'],
            ['এজেন্ট ছাড়া কি নিজে আবেদন করা যায়?', 'হ্যাঁ। বিশ্ববিদ্যালয় ও ভিসা — দুটোর আবেদনই অফিসিয়াল ওয়েবসাইটে নিজে করা যায়। এজেন্ট নিলে তাদের রেকর্ড যাচাই করুন, কখনো ভুয়া কাগজ দেবেন না।'],
        ];

        return self::page(self::HOME, 'বিদেশে উচ্চশিক্ষা গাইড: খরচ, ভিসা, স্কলারশিপ | Study Abroad', 'বাংলাদেশ থেকে বিদেশে উচ্চশিক্ষার সম্পূর্ণ গাইড: কানাডা, অস্ট্রেলিয়া, যুক্তরাষ্ট্র, যুক্তরাজ্য, জার্মানি, মালয়েশিয়া, জাপান ও কোরিয়ার ভিসা খরচ, ব্যাংক ব্যালান্স, স্কলারশিপ ও ক্যালকুলেটর — অফিসিয়াল সূত্রসহ।', 'seo.abroad.home', [
            'faq' => $faq, 'stats' => StudyAbroadEnglish::stats(count(self::TOOLS)), 'search' => self::searchIndex(),
        ], [self::itemList('Study abroad guides for Bangladeshi students', self::countries()->mapWithKeys(fn (array $c): array => ["{$c['name_bn']} ({$c['name_en']})" => "/study-abroad/{$c['slug']}"])->all()), ReferencePages::faqLd($faq)], self::HUB);
    }

    private static function country(string $slug): ?PublicPage
    {
        $country = self::countries()->firstWhere('slug', $slug);
        if (! $country) {
            return null;
        }

        $path = "/study-abroad/{$slug}";
        $title = "{$country['in_bn']} উচ্চশিক্ষা ".self::year().": খরচ, ভিসা ও কাজ | Study in {$country['name_en']}";
        $description = PublicPage::fit("বাংলাদেশ থেকে {$country['in_bn']} পড়তে যাওয়ার সম্পূর্ণ গাইড: ভিসা ফি, ব্যাংক ব্যালান্স, প্রয়োজনীয় কাগজ, আবেদনের ধাপ, ইনটেক, পড়ার সময় কাজ ও পড়া শেষে ভিসা — অফিসিয়াল সূত্রসহ।", 160);

        return self::page($path, $title, $description, 'seo.abroad.country', [
            'country' => self::guideCountries()->firstWhere('slug', $slug), 'faq' => $country['faq'], 'scholarships' => collect(self::data()['scholarships'])->where('country', $slug),
            'others' => self::guideCountries()->where('slug', '!=', $slug)->take(4)->values(), 'topics' => self::TOPICS,
        ], [
            self::article($path, $title, $description),
            ReferencePages::faqLd($country['faq']),
            self::howTo("বাংলাদেশ থেকে {$country['of_bn']} স্টুডেন্ট ভিসার আবেদন", $country['steps']),
        ], [...self::HUB, $country['name_bn'] => $path], 'article');
    }

    private static function topic(string $slug, string $topic): ?PublicPage
    {
        $country = self::countries()->firstWhere('slug', $slug);
        if (! $country) {
            return null;
        }

        [$topicBn, $topicEn] = self::TOPICS[$topic];
        $path = "/study-abroad/{$slug}/{$topic}";
        $name = $country['name_bn'];
        $scholarships = collect(self::data()['scholarships'])->where('country', $slug)->values();
        [$title, $description, $faq] = match ($topic) {
            'cost' => [
                "{$country['in_bn']} পড়ার খরচ ".self::year().": ভিসা ফি ও ব্যাংক ব্যালান্স | {$country['name_en']} Cost",
                "বাংলাদেশ থেকে {$country['in_bn']} পড়তে কত খরচ: ভিসা ফি, আর্থিক প্রমাণের অঙ্ক ও অন্যান্য খরচ, অফিসিয়াল সূত্রসহ। খরচ ক্যালকুলেটরে টাকায় হিসাব করুন।",
                [["{$country['in_bn']} পড়তে কী কী খরচ হয়?", 'টিউশন ফি, থাকা-খাওয়া, ভিসা ও সংশ্লিষ্ট ফি, স্বাস্থ্যবিমা ও বিমানভাড়া। সরকার নির্ধারিত অঙ্কগুলো এই পাতায় অফিসিয়াল সূত্রসহ দেওয়া আছে।']],
            ],
            'visa-checklist' => [
                "{$country['of_bn']} স্টুডেন্ট ভিসা চেকলিস্ট: প্রয়োজনীয় কাগজ ও ধাপ | {$country['name_en']} Visa",
                "{$country['of_bn']} স্টুডেন্ট ভিসার জন্য প্রয়োজনীয় কাগজের চেকলিস্ট, আবেদনের ধাপ ও যে ভুলে ভিসা প্রত্যাখ্যান হয় — বাংলাদেশি শিক্ষার্থীদের জন্য।",
                [["{$country['of_bn']} স্টুডেন্ট ভিসায় কী কী কাগজ লাগে?", implode('; ', $country['requirements']).'।']],
            ],
            'universities' => [
                "{$country['of_bn']} বিশ্ববিদ্যালয়: বাংলাদেশিদের পছন্দের তালিকা | Universities in {$country['name_en']}",
                "{$country['of_bn']} জনপ্রিয় বিশ্ববিদ্যালয়, স্বীকৃত প্রতিষ্ঠান খোঁজার অফিসিয়াল ডেটাবেস ও ইনটেকের সময় — বাংলাদেশি শিক্ষার্থীদের জন্য।",
                [["{$country['of_bn']} স্বীকৃত বিশ্ববিদ্যালয় কীভাবে যাচাই করব?", "অফিসিয়াল ডেটাবেসে খুঁজুন: {$country['uni_search'][0]}।"]],
            ],
            'scholarships' => [
                "{$country['in_bn']} স্কলারশিপ: বাংলাদেশিদের জন্য সরকারি বৃত্তি | {$country['name_en']} Scholarships",
                "বাংলাদেশি শিক্ষার্থীদের জন্য {$country['in_bn']} পড়ার স্কলারশিপ: যোগ্যতা, কী কী দেয় ও আবেদনের সময় — অফিসিয়াল লিংকসহ।",
                [["{$country['in_bn']} পড়তে কি স্কলারশিপ পাওয়া যায়?", $scholarships->isNotEmpty() ? 'হ্যাঁ, যেমন '.$scholarships->pluck('name')->implode(', ').'। বিশ্ববিদ্যালয়ের নিজস্ব স্কলারশিপ ও অ্যাসিস্ট্যান্টশিপও আছে।' : 'বিশ্ববিদ্যালয়ের নিজস্ব স্কলারশিপ ও অ্যাসিস্ট্যান্টশিপই প্রধান উৎস; প্রতিটি বিশ্ববিদ্যালয়ের ওয়েবসাইট দেখুন।']],
            ],
            'part-time-jobs' => [
                "{$country['in_bn']} পার্ট-টাইম কাজ: সপ্তাহে কত ঘণ্টা কাজ করা যায় | Work in {$country['name_en']}",
                "{$country['in_bn']} পড়ার সময় পার্ট-টাইম কাজের নিয়ম: সপ্তাহে কত ঘণ্টা, ছুটিতে কী নিয়ম ও কোন ভুলে ভিসা ঝুঁকিতে পড়ে — অফিসিয়াল সূত্রসহ।",
                [["{$country['in_bn']} পড়ার সময় কত ঘণ্টা কাজ করা যায়?", $country['work']['text']]],
            ],
            'pr-pathway' => [
                "{$country['in_bn']} পড়া শেষে কাজ ও PR: কোন ভিসা, কত দিন | {$country['name_en']} PR",
                "{$country['in_bn']} পড়া শেষে কাজের ভিসা ও স্থায়ী বসবাসের পথ: মেয়াদ, শর্ত ও অফিসিয়াল লিংক — বাংলাদেশি শিক্ষার্থীদের জন্য।",
                [["{$country['in_bn']} পড়া শেষে থাকা যায়?", $country['work_after']]],
            ],
        };

        return self::page($path, $title, PublicPage::fit($description, 160), 'seo.study-abroad-topic', [
            'country' => $country, 'topic' => $topic, 'topicBn' => $topicBn, 'topics' => self::TOPICS, 'scholarships' => $scholarships, 'faq' => $faq,
        ], array_values(array_filter([
            self::article($path, $title, $description),
            ReferencePages::faqLd($faq),
            $topic === 'visa-checklist' ? self::howTo("{$country['of_bn']} স্টুডেন্ট ভিসার আবেদন", $country['steps']) : null,
        ])), [...self::HUB, $name => "/study-abroad/{$slug}", $topicBn => $path], 'article');
    }

    private static function scholarships(?int $year): PublicPage
    {
        $path = $year ? "/study-abroad/scholarships/{$year}" : '/study-abroad/scholarships';
        $yearBn = $year ? Bangla::digits((string) $year) : null;
        $title = $year ? "স্কলারশিপ {$yearBn}: বাংলাদেশিদের জন্য বিদেশে পড়ার বৃত্তি ও ডেডলাইন" : 'বিদেশে পড়ার স্কলারশিপ: বাংলাদেশিদের জন্য সরকারি বৃত্তি | Scholarships';
        $description = $year
            ? "{$yearBn} সালে ভর্তির জন্য Chevening, Commonwealth, MEXT, DAAD, GKS, Fulbright ও MIS স্কলারশিপের অবস্থা — কোনটি বন্ধ, কোনটির জন্য প্রস্তুতি নেবেন, অফিসিয়াল লিংকসহ।"
            : 'বাংলাদেশি শিক্ষার্থীদের জন্য Chevening, Commonwealth, MEXT, DAAD, GKS, Fulbright ও মালয়েশিয়া স্কলারশিপ: যোগ্যতা, সুবিধা ও আবেদনের সময় — অফিসিয়াল সূত্রসহ।';
        $faq = [
            ['বাংলাদেশিরা কি Chevening স্কলারশিপ পায়?', 'হ্যাঁ, বাংলাদেশ Chevening-এর যোগ্য দেশের তালিকায় আছে। এটি যুক্তরাজ্যে এক বছরের মাস্টার্সের সম্পূর্ণ অর্থায়িত স্কলারশিপ।'],
            ['Commonwealth Master\'s Scholarship কী দেয়?', 'পূর্ণ টিউশন, বিমানভাড়া ও মাসিক £1,712 (লন্ডনে £2,000) ভাতা; বাংলাদেশ যোগ্য দেশ, আবেদন নমিনেটরের মাধ্যমে।'],
            ['MEXT স্কলারশিপে মাসে কত টাকা দেয়?', 'রিসার্চ শিক্ষার্থীদের মাসিক ¥143,000–145,000 ও টিউশন মওকুফ (JASSO অনুযায়ী)।'],
        ];

        return self::page($path, $title, PublicPage::fit($description, 160), 'seo.abroad.scholarships', [
            'scholarships' => collect(self::data()['scholarships'])->map(fn (array $s): array => [...$s, 'who' => $s['bd'], 'open' => StudyAbroadEnglish::data()['scholarships'][$s['slug']]['open'], 'funded' => StudyAbroadEnglish::data()['scholarships'][$s['slug']]['funded'], 'country_name' => self::countries()->firstWhere('slug', $s['country'])['name_bn']]),
            'faq' => $faq,
            ...($year ? [
                'heading' => "স্কলারশিপ {$yearBn}: বিদেশে পড়ার সরকারি বৃত্তি",
                'lead' => "{$yearBn} সালে ভর্তির জন্য কোন স্কলারশিপের আবেদন বন্ধ হয়ে গেছে আর কোনটির জন্য এখনই প্রস্তুতি নেবেন, অফিসিয়াল লিংকসহ।",
                'note' => "বড় সরকারি স্কলারশিপের আবেদন সাধারণত ভর্তির ৯ থেকে ১২ মাস আগে বন্ধ হয়। তাই {$yearBn} সালে ভর্তির অনেক আবেদন ইতিমধ্যে বন্ধ। পরের চক্রের জন্য এখনই IELTS, রেফারেন্স ও স্টেটমেন্ট প্রস্তুত করুন।",
            ] : []),
        ], [self::article($path, $title, $description), ReferencePages::faqLd($faq)], [...self::HUB, 'স্কলারশিপ' => '/study-abroad/scholarships', ...($year ? [$yearBn => $path] : [])], 'article');
    }

    private static function test(string $slug): PublicPage
    {
        $test = self::data()['tests'][$slug];
        $path = "/study-abroad/{$slug}";
        $title = "{$test['name']} গাইড: ফি, সময়, স্কোর ও প্রস্তুতি | {$test['name']} Bangladesh";
        $description = PublicPage::fit("বাংলাদেশি শিক্ষার্থীদের জন্য {$test['name']}: {$test['summary']} পরীক্ষার ফরম্যাট, সময়, স্কোর ও ফি — অফিসিয়াল সূত্রসহ।", 160);
        $faq = array_map(fn (array $fact): array => ["{$test['name']}: {$fact[0]} কত?", $fact[1]], $test['facts']);

        return self::page($path, $title, $description, 'seo.study-abroad-test', [
            'test' => $test, 'slug' => $slug, 'tests' => self::data()['tests'], 'faq' => $faq,
        ], [self::article($path, $title, $description), ReferencePages::faqLd($faq)], [...self::HUB, $test['name'] => $path], 'article');
    }

    private static function tests(): PublicPage
    {
        $path = '/study-abroad/tests';
        $title = 'IELTS, PTE, Duolingo না GRE: কোন পরীক্ষা দেবেন?';
        $description = 'IELTS, PTE Academic, Duolingo English Test ও GRE-র স্কোর, সময়, মেয়াদ ও ফির তুলনা, প্রতিটির অফিসিয়াল লিংকসহ।';

        return self::page($path, $title, $description, 'seo.abroad.tests', [
            'tests' => collect(self::data()['tests'])->map(fn (array $test): array => [...$test, 'use' => $test['summary'], 'tip' => $test['tips'][0]]),
        ], [self::article($path, $title, $description)], [...self::HUB, 'ইংরেজি পরীক্ষা' => $path], 'article');
    }

    private static function compare(): PublicPage
    {
        $path = '/study-abroad/compare';

        return self::page($path, 'বিদেশে পড়ার দেশ তুলনা: খরচ, ভিসা ও কাজের নিয়ম', 'কানাডা, অস্ট্রেলিয়া, যুক্তরাষ্ট্র, যুক্তরাজ্য, জার্মানি, মালয়েশিয়া, জাপান ও দক্ষিণ কোরিয়ার ভিসা ফি, ব্যাংক ব্যালান্স ও কাজের নিয়ম পাশাপাশি।', 'seo.abroad.compare', [
            'rows' => ['Money to show' => 'funds', 'Visa or processing fee' => 'fee', 'Work during term' => 'work', 'After graduation' => 'after'],
        ], [], [...self::HUB, 'দেশ তুলনা' => $path]);
    }

    private static function resources(): PublicPage
    {
        $path = '/study-abroad/resources';

        return self::page($path, 'বিদেশে পড়ার অফিসিয়াল ওয়েবসাইটের তালিকা', 'দেশভিত্তিক অফিসিয়াল ওয়েবসাইট: স্টুডেন্ট ভিসা, স্বীকৃত বিশ্ববিদ্যালয়ের তালিকা, স্কলারশিপ ও ইংরেজি পরীক্ষার লিংক এক জায়গায়।', 'seo.abroad.resources', [
            'groups' => StudyAbroadEnglish::officialLinks()->mapWithKeys(fn (array $links, string $group): array => [self::countries()->firstWhere('name_en', $group)['name_bn'] ?? $group => $links]),
        ], [], [...self::HUB, 'অফিসিয়াল লিংক' => $path]);
    }

    /**
     * The countries in Bangla, in the same shape as StudyAbroadEnglish::countries(), for the pages both languages share.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private static function guideCountries(): Collection
    {
        static $countries;

        return $countries ??= self::countries()->map(function (array $country): array {
            $english = StudyAbroadEnglish::countries()->firstWhere('slug', $country['slug']);

            return [
                ...$country,
                ...self::texts()['countries'][$country['slug']],
                'name' => $country['name_bn'],
                'in' => $country['in_bn'],
                'url' => "/study-abroad/{$country['slug']}",
                'facts' => array_map(fn (array $fact): array => [$fact['label'], $fact['value'], $fact['source']], $country['facts']),
                'work' => $country['work']['text'],
                'after' => $country['work_after'],
                'search' => $country['uni_search'],
                'photo' => $english['photo'],
                'bars' => $english['bars'],
            ];
        });
    }

    /**
     * @return list<array{string, string, string}> [name, kind, address]
     */
    private static function searchIndex(): array
    {
        return [
            ...self::guideCountries()->map(fn (array $c): array => ["{$c['in']} উচ্চশিক্ষা", $c['name_en'], $c['url']]),
            ...self::guideCountries()->flatMap(fn (array $c): array => array_map(fn (string $university): array => [$university, $c['name'], "{$c['url']}#universities"], $c['universities'])),
            ...collect(self::data()['scholarships'])->map(fn (array $s): array => [$s['name'], 'স্কলারশিপ', '/study-abroad/scholarships']),
            ...collect(self::data()['tests'])->map(fn (array $test, string $slug): array => [$test['name'], 'পরীক্ষা', "/study-abroad/{$slug}"])->values(),
            ...collect(self::TOOLS)->map(fn (array $tool, string $slug): array => [$tool[0], $tool[1], "/study-abroad/tools/{$slug}"])->values(),
        ];
    }

    /**
     * @return array{countries: array<string, array<string, mixed>>, roadmap: list<array{int, string, string}>, icons: array<string, string>, ui: array<string, string>}
     */
    public static function texts(): array
    {
        static $texts;

        return $texts ??= json_decode((string) file_get_contents(resource_path('data/study-abroad-bn.json')), true);
    }

    private static function tools(): PublicPage
    {
        return self::page('/study-abroad/tools', 'বিদেশে পড়ার ক্যালকুলেটর ও টুলস: খরচ, ব্যাংক, IELTS, CGPA', 'বিদেশে পড়ার ৭টি ফ্রি টুল: খরচ ক্যালকুলেটর, ব্যাংক স্টেটমেন্ট ক্যালকুলেটর, যোগ্যতা যাচাই, স্কলারশিপ ফাইন্ডার, ডেডলাইন ট্র্যাকার, CGPA কনভার্টার ও IELTS ব্যান্ড ক্যালকুলেটর।', 'seo.abroad.tools', [], [self::itemList('Study abroad tools', collect(self::TOOLS)->mapWithKeys(fn (array $tool, string $slug): array => [$tool[0] => "/study-abroad/tools/{$slug}"])->all())], [...self::HUB, 'টুলস' => '/study-abroad/tools']);
    }

    private static function tool(string $slug): ?PublicPage
    {
        if (! isset(self::TOOLS[$slug])) {
            return null;
        }

        [$bn, $en, $about] = self::TOOLS[$slug];
        $path = "/study-abroad/tools/{$slug}";
        $props = match ($slug) {
            'cost-calculator', 'bank-statement-calculator' => ['countries' => self::countries()->map(fn (array $c): array => ['slug' => $c['slug'], 'name' => $c['name_bn'], 'source' => $c['facts'][0]['source'], ...$c['calc']])->values()],
            'scholarship-finder' => ['scholarships' => collect(self::data()['scholarships'])->map(fn (array $s): array => [...$s, 'country_bn' => self::countries()->firstWhere('slug', $s['country'])['name_bn']])->values()],
            default => [],
        };

        return self::page($path, "{$bn} | {$en}", PublicPage::fit("{$about} বাংলাদেশি শিক্ষার্থীদের জন্য ফ্রি অনলাইন টুল।", 160), 'seo.study-abroad-tool', [
            'slug' => $slug, 'bn' => $bn, 'en' => $en, 'about' => $about, 'props' => $props, 'tools' => self::TOOLS,
        ], [[
            '@type' => 'WebApplication', 'name' => "{$bn} ({$en})", 'url' => PublicPage::absolute($path), 'description' => $about,
            'applicationCategory' => 'EducationalApplication', 'operatingSystem' => 'Any', 'inLanguage' => 'bn',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
        ]], [...self::HUB, 'টুলস' => '/study-abroad/tools', $bn => $path]);
    }

    /**
     * @param  array<string, mixed>  $viewData
     * @param  list<array<string, mixed>>  $jsonLd
     * @param  array<string, string>  $crumbs
     */
    private static function page(string $path, string $title, string $description, string $view, array $viewData, array $jsonLd, array $crumbs, string $type = 'website'): PublicPage
    {
        $countries = StudyAbroadEnglish::countries();
        $english = StudyAbroadEnglish::HOME.match (true) {
            $path === self::HOME => '',
            in_array($path, ['/study-abroad/scholarships', '/study-abroad/tests', '/study-abroad/compare', '/study-abroad/resources', '/study-abroad/tools', '/study-abroad/tools/cost-calculator', '/study-abroad/tools/ielts-band-calculator'], true),
            $countries->contains(fn (array $country): bool => "/study-abroad/{$country['slug']}" === $path) => substr($path, strlen('/study-abroad')),
            default => null,
        };
        $hasEnglish = $english !== StudyAbroadEnglish::HOME || $path === self::HOME;

        $parent = $countries->first(fn (array $country): bool => str_starts_with($path, "/study-abroad/{$country['slug']}/"));

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle($title),
            description: $description,
            view: str_starts_with($view, 'seo.abroad.') ? $view : 'seo.abroad.bangla',
            viewData: [
                'countries' => self::guideCountries(),
                'roadmap' => self::texts()['roadmap'],
                'tools' => str_starts_with($view, 'seo.abroad.') ? collect(self::TOOLS)->map(fn (array $tool, string $slug): array => [$tool[0], $tool[2], self::texts()['icons'][$slug]])->all() : self::TOOLS,
                ...$viewData,
                'inner' => $view,
                't' => fn (string $text, array $values = []): string => strtr(self::texts()['ui'][$text] ?? $text, $values),
                'n' => fn (int|string $number): string => Bangla::digits((string) $number),
                'link' => fn (string $page): string => match ($page) {
                    '' => self::HOME,
                    'guides' => StudyAbroadEnglish::HOME.'/guides',
                    'tools/timeline-planner' => '/study-abroad/tools/deadline-tracker',
                    default => "/study-abroad/{$page}",
                },
                'english' => false, 'nav' => self::guideCountries(), 'here' => $path,
                'switchTo' => $hasEnglish ? $english : $parent['url'] ?? StudyAbroadEnglish::HOME,
                'checked' => self::checkedBn(),
            ],
            lang: 'bn',
            type: $type,
            jsonLd: $jsonLd,
            crumbs: $crumbs,
            alternates: $hasEnglish ? ['bn' => $path, 'en' => $english, 'x-default' => $english] : [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function article(string $path, string $title, string $description): array
    {
        return PublicPage::article($path, $title, $description, '2026-12-09', self::data()['checked'], null, 'bn');
    }

    /**
     * @param  list<string>  $steps
     * @return array<string, mixed>
     */
    private static function howTo(string $name, array $steps): array
    {
        return ['@type' => 'HowTo', 'name' => $name, 'step' => array_map(fn (string $step, int $index): array => ['@type' => 'HowToStep', 'position' => $index + 1, 'text' => $step], $steps, array_keys($steps))];
    }

    /**
     * @param  array<string, string>  $items  name => path
     * @return array<string, mixed>
     */
    private static function itemList(string $name, array $items): array
    {
        $position = 0;

        return ['@type' => 'ItemList', 'name' => $name, 'itemListElement' => collect($items)->map(fn (string $path, string $label): array => ['@type' => 'ListItem', 'position' => ++$position, 'name' => $label, 'url' => PublicPage::absolute($path)])->values()->all()];
    }

    private static function checkedBn(): string
    {
        $date = Carbon::parse(self::data()['checked']);

        return Bangla::digits((string) $date->day).' '.Calendars::MONTHS[$date->month - 1].' '.Bangla::digits((string) $date->year);
    }

    private static function year(): string
    {
        return Bangla::digits((string) (Carbon::parse(self::data()['checked'])->year + 1));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function countries(): Collection
    {
        return collect(self::data()['countries']);
    }

    /**
     * @return array{checked: string, countries: list<array<string, mixed>>, scholarships: list<array<string, string>>, tests: array<string, array<string, mixed>>}
     */
    public static function data(): array
    {
        static $data;

        return $data ??= json_decode((string) file_get_contents(resource_path('data/study-abroad.json')), true);
    }
}
