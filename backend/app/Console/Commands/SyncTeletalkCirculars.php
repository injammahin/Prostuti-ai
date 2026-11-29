<?php

namespace App\Console\Commands;

use App\Models\Notice;
use App\Services\Bangla;
use App\Services\TeletalkCirculars;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * Every open government circular on Teletalk becomes a notice: new ones as drafts (or published with --publish), and a
 * changed deadline goes onto the existing page. Facts come only from Teletalk's official feed and the circular's own
 * portal; eligibility, age limit and fee are left for the admin to add from the PDF.
 */
#[Signature('notices:sync-teletalk {--publish : Publish new circulars at once instead of saving drafts} {--dry-run : Show what would change, save nothing}')]
#[Description('Create notices for the open circulars on Teletalk (drafts by default) and update changed deadlines')]
class SyncTeletalkCirculars extends Command
{
    public function handle(TeletalkCirculars $teletalk): int
    {
        try {
            $circulars = $teletalk->open();
        } catch (Throwable $exception) {
            $this->error('Could not read the Teletalk feed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $today = CarbonImmutable::now('Asia/Dhaka')->startOfDay();
        $rows = [];
        $unknown = [];
        $counts = ['new' => 0, 'updated' => 0, 'same' => 0, 'skipped' => 0];

        foreach ($circulars->sortByDesc('vacancies') as $circular) {
            $deadline = $circular['apply_until']->format('j M, g:i A');

            // Closed before anyone could read the page.
            if ($circular['apply_until']->startOfDay()->lte($today)) {
                $counts['skipped']++;
                $rows[] = ['closes today', $circular['org'], $circular['vacancies'], $deadline, ''];

                continue;
            }

            if ($circular['org_bn'] === null) {
                $unknown[$circular['short']] = $circular['org'];
            }

            // The same circular: same application portal (http/https and a trailing slash do not matter) and the same
            // opening date, whoever added it and however the organisation was written.
            $portal = $this->portalKey($circular['site']);
            $existing = Notice::query()
                ->whereNotNull('apply_url')
                ->whereDate('apply_from', $circular['apply_from']->toDateString())
                ->get()
                ->first(fn (Notice $notice): bool => $this->portalKey((string) $notice->apply_url) === $portal);

            if ($existing) {
                if ($existing->apply_until?->toDateString() !== $circular['apply_until']->toDateString()) {
                    $counts['updated']++;
                    $rows[] = ['deadline changed', $circular['org'], $circular['vacancies'], $deadline, $existing->slug];
                    if (! $this->option('dry-run')) {
                        $existing->applyUpdate(['apply_until' => $circular['apply_until']->toDateString(), 'status' => 'open']);
                    }
                } else {
                    $counts['same']++;
                }

                continue;
            }

            $counts['new']++;
            if ($this->option('dry-run')) {
                $rows[] = ['new', ($circular['high_demand'] ? '★ ' : '').$circular['org'], $circular['vacancies'], $deadline, '(not saved)'];

                continue;
            }

            $notice = $this->create($circular, $teletalk->portal($circular['site']));
            $rows[] = [$notice->is_published ? 'NEW, published' : 'NEW draft', ($circular['high_demand'] ? '★ ' : '').$circular['org'], $circular['vacancies'], $deadline, $notice->slug];
        }

        $this->table(['Result', 'Organisation', 'Vacancies', 'Deadline', 'Slug'], $rows);
        $this->info("{$circulars->count()} open circulars on Teletalk: {$counts['new']} new, {$counts['updated']} deadline updates, {$counts['same']} already on the site, {$counts['skipped']} closing today.");

        if ($unknown !== []) {
            $this->warn('No Bangla name yet (add to config/notice_orgs.php for better titles): '.collect($unknown)->map(fn (string $org, string $short): string => "{$short} = {$org}")->join('; '));
        }

        if ($this->option('dry-run')) {
            $this->comment('Dry run: nothing was saved.');
        }

        return self::SUCCESS;
    }

    /**
     * "https://BEPZA.teletalk.com.bd/" and "http://bepza.teletalk.com.bd" are the same portal.
     */
    private function portalKey(string $url): string
    {
        return rtrim(Str::lower((string) preg_replace('#^https?://(www\.)?#i', '', trim($url))), '/');
    }

    /**
     * @param  array<string, mixed>  $circular
     * @param  array{ref: ?string, dated: ?string, pdf: ?string}  $portal
     */
    private function create(array $circular, array $portal): Notice
    {
        $posts = $circular['posts'];
        $count = count($posts);
        $vacancies = $circular['vacancies'];
        $from = $circular['apply_from'];
        $until = $circular['apply_until'];
        $orgBn = $circular['org_bn'] ?? $circular['org'];
        $names = collect($posts)->pluck('name')->take(3)->join(', ').($count > 3 ? ' and more' : '');
        $postWord = $count === 1 ? 'post' : 'posts';
        $time = fn (CarbonImmutable $d): string => ($d->hour >= 12 ? 'বিকেল ' : 'সকাল ').Bangla::digits($d->format('g:i'));

        $notice = new Notice([
            'org' => $circular['org'],
            'org_bn' => $circular['org_bn'],
            'title' => "{$vacancies} vacancies in {$count} {$postWord}",
            'title_bn' => Bangla::digits($count).'টি পদে '.Bangla::digits($vacancies).' জন নিয়োগ',
            'type' => 'circular',
            'category' => $circular['category'],
            'status' => 'open',
            'posts' => $posts,
            'vacancies' => (string) $vacancies,
            'apply_from' => $from->toDateString(),
            'apply_until' => $until->toDateString(),
            'url' => $portal['pdf'] && strlen($portal['pdf']) <= 255 ? $portal['pdf'] : $circular['site'],
            'apply_url' => $circular['site'],
            'how_to_apply' => implode("\n", [
                "Open the official portal {$circular['site']} and choose the post.",
                'Fill in the online form and upload a recent photo and your signature in the sizes the form asks for.',
                "Download the Applicant's Copy with your User ID.",
                'Pay the application fee from a Teletalk prepaid number by SMS within the time given in the circular; the application is complete only after payment.',
                'Applications close on '.$until->format('j F Y, g:i A').' (Bangladesh time).',
            ]),
            'summary' => Str::squish("{$circular['org']} has published a recruitment circular for {$vacancies} vacancies in {$count} {$postWord} ({$names}).".
                ' Online applications run from '.$from->format('j F').' to '.$until->format('j F Y, g:i A').' through Teletalk.'.
                ($portal['ref'] ? " Circular reference: {$portal['ref']}".($portal['dated'] ? ", dated {$portal['dated']}" : '').'.' : '').
                ' Check the official circular for eligibility, age limit and fee before applying.'),
            'summary_bn' => "{$orgBn} ".Bangla::digits($count).'টি পদে মোট '.Bangla::digits($vacancies).' জন নিয়োগ দেবে। টেলিটকের মাধ্যমে অনলাইনে আবেদন করা যাবে '.
                Bangla::date($from).' থেকে '.Bangla::date($until).' '.$time($until).'টা পর্যন্ত। আবেদনের আগে মূল বিজ্ঞপ্তিতে যোগ্যতা, বয়সসীমা ও ফি দেখে নিন।',
        ]);

        $notice->forceFill([
            'is_published' => (bool) $this->option('publish'),
            'published_on' => now()->toDateString(),
            'verified_on' => now()->toDateString(),
        ])->save();

        return $notice;
    }
}
