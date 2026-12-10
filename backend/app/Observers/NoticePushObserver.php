<?php

namespace App\Observers;

use App\Models\Notice;
use App\Models\PushMessage;

/**
 * A notice going on the website (published, with today's or an earlier date) notifies the browsers that follow its
 * exam group, once per notice.
 */
class NoticePushObserver
{
    public function saved(Notice $notice): void
    {
        $justPublished = $notice->wasRecentlyCreated ? $notice->is_published : $notice->wasChanged('is_published') && $notice->is_published;

        if (! $justPublished || $notice->published_on?->isFuture() || $notice->published_on?->lt(today()->subDays(2))) {
            return;
        }

        PushMessage::forNotice($notice)?->sendAfterResponse();
    }
}
