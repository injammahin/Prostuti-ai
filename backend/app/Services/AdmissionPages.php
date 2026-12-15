<?php

namespace App\Services;

use App\Http\Controllers\Api\V1\AdmissionController;
use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Post;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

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

    /** Units by their old letters => how the slug of the unit that replaced them begins. */
    private const OLD_UNITS = ['du' => ['a' => 'science', 'b' => 'arts', 'c' => 'business', 'd' => 'gha']];

    /**
     * Where a unit's old address now lives ("/admission/du/A" → the science unit), also for its sessions.
     */
    public static function moved(string $path): ?string
    {
        if (! preg_match('#^/admission/([A-Za-z0-9_-]+)(?:/([A-Za-z0-9._-]+))?(?:/([A-Za-z0-9._-]+))?$#', $path, $matches)) {
            return null;
        }

        $inst = AdmissionInstitution::query()->active()->with('units')->firstWhere('code', strtolower($matches[1]));

        if (! $inst) {
            return null;
        }

        $base = self::HUB."/{$inst->code}";

        if (! isset($matches[2])) {
            return $base !== $path ? $base : null;
        }

        $wanted = strtolower($matches[2]);
        $begins = self::OLD_UNITS[$inst->code][$wanted] ?? null;
        $unit = $inst->units->first(fn (AdmissionUnit $unit): bool => strtolower((string) $unit->slug) === $wanted || strtolower((string) $unit->code) === $wanted)
            ?? ($begins ? $inst->units->first(fn (AdmissionUnit $unit): bool => str_starts_with((string) $unit->slug, $begins)) : null);

        if (! $unit) {
            return null;
        }

        $address = "{$base}/".($unit->slug ?: $unit->code);

        // A session that does not exist at the unit's right address is simply not there.
        if (isset($matches[3]) && str_starts_with($path, "{$address}/")) {
            return null;
        }

        $session = isset($matches[3]) && AdmissionQuestionSet::query()->where('admission_unit_id', $unit->id)->where('session', $matches[3])
            ->where('status', AdmissionQuestionSet::STATUS_PUBLISHED)->exists() ? "/{$matches[3]}" : '';
        $target = $address.$session;

        return $target !== $path ? $target : null;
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
            description: PublicPage::fit("{$inst['name_bn']} ({$inst['name_en']}) ভর্তি পরীক্ষার ইউনিটভিত্তিক বিগত প্রশ্ন, সঠিক উত্তর, ফ্রি অনুশীলন এবং সর্বশেষ ভর্তি বিজ্ঞপ্তি। {$inst['name_en']} admission question solution.", 160),
            view: 'seo.admission-institution',
            viewData: ['inst' => $inst, 'units' => $data['units'], 'notices' => $data['notices'], 'note' => $data['note'], 'path' => $path, 'guides' => self::guides($code)],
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
            description: PublicPage::fit("{$inst['name_bn']} {$data['name_bn']} ভর্তি পরীক্ষার বিগত প্রশ্ন ও সমাধান".($sessions->isNotEmpty() ? ' ('.$sessions->pluck('session')->take(6)->implode(', ').')' : '').'। সঠিক উত্তর ও ফ্রি অনুশীলন।', 160),
            view: 'seo.admission-unit',
            viewData: ['inst' => $inst, 'unit' => $data, 'sessions' => $sessions, 'path' => $path, 'guides' => self::guides($code)],
            // Not for search results until it has questions, unless people already find it there.
            index: $sessions->sum('questions_count') > 0 || SearchVisits::isFound($path),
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
        $mostlyExplained = $questions->isNotEmpty() && $questions->filter(fn (array $question): bool => filled($question['explanation'] ?? null))->count() * 2 >= $questions->count();

        return new PublicPage(
            path: $path,
            title: PublicPage::searchTitle($headline),
            description: PublicPage::fit("{$inst['name_bn']} {$unit['name_bn']} {$session} সেশনের ভর্তি পরীক্ষার ".($questions->isNotEmpty() ? Bangla::digits($questions->count()).'টি ' : '').'প্রশ্ন ও সঠিক উত্তর'.($mostlyExplained ? ', ব্যাখ্যাসহ।' : '।').($first ? ' যেমন: '.strip_tags((string) $first['body']) : ''), 160),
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
     * Blog posts about a university's admission ("du-admission-result-2026-27"), newest first.
     *
     * @return Collection<int, Post>
     */
    private static function guides(string $code): Collection
    {
        return Post::query()->published()->where('slug', 'like', "{$code}-%")->orderByDesc('published_at')->limit(6)->get(['slug', 'title', 'lang']);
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
