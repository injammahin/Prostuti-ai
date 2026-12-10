<?php

namespace App\Models;

use App\Jobs\SendPushMessage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One push notification and how it did: sent, failed (browser gone) and opened.
 */
#[Fillable(['title', 'body', 'url', 'topics', 'automatic', 'source_type', 'source_id', 'sent', 'failed', 'clicks', 'sent_at', 'created_by'])]
class PushMessage extends Model
{
    /**
     * The notification for a newly published notice, to the browsers following its exam group (and "results" for a
     * result). Nothing when one was already sent for it.
     */
    public static function forNotice(Notice $notice): ?self
    {
        if (self::query()->where('source_type', 'notice')->where('source_id', $notice->id)->exists()) {
            return null;
        }

        $topics = [in_array($notice->category, ['govt', 'autonomous', 'others'], true) || blank($notice->category) ? 'govt' : $notice->category];

        if ($notice->type === 'result') {
            $topics[] = 'results';
        }

        return self::query()->create([
            'title' => Str::limit('নতুন: '.($notice->title_bn ?: $notice->title), 120),
            'body' => Str::limit((string) ($notice->summary_bn ?: $notice->summary ?: $notice->org_bn ?: $notice->org), 180),
            'url' => "/notices/{$notice->slug}",
            'topics' => array_values(array_unique($topics)),
            'automatic' => true,
            'source_type' => 'notice',
            'source_id' => $notice->id,
        ]);
    }

    /** Sends it right after the current page has answered (the server has no queue worker). */
    public function sendAfterResponse(): void
    {
        SendPushMessage::dispatch($this->id)->afterResponse();
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => '/icon-192.png',
            'badge' => '/favicon-96.png',
            'tag' => "bd3schools-{$this->id}",
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'topics' => 'array',
            'automatic' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }
}
