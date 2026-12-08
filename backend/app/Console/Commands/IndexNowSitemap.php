<?php

namespace App\Console\Commands;

use App\Http\Controllers\SitemapController;
use App\Services\IndexNow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('indexnow:sitemap {--days= : Only pages that changed in the last N days} {--dry-run : Count the pages without sending them}')]
#[Description('Send the sitemap\'s pages to IndexNow (Bing, Yandex and others)')]
class IndexNowSitemap extends Command
{
    public function handle(SitemapController $sitemap): int
    {
        if (! IndexNow::enabled() && ! $this->option('dry-run')) {
            $this->warn('INDEXNOW_KEY is not set, so nothing was sent.');

            return self::SUCCESS;
        }

        $since = filled($this->option('days')) ? now()->subDays((int) $this->option('days')) : null;

        $paths = collect(SitemapController::SECTIONS)
            ->flatMap(fn (string $section) => $sitemap->urls($section))
            // A page whose change date is unknown is only sent in a full run.
            ->filter(fn (?Carbon $changed): bool => $since === null || ($changed !== null && $changed->gte($since)))
            ->keys();

        $this->info("{$paths->count()} pages".($since ? " changed since {$since->toDateString()}" : ''));

        if ($paths->isEmpty() || $this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (IndexNow::submit($paths)) {
            $this->info('Sent to IndexNow.');

            return self::SUCCESS;
        }

        $this->error('IndexNow refused some pages: see storage/logs/laravel.log');

        return self::FAILURE;
    }
}
