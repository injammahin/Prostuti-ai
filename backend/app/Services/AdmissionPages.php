<?php

namespace App\Services;

use App\Http\Controllers\Api\V1\AdmissionController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

/**
 * The university admission pages as server HTML: the hub (/admission), a university (/admission/du), a unit
 * (/admission/du/ka-unit) and a session's paper (/admission/du/ka-unit/2024-25). They use the same data as the
 * admission API, so search engines read what React shows.
 */
class AdmissionPages
{
    public const HUB = '/admission';

    private const HUB_NAME = 'বিশ্ববিদ্যালয় ভর্তি';

    public static function resolve(string $path): ?PublicPage
    {
        $parts = explode('/', trim(substr($path, strlen(self::HUB)), '/'));

        return match (true) {
            $path === self::HUB => self::hub(),
            ($parts[0] ?? '') === 'subject' => null,
            count($parts) === 1 => self::institution($parts[0]),
            count($parts) === 2 => self::unit($parts[0], $parts[1]),
            count($parts) === 3 => self::paper($parts[0], $parts[1], $parts[2]),
            default => null,
        };
    }

    private static function hub(): PublicPage
    {
        $data = self::data(fn (AdmissionController $api): JsonResponse => $api->publicIndex());

        return new PublicPage(
            path: self::HUB,
            title: 'বিশ্ববিদ্যালয় ভর্তি প্রশ্ন ও সমাধান: ঢাবি, জাবি, রাবি, গুচ্ছ, মেডিকেল | bd3schools',
            description: 'ঢাবি, রাবি, জাবি, চবি, জবি, খুবি, বুয়েট, কুয়েট, রুয়েট, MIST, গুচ্ছ, কৃষি ও মেডিকেল ভর্তি পরীক্ষার বিগত প্রশ্ন, সমাধান ও ব্যাখ্যা, ফ্রি অনুশীলন ও ভর্তি বিজ্ঞপ্তি। University admission question bank Bangladesh.',
            view: 'seo.admission-hub',
            viewData: ['institutions' => $data['institutions'] ?? [], 'notices' => $data['notices'] ?? []],
            lang: 'bn',
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB],
        );
    }

    private static function institution(string $code): ?PublicPage
    {
        $data = self::data(fn (AdmissionController $api): JsonResponse => $api->instOverview($code));

        if (! $data || $data['institution']['code'] !== $code) {
            return null;
        }

        $inst = $data['institution'];
        $path = self::HUB."/{$code}";
        $short = $inst['short_bn'] ?: $inst['short_en'] ?: strtoupper($code);

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle("{$short} ভর্তি প্রশ্ন ও উত্তর সমাধান: {$inst['name_bn']}"),
            description: PublicPage::fit("{$inst['name_bn']} ({$inst['name_en']}) ভর্তি পরীক্ষার ইউনিটভিত্তিক বিগত প্রশ্ন, সঠিক উত্তর ও ব্যাখ্যা, ফ্রি অনুশীলন এবং সর্বশেষ ভর্তি বিজ্ঞপ্তি। {$inst['name_en']} admission question solution.", 160),
            view: 'seo.admission-institution',
            viewData: ['inst' => $inst, 'units' => $data['units'], 'notices' => $data['notices'], 'note' => $data['note'], 'path' => $path],
            lang: 'bn',
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB, $inst['name_bn'] => $path],
        );
    }

    private static function unit(string $code, string $unitSlug): ?PublicPage
    {
        $data = self::data(fn (AdmissionController $api): JsonResponse => $api->instUnit($code, $unitSlug));

        if (! $data || $data['institution']['code'] !== $code) {
            return null;
        }

        $inst = $data['institution'];
        $slug = $data['slug'] ?: $data['code'];
        $path = self::HUB."/{$code}/{$slug}";
        $short = $inst['short_bn'] ?: $inst['short_en'] ?: strtoupper($code);
        $sessions = collect($data['sessions']);

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle("{$short} {$data['name_bn']} প্রশ্ন ও উত্তর সমাধান: বিগত সব বছর"),
            description: PublicPage::fit("{$inst['name_bn']} {$data['name_bn']} ভর্তি পরীক্ষার বিগত প্রশ্ন ও সমাধান".($sessions->isNotEmpty() ? ' ('.$sessions->pluck('session')->take(6)->implode(', ').')' : '').'। সঠিক উত্তর, ব্যাখ্যা ও ফ্রি অনুশীলন।', 160),
            view: 'seo.admission-unit',
            viewData: ['inst' => $inst, 'unit' => $data, 'sessions' => $sessions, 'path' => $path],
            lang: 'bn',
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB, $inst['name_bn'] => self::HUB."/{$code}", $data['name_bn'] => $path],
        );
    }

    private static function paper(string $code, string $unitSlug, string $session): ?PublicPage
    {
        $data = self::data(fn (AdmissionController $api): JsonResponse => $api->instPaper($code, $unitSlug, $session));

        if (! $data || $data['institution']['code'] !== $code) {
            return null;
        }

        $inst = $data['institution'];
        $unit = $data['unit'];
        $slug = $unit['slug'] ?: $unit['code'];
        $unitPath = self::HUB."/{$code}/{$slug}";
        $path = "{$unitPath}/{$session}";
        $short = $inst['short_bn'] ?: $inst['short_en'] ?: strtoupper($code);
        $questions = collect($data['questions']);
        $headline = "{$short} {$unit['name_bn']} ভর্তি প্রশ্ন ও উত্তর সমাধান {$session}";
        $first = $questions->first();

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle($headline),
            description: PublicPage::fit("{$inst['name_bn']} {$unit['name_bn']} {$session} সেশনের ভর্তি পরীক্ষার ".($questions->isNotEmpty() ? Bangla::digits($questions->count()).'টি ' : '').'প্রশ্ন, সঠিক উত্তর ও ব্যাখ্যা।'.($first ? ' যেমন: '.strip_tags((string) $first['body']) : ''), 160),
            view: 'seo.admission-paper',
            viewData: ['inst' => $inst, 'unit' => $unit, 'set' => $data['set'], 'questions' => $questions, 'unitPath' => $unitPath, 'headline' => $headline, 'pages' => QuestionPages::index()],
            lang: 'bn',
            type: 'article',
            // A session whose questions are not added yet is not worth a search result.
            index: $questions->isNotEmpty(),
            jsonLd: [PublicPage::article($path, $headline, "{$inst['name_bn']} {$unit['name_bn']} {$session} ভর্তি প্রশ্ন ও সমাধান", null, null, null, 'bn')],
            crumbs: ['Home' => '/', self::HUB_NAME => self::HUB, $inst['name_bn'] => self::HUB."/{$code}", $unit['name_bn'] => $unitPath, $session => $path],
        );
    }

    /**
     * @param  callable(AdmissionController): JsonResponse  $call
     * @return array<string, mixed>|null
     */
    private static function data(callable $call): ?array
    {
        try {
            return $call(app(AdmissionController::class))->getData(true)['data'] ?? null;
        } catch (ModelNotFoundException) {
            return null;
        }
    }
}
