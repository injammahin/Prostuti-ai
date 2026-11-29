<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Open government job circulars from Teletalk's official feed (the list behind alljobs.teletalk.com.bd) and each
 * circular's own application portal (its reference, dates and the circular PDF).
 */
class TeletalkCirculars
{
    public const FEED = 'https://alljobs.teletalk.com.bd/api/v1/govt-jobs/list';

    private const PER_PAGE = 20;

    private const TIMEZONE = 'Asia/Dhaka';

    /**
     * One entry per circular (organisation + application portal), with its posts.
     *
     * @return Collection<int, array{short: string, org: string, org_bn: ?string, category: ?string, high_demand: bool, site: string, website: ?string, posts: list<array{name: string, vacancies: ?string}>, vacancies: int, apply_from: CarbonImmutable, apply_until: CarbonImmutable}>
     */
    public function open(): Collection
    {
        $names = config('notice_orgs', []);

        return $this->jobs()
            ->groupBy(fn (array $job): string => $this->shortName($job).'|'.$job['application_site'])
            ->map(function (Collection $jobs) use ($names): array {
                $first = $jobs->first();
                $short = $this->shortName($first);
                [$org, $orgBn, $category, $highDemand] = $names[$short] ?? [$this->cleanName((string) ($first['job_utilities_govtorganization']['name'] ?? $short)), null, null, false];

                return [
                    'short' => $short,
                    'org' => $org,
                    'org_bn' => $orgBn,
                    'category' => $category,
                    'high_demand' => (bool) $highDemand,
                    'site' => (string) $first['application_site'],
                    'website' => $first['job_utilities_govtorganization']['website'] ?? null,
                    'posts' => $jobs->map(fn (array $job): array => [
                        'name' => trim((string) $job['job_title']),
                        'vacancies' => ($job['vacancy_not_specific'] ?? false) ? null : (ltrim((string) $job['vacancy'], '0') ?: null),
                    ])->values()->all(),
                    'vacancies' => (int) $jobs->sum(fn (array $job): int => (int) $job['vacancy']),
                    'apply_from' => $jobs->map(fn (array $job): CarbonImmutable => $this->local($job['published_date']))->min(),
                    'apply_until' => $jobs->map(fn (array $job): CarbonImmutable => $this->local($job['deadline_date']))->max(),
                ];
            })
            ->values();
    }

    /**
     * The circular itself as published on its portal: reference, date and the PDF link.
     *
     * @return array{ref: ?string, dated: ?string, pdf: ?string}
     */
    public function portal(string $site): array
    {
        $html = $this->get($site);
        $found = $this->readPortal($html, $site);

        // Some portals list their circulars and keep the current one on a sub-page (e.g. bepza202611/).
        if ($found['pdf'] === null && preg_match('#<a[^>]+href="([^"]+/)"[^>]*style="color:\s*blue#i', $html, $match)) {
            $sub = $this->absolute($match[1], $site);
            $inner = $this->readPortal($this->get($sub), $sub);
            $found = ['ref' => $found['ref'] ?? $inner['ref'], 'dated' => $found['dated'] ?? $inner['dated'], 'pdf' => $inner['pdf']];
        }

        return $found;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function jobs(): Collection
    {
        $jobs = collect();
        $page = 1;

        do {
            $response = Http::timeout(30)->retry(2, 1000)->acceptJson()->get(self::FEED, ['page' => $page, 'limit' => self::PER_PAGE])->throw()->json();
            $batch = $response['govtJobs'] ?? [];
            $jobs = $jobs->concat($batch);
            $page++;
        } while (count($batch) === self::PER_PAGE && $jobs->count() < (int) ($response['count'] ?? 0) && $page <= 100);

        return $jobs->unique('id')->filter(fn (array $job): bool => filled($job['application_site'] ?? null) && filled($job['deadline_date'] ?? null))->values();
    }

    /**
     * @return array{ref: ?string, dated: ?string, pdf: ?string}
     */
    private function readPortal(string $html, string $base): array
    {
        $text = preg_replace('/\s+/u', ' ', strip_tags((string) preg_replace('#<(style|script)[^>]*>.*?</\1>#si', '', $html)));
        preg_match('/Circular(?: Ref)?:?\s*([0-9][0-9.\-\/()A-Za-z]{8,})/u', (string) $text, $ref);
        preg_match('/Dated:?\s*([0-9]{1,2}[ \-\/][A-Za-z0-9]+[ \-\/,]*[0-9]{4})/u', (string) $text, $dated);
        preg_match('#href="([^"]+\.(?:pdf|jpe?g|png))"#i', $html, $pdf);

        return [
            'ref' => $ref[1] ?? null,
            'dated' => isset($dated[1]) ? trim($dated[1]) : null,
            'pdf' => isset($pdf[1]) ? $this->absolute($pdf[1], $base) : null,
        ];
    }

    private function get(string $url): string
    {
        try {
            return (string) Http::timeout(30)->retry(2, 1000)->get($url)->body();
        } catch (Throwable) {
            return '';
        }
    }

    private function absolute(string $path, string $base): string
    {
        if (preg_match('#^https?://#i', $path)) {
            $url = $path;
        } elseif (str_starts_with($path, '/')) {
            $url = preg_replace('#^(https?://[^/]+).*$#i', '$1', $base).$path;
        } else {
            $url = (str_ends_with($base, '/') ? $base : preg_replace('#[^/]*$#', '', $base)).$path;
        }

        // File names may have spaces or Bangla letters.
        return (string) preg_replace_callback('#[^/]+$#', fn (array $m): string => rawurlencode(rawurldecode($m[0])), $url);
    }

    private function local(string $iso): CarbonImmutable
    {
        return CarbonImmutable::parse($iso)->setTimezone(self::TIMEZONE);
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function shortName(array $job): string
    {
        return Str::upper(trim((string) ($job['job_utilities_govtorganization']['short_name'] ?? 'GOVT')));
    }

    /**
     * "Taxes Zone-17, Dhaka( TAX17)" → "Taxes Zone-17, Dhaka".
     */
    private function cleanName(string $name): string
    {
        return trim((string) preg_replace(['/\s*\(\s*[A-Z0-9_ ]+\s*\)\s*$/', '/\s+/'], ['', ' '], $name), ' ,');
    }
}
