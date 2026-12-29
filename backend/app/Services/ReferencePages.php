<?php

namespace App\Services;

use App\Models\Notice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reference pages that students look up and that are general-knowledge exam material: the holiday list and calendar
 * of the year, today's date in three calendars, the free PDF library and a page for each of the 64 districts.
 */
class ReferencePages
{
    public const HOLIDAY_YEAR = 2027;

    public const PATHS = ['/holidays-2027', '/calendar-2027', '/ajker-tarikh', '/pdf-library', '/districts'];

    public static function resolve(string $path): ?PublicPage
    {
        if (preg_match('#^/districts/([a-z-]+)$#', $path, $matches)) {
            return self::district($matches[1]);
        }

        return match ($path) {
            '/holidays-2027' => self::holidays(),
            '/calendar-2027' => self::calendar(),
            '/ajker-tarikh' => self::today(),
            '/pdf-library' => self::library(),
            '/districts' => self::districts(),
            default => null,
        };
    }

    /**
     * @return Collection<string, Carbon|null> path => last change
     */
    public static function paths(): Collection
    {
        $data = Carbon::parse('2026-12-09');

        return collect([
            '/holidays-2027' => $data,
            '/calendar-2027' => $data,
            '/ajker-tarikh' => Calendars::today(),
            '/pdf-library' => null,
            '/districts' => $data,
            ...collect(self::data()['districts'])->mapWithKeys(fn (array $district): array => ["/districts/{$district['slug']}" => $data]),
        ]);
    }

