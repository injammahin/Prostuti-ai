<?php

namespace App\Observers;

use App\Models\CurrentAffair;
use App\Models\Notice;
use App\Models\Post;
use App\Services\IndexNow;

/**
 * Tells IndexNow search engines about a page as soon as it is published, edited, unpublished or deleted.
 * Drafts are never sent: an unapproved notice stays unknown to search engines.
 */
class IndexNowObserver
{
    public function saved(Notice|Post|CurrentAffair $model): void
    {
        if (! $model->wasRecentlyCreated && ! $model->wasChanged()) {
            return;
        }

        $paths = [];

        if ($this->isPublic($model) || $this->wasPublic($model)) {
            $paths[] = $model->path();
        }

        // A published page that got a new address: its old address is gone now.
        if ($this->wasPublic($model) && $model->wasChanged('slug') && filled($model->getOriginal('slug'))) {
            $paths[] = (clone $model)->setAttribute('slug', $model->getOriginal('slug'))->path();
        }

        IndexNow::later($paths);
    }

    public function deleted(Notice|Post|CurrentAffair $model): void
    {
        if ($this->wasPublic($model)) {
            IndexNow::later([$model->path()]);
        }
    }

    /** The same rules as each model's published() scope. */
    private function isPublic(Notice|Post|CurrentAffair $model): bool
    {
        return match (true) {
            $model instanceof Notice => $model->is_published && $model->published_on !== null && $model->published_on->lte(today()),
            $model instanceof Post => $model->is_published && $model->published_at !== null && $model->published_at->lte(now()),
            default => (bool) $model->is_published,
        };
    }

    private function wasPublic(Notice|Post|CurrentAffair $model): bool
    {
        return ! $model->wasRecentlyCreated && (bool) $model->getOriginal('is_published');
    }
}
