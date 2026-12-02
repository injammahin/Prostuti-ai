<?php

namespace App\Console\Commands;

use App\Models\Notice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Publishes approved drafts, dated today; with --unpublish, takes notices off the website again (they become drafts).
 */
#[Signature('notices:publish {slugs* : Slugs of the notices} {--unpublish : Take these notices off the website (back to drafts)}')]
#[Description('Publish draft notices by slug, or unpublish them')]
class PublishNotices extends Command
{
    public function handle(): int
    {
        $failed = false;
        $unpublish = (bool) $this->option('unpublish');

        foreach ((array) $this->argument('slugs') as $slug) {
            $notice = Notice::query()->firstWhere('slug', $slug);

            if (! $notice) {
                $this->error("Not found: {$slug}");
                $failed = true;

                continue;
            }

            if ($unpublish) {
                $notice->forceFill(['is_published' => false])->save();
                $this->line("Unpublished (now a draft): {$notice->slug}");

                continue;
            }

            $notice->forceFill(['is_published' => true, 'published_on' => $notice->is_published ? $notice->published_on : today()])->save();
            $this->line("Published: {$notice->slug}");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