    /**
     * The year's holidays with their weekday and Bangla date, in date order.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function holidayList(int $year = self::HOLIDAY_YEAR): Collection
    {
        return collect(config("holidays.{$year}.holidays", []))->map(function (array $holiday): array {
            $date = Carbon::parse($holiday['date']);

            return [
                ...$holiday,
                'carbon' => $date,
                'weekday' => Calendars::WEEKDAYS[$date->dayOfWeek],
                'weekend' => in_array($date->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY], true),
                'day_bn' => Bangla::digits($date->day).' '.Calendars::MONTHS[$date->month - 1],
                'bangla' => Calendars::bangla($date)['text'],
            ];
        });
    }

    private static function holidays(): PublicPage
    {
        $year = self::HOLIDAY_YEAR;
        $holidays = self::holidayList();
        $config = config("holidays.{$year}");
        $general = $holidays->where('type', 'general')->count();
        $executive = $holidays->where('type', 'executive')->count();
        $weekend = $holidays->where('weekend', true)->count();
        $yearBn = Bangla::digits($year);
        $faq = [
            ["{$yearBn} সালে মোট কত দিন সরকারি ছুটি?", 'মোট '.Bangla::digits($holidays->count()).' দিন: সাধারণ ছুটি '.Bangla::digits($general).' দিন এবং নির্বাহী আদেশে ছুটি '.Bangla::digits($executive).' দিন। এর মধ্যে '.Bangla::digits($weekend).' দিন শুক্র বা শনিবারে পড়ায় কার্যত ছুটি '.Bangla::digits($holidays->count() - $weekend).' দিন।'],
            ["{$yearBn} সালে ঈদুল ফিতরের ছুটি কত দিন?", self::eidAnswer($holidays, 'fitr', 'ঈদুল ফিতর')],
            ["{$yearBn} সালে ঈদুল আজহার ছুটি কত দিন?", self::eidAnswer($holidays, 'azha', 'ঈদুল আজহা')],
            ["{$yearBn} সালে দুর্গাপূজার ছুটি কবে?", 'দুর্গাপূজায় ২ দিন ছুটি: ৯ অক্টোবর (নবমী, নির্বাহী আদেশে) ও ১০ অক্টোবর (বিজয়া দশমী, সাধারণ ছুটি)।'],
            ['ঐচ্ছিক ছুটি কত দিন নেওয়া যায়?', 'একজন সরকারি কর্মচারী নিজ ধর্ম অনুযায়ী বছরে সর্বোচ্চ ৩ দিন ঐচ্ছিক ছুটি নিতে পারেন, কর্তৃপক্ষকে আগে জানিয়ে।'],
        ];

        return new PublicPage(
            path: "/holidays-{$year}",
            title: PublicPage::searchTitle("সরকারি ছুটির তালিকা {$yearBn}: ঈদের ছুটি কবে, মোট কত দিন"),
            description: "{$yearBn} সালের সরকারি ছুটির পূর্ণ তালিকা: মোট ".Bangla::digits($holidays->count()).' দিন, ঈদুল ফিতর ও ঈদুল আজহার ছুটি, তারিখ, বার ও বাংলা তারিখসহ। Bangladesh government holiday list '.$year.'.',
            view: 'seo.holidays',
            viewData: [
                'year' => $year,
                'holidays' => $holidays,
                'byMonth' => $holidays->groupBy(fn (array $holiday): int => $holiday['carbon']->month),
                'totals' => ['all' => $holidays->count(), 'general' => $general, 'executive' => $executive, 'weekend' => $weekend],
                'config' => $config,
                'faq' => $faq,
                'next' => $holidays->first(fn (array $holiday): bool => $holiday['carbon']->gte(Calendars::today())),
            ],
            lang: 'bn',
            jsonLd: [
                PublicPage::article("/holidays-{$year}", "সরকারি ছুটির তালিকা {$yearBn}", "বাংলাদেশের {$yearBn} সালের সরকারি ছুটির তালিকা", '2026-11-05T00:00:00+06:00', '2026-12-09T00:00:00+06:00', null, 'bn'),
                self::holidayItemList($holidays, "Govt Holiday List {$year}"),
                self::faqLd($faq),
            ],
            crumbs: ['Home' => '/', "ছুটির তালিকা {$yearBn}" => "/holidays-{$year}"],
        );
    }

    private static function calendar(): PublicPage
    {
        $year = self::HOLIDAY_YEAR;
        $yearBn = Bangla::digits($year);
        $holidays = self::holidayList()->groupBy(fn (array $holiday): string => $holiday['date']);
        $months = collect(range(1, 12))->map(function (int $month) use ($year, $holidays): array {
            $first = Carbon::create($year, $month, 1);
            $days = collect(range(1, $first->daysInMonth))->map(function (int $day) use ($year, $month, $holidays): array {
                $date = Carbon::create($year, $month, $day);
                $bangla = Calendars::bangla($date);

                return [
                    'day' => $day,
                    'weekday' => $date->dayOfWeek,
                    'bangla' => $bangla['day'],
                    'banglaMonth' => $bangla['day'] === 1 ? Calendars::BANGLA_MONTHS[$bangla['month']] : null,
                    'holiday' => $holidays->get($date->toDateString())?->pluck('bn')->implode(' · '),
                ];
            });
            $last = Calendars::bangla($first->copy()->endOfMonth());
            $start = Calendars::bangla($first);

            return [
                'name' => Calendars::MONTHS[$month - 1],
                'english' => $first->format('F'),
                'offset' => $first->dayOfWeek,
                'days' => $days,
                'bangla' => Calendars::BANGLA_MONTHS[$start['month']].'–'.Calendars::BANGLA_MONTHS[$last['month']].' '.Bangla::digits($start['year']).($start['year'] !== $last['year'] ? '–'.Bangla::digits($last['year']) : ''),
                'holidays' => self::holidayList()->filter(fn (array $holiday): bool => $holiday['carbon']->month === $month)->values(),
            ];
        });

        return new PublicPage(
            path: "/calendar-{$year}",
            title: PublicPage::searchTitle("ক্যালেন্ডার {$yearBn}: বাংলা তারিখ ও সরকারি ছুটিসহ"),
            description: "{$yearBn} সালের পূর্ণ ক্যালেন্ডার: ১২ মাসের তারিখ, বার, বাংলা তারিখ ও সব সরকারি ছুটি এক পাতায়। Bangladesh calendar {$year} with government holidays and Bangla dates.",
            view: 'seo.year-calendar',
            viewData: ['year' => $year, 'months' => $months],
            lang: 'bn',
            jsonLd: [PublicPage::article("/calendar-{$year}", "{$yearBn} সালের ক্যালেন্ডার", "বাংলাদেশের {$yearBn} সালের ক্যালেন্ডার", '2026-12-08T00:00:00+06:00', '2026-12-09T00:00:00+06:00', null, 'bn'), self::holidayItemList(self::holidayList(), "Calendar {$year}: holidays")],
            crumbs: ['Home' => '/', "ক্যালেন্ডার {$yearBn}" => "/calendar-{$year}"],
        );
    }

    private static function today(): PublicPage
    {
        $today = Calendars::today();
        $bangla = Calendars::bangla($today);
        $hijri = Calendars::hijri($today);
        $gregorian = Calendars::gregorian($today);
        $week = collect(range(1, 7))->map(fn (int $days): array => [
            'date' => $today->copy()->addDays($days),
            'gregorian' => Calendars::gregorian($today->copy()->addDays($days)),
            'bangla' => Calendars::bangla($today->copy()->addDays($days))['text'],
            'hijri' => Calendars::hijri($today->copy()->addDays($days))['text'] ?? null,
        ]);
        $faq = [
            ['আজ ইংরেজি কত তারিখ?', "আজ {$gregorian}।"],
            ['আজ বাংলা কত তারিখ?', "আজ {$bangla['text']} বঙ্গাব্দ, {$bangla['season']}কাল।"],
            ...($hijri ? [['আজ আরবি (হিজরি) কত তারিখ?', "আজ {$hijri['text']}। চাঁদ দেখার ওপর নির্ভর করে এক দিন আগে-পরে হতে পারে।"]] : []),
        ];

        return new PublicPage(
            path: '/ajker-tarikh',
            title: PublicPage::searchTitle("আজকের তারিখ {$gregorian}: আজ বাংলা ও আরবি কত তারিখ"),
            description: "আজ {$gregorian}; বাংলা {$bangla['text']}".($hijri ? "; হিজরি {$hijri['text']}" : '').'। আজকের বাংলা, ইংরেজি ও আরবি তারিখ এক সঙ্গে।',
            view: 'seo.today',
            viewData: [
                'today' => $today,
                'gregorian' => $gregorian,
                'bangla' => $bangla,
                'hijri' => $hijri,
                'week' => $week,
                'faq' => $faq,
                'next' => self::holidayList()->first(fn (array $holiday): bool => $holiday['carbon']->gte($today)),
            ],
            lang: 'bn',
            jsonLd: [
                PublicPage::article('/ajker-tarikh', "আজকের তারিখ: {$gregorian}", "আজ {$gregorian}", $today->copy()->startOfDay()->toIso8601String(), $today->copy()->startOfDay()->toIso8601String(), null, 'bn'),
                self::faqLd($faq),
            ],
            crumbs: ['Home' => '/', 'আজকের তারিখ' => '/ajker-tarikh'],
        );
    }

    private static function library(): PublicPage
    {
        $onHold = config('seo.questions_on_hold');
        $shell = PageShell::path();
        $papers = collect(PastPapers::numbers())
            ->reject(fn (int $number): bool => in_array($number, $onHold, true))
            ->map(fn (int $number): array => [...PastPapers::label($number), 'path' => ExamPages::paperPath($number), 'pdf' => "/downloads/bcs-pdfs/{$number}th-bcs-question-solution-pdf.pdf"])
            ->filter(fn (array $paper): bool => $shell && is_file(dirname($shell).$paper['pdf']))
            ->values();
        $exams = collect(PageShell::content()['exams'] ?? [])->map(fn (array $exam): array => ['name' => $exam['nameBn'] ?? $exam['name'], 'en' => $exam['name'], 'path' => ExamPages::syllabusPath($exam['slug'])]);
        $circulars = Notice::query()->published()->where('type', 'circular')->orderByDesc('published_on')->limit(8)->get(['slug', 'title', 'title_bn', 'published_on']);

        return new PublicPage(
            path: '/pdf-library',
            title: PublicPage::searchTitle('ফ্রি PDF লাইব্রেরি: বিসিএস প্রশ্ন সমাধান, সিলেবাস ও বই PDF'),
            description: '১০ম থেকে সর্বশেষ বিসিএস প্রশ্ন সমাধান PDF, পরীক্ষার সিলেবাস, এনসিটিবির পাঠ্যবই ও নিয়োগ বিজ্ঞপ্তি এক জায়গায়, ফ্রি ডাউনলোড। Free BCS question PDF, syllabus and books.',
            view: 'seo.pdf-library',
            viewData: ['papers' => $papers, 'exams' => $exams, 'circulars' => $circulars],
            lang: 'bn',
            jsonLd: [[
                '@type' => 'CollectionPage',
                'name' => 'bd3schools ফ্রি PDF লাইব্রেরি',
                'url' => PublicPage::absolute('/pdf-library'),
                'inLanguage' => 'bn',
                'hasPart' => $papers->take(20)->map(fn (array $paper): array => ['@type' => 'DigitalDocument', 'name' => "{$paper['name_bn']} প্রশ্ন সমাধান PDF", 'url' => PublicPage::absolute($paper['pdf']), 'encodingFormat' => 'application/pdf'])->all(),
            ]],
            crumbs: ['Home' => '/', 'PDF লাইব্রেরি' => '/pdf-library'],
        );
    }

    private static function districts(): PublicPage
    {
        $data = self::data();
        $districts = collect($data['districts']);
        $upazilas = $districts->sum(fn (array $district): int => count($district['upazilas']));
        $most = $districts->sortByDesc(fn (array $district): int => count($district['upazilas']))->first();
        $fewest = $districts->filter(fn (array $district): bool => count($district['upazilas']) === $districts->min(fn (array $d): int => count($d['upazilas'])));
        $faq = [
            ['বাংলাদেশে কয়টি বিভাগ, জেলা ও উপজেলা?', 'বাংলাদেশে ৮টি বিভাগ, ৬৪টি জেলা ও '.Bangla::digits($upazilas).'টি উপজেলা।'],
            ['কোন জেলায় সবচেয়ে বেশি উপজেলা?', "{$most['name_bn']} জেলায়, ".Bangla::digits(count($most['upazilas'])).'টি।'],
            ['কোন জেলায় সবচেয়ে কম উপজেলা?', $fewest->pluck('name_bn')->implode(' ও ').' জেলায়, '.Bangla::digits(count($fewest->first()['upazilas'])).'টি করে।'],
        ];

        return new PublicPage(
            path: '/districts',
            title: PublicPage::searchTitle('৬৪ জেলার তথ্য: ইতিহাস, দর্শনীয় স্থান ও উপজেলা | 64 Districts'),
            description: 'বাংলাদেশের ৮ বিভাগের ৬৪ জেলার তথ্য: সংক্ষিপ্ত ইতিহাস, দর্শনীয় স্থান, উপজেলার তালিকা ও সাধারণ জ্ঞানের গুরুত্বপূর্ণ তথ্য। চাকরি পরীক্ষার প্রস্তুতির জন্য।',
            view: 'seo.districts',
            viewData: [
                'divisions' => collect($data['divisions'])->map(fn (array $division): array => [...$division, 'districts' => $districts->where('division', $division['slug'])->values()]),
                'upazilas' => $upazilas,
                'faq' => $faq,
            ],
            lang: 'bn',
            jsonLd: [self::faqLd($faq)],
            crumbs: ['Home' => '/', '৬৪ জেলা' => '/districts'],
        );
    }

    private static function district(string $slug): ?PublicPage
    {
        $data = self::data();
        $district = collect($data['districts'])->firstWhere('slug', $slug);

        if (! $district) {
            return null;
        }

        $division = collect($data['divisions'])->firstWhere('slug', $district['division']);
        $count = Bangla::digits(count($district['upazilas']));
        $path = "/districts/{$slug}";
        $faq = [
            ["{$district['name_bn']} জেলা কোন বিভাগে?", "{$district['name_bn']} জেলা {$division['name_bn']} বিভাগের অন্তর্গত।"],
            ["{$district['name_bn']} জেলায় কয়টি উপজেলা?", "{$district['name_bn']} জেলায় {$count}টি উপজেলা: ".collect($district['upazilas'])->pluck('name_bn')->implode(', ').'।'],
            ["{$district['name_bn']} জেলার দর্শনীয় স্থান কী কী?", implode(', ', $district['places']).'।'],
        ];
        $media = self::media()[$slug] ?? [];
        $hero = $media['hero'] ?? null;
        $places = collect($district['places'])->map(fn (string $place): array => ['name' => $place, ...($media['places'][$place] ?? [])])
            ->sortBy(fn (array $place): bool => empty($place['image']))->values();
        $area = isset($media['area_km2']) ? Bangla::digits(number_format($media['area_km2'], 2)) : null;
        $population = isset($media['population']) ? Bangla::digits(number_format($media['population'])) : null;
        $populationYear = isset($media['population_year']) ? Bangla::digits((string) $media['population_year']) : null;
        if ($area) {
            $faq[] = ["{$district['name_bn']} জেলার আয়তন কত?", "{$district['name_bn']} জেলার আয়তন প্রায় {$area} বর্গকিলোমিটার।"];
        }
        if ($population) {
            $faq[] = ["{$district['name_bn']} জেলার জনসংখ্যা কত?", "{$district['name_bn']} জেলার জনসংখ্যা ".($populationYear ? "{$populationYear} সালের হিসাবে " : '')."প্রায় {$population} জন।"];
        }
        $neighbours = collect($data['districts'])->where('division', $district['division'])->where('slug', '!=', $slug)
            ->map(fn (array $other): array => [...$other, 'thumb' => self::media()[$other['slug']]['hero']['thumb'] ?? null])->values();
        $imageLd = fn (array $image, string $name): array => [
            '@type' => 'ImageObject',
            'contentUrl' => PublicPage::absolute($image['src']),
            'name' => $name,
            'creditText' => $image['author'],
            'creator' => ['@type' => 'Person', 'name' => $image['author']],
            'copyrightNotice' => "{$image['author']}, {$image['license']}",
            'license' => $image['license_url'] ?? $image['file_url'],
            'acquireLicensePage' => $image['file_url'],
        ];

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle(self::districtTitle($district, $hero !== null)),
            description: PublicPage::fit("{$district['name_bn']} জেলার দর্শনীয় স্থান ছবিসহ: ".implode(', ', array_slice($district['places'], 0, 3))."। {$division['name_bn']} বিভাগের এই জেলার ইতিহাস, {$count}টি উপজেলা".($area ? ", আয়তন {$area} বর্গকিমি" : '').' ও পরীক্ষার তথ্য।', 160),
            view: 'seo.district',
            viewData: ['district' => $district, 'division' => $division, 'neighbours' => $neighbours, 'faq' => $faq, 'count' => $count, 'media' => $media, 'hero' => $hero, 'places' => $places, 'area' => $area, 'population' => $population, 'populationYear' => $populationYear],
            lang: 'bn',
            type: 'article',
            image: $hero['src'] ?? null,
            jsonLd: [
                array_filter([
                    '@type' => ['Place', 'AdministrativeArea'],
                    'name' => "{$district['name_bn']} জেলা ({$district['name']} District)",
                    'alternateName' => "{$district['name']} District",
                    'description' => $district['about'],
                    'url' => PublicPage::absolute($path),
                    'image' => $hero ? $imageLd($hero, "{$district['name_bn']} জেলা") : null,
                    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $district['lat'], 'longitude' => $district['lon']],
                    'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => "{$division['name']} Division, Bangladesh"],
                    'containsPlace' => $places->map(fn (array $place): array => array_filter([
                        '@type' => 'TouristAttraction',
                        'name' => $place['name'],
                        'description' => $place['summary'] ?? null,
                        'image' => isset($place['image']) ? $imageLd($place['image'], $place['name']) : null,
                        'sameAs' => $place['url'] ?? null,
                    ]))->all(),
                    'sameAs' => array_values(array_filter([$district['website'], $media['intro_url'] ?? null, isset($media['wikidata']) ? "https://www.wikidata.org/wiki/{$media['wikidata']}" : null])),
                ]),
                self::faqLd($faq),
            ],
            crumbs: ['Home' => '/', '৬৪ জেলা' => '/districts', "{$district['name_bn']} জেলা" => $path],
        );
    }

    /**
     * The holidays as a list search engines can read.
     *
     * @param  Collection<int, array<string, mixed>>  $holidays
     * @return array<string, mixed>
     */
    private static function holidayItemList(Collection $holidays, string $name): array
    {
        return [
            '@type' => 'ItemList',
            'name' => $name,
            'numberOfItems' => $holidays->count(),
            'itemListElement' => $holidays->values()->map(fn (array $holiday, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => "{$holiday['bn']} – {$holiday['day_bn']} ({$holiday['weekday']})",
            ])->all(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $holidays
     */
    private static function eidAnswer(Collection $holidays, string $eid, string $name): string
    {
        $days = $holidays->where('eid', $eid)->pluck('carbon')->unique(fn (Carbon $date): string => $date->toDateString())->values();
        $main = $holidays->first(fn (array $holiday): bool => ($holiday['eid'] ?? null) === $eid && $holiday['type'] === 'general');

        return "{$name} উপলক্ষে মোট ".Bangla::digits($days->count()).' দিন ছুটি: '.Bangla::digits($days->first()->day).' থেকে '.Bangla::digits($days->last()->day).' '.Calendars::MONTHS[$days->last()->month - 1].'। '.$name.' '.$main['day_bn'].' (চাঁদ দেখার ওপর নির্ভরশীল)।';
    }

    /**
     * @param  list<array{string, string}>  $faq
     * @return array<string, mixed>
     */
    public static function faqLd(array $faq): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => ['@type' => 'Question', 'name' => $item[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]]], $faq),
        ];
    }

    /**
     * @return array{divisions: list<array<string, string>>, districts: list<array<string, mixed>>}
     */
    public static function data(): array
    {
        static $data;

        return $data ??= json_decode((string) file_get_contents(resource_path('data/districts.json')), true);
    }

    /**
     * Photos (Wikimedia Commons, with author and licence), area, population and Wikipedia intros per district slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function media(): array
    {
        static $media;

        $file = resource_path('data/district-media.json');

        return $media ??= is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
    }

    /**
     * Searchers ask for a district's "দর্শনীয় স্থান", so the title starts with it; the English name only when it fits.
     *
     * @param  array<string, mixed>  $district
     */
    private static function districtTitle(array $district, bool $photos): string
    {
        $title = "{$district['name_bn']} জেলার দর্শনীয় স্থান".($photos ? ' (ছবিসহ)' : '').', ইতিহাস ও উপজেলা';
        $english = "{$title} | {$district['name']}";

        return mb_strlen("{$english} | bd3schools") <= PublicPage::TITLE_LENGTH ? $english : $title;
    }
}
