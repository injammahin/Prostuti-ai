<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser (guest or student) that allowed push notifications, with the topics it chose.
 */
#[Fillable(['endpoint_hash', 'endpoint', 'public_key', 'auth_token', 'content_encoding', 'topics', 'user_id', 'device', 'sent_on', 'sent_that_day'])]
class PushSubscription extends Model
{
    /**
     * What a visitor can follow: key => [English, Bangla].
     *
     * @var array<string, array{string, string}>
     */
    public const TOPICS = [
        'bcs' => ['BCS', 'বিসিএস'],
        'bank' => ['Bank jobs', 'ব্যাংক চাকরি'],
        'primary' => ['Primary teacher', 'প্রাথমিক শিক্ষক'],
        'ntrca' => ['NTRCA', 'এনটিআরসিএ'],
        'govt' => ['Other govt jobs', 'অন্যান্য সরকারি চাকরি'],
        'admission' => ['University admission', 'বিশ্ববিদ্যালয় ভর্তি'],
        'results' => ['Results', 'ফলাফল'],
        'daily' => ['Daily quiz', 'প্রতিদিনের কুইজ'],
        'live' => ['Live exams', 'লাইভ পরীক্ষা'],
    ];

    /** Automatic notifications one browser gets in a day at most; the admin's own messages always go out. */
    public const DAILY_LIMIT = 3;

    public static function hashOf(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    /**
     * Browsers following any of these topics ("all": every browser).
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $topics
     */
    public function scopeFollowing(Builder $query, array $topics): void
    {
        if (in_array('all', $topics, true)) {
            return;
        }

        $query->where(function (Builder $query) use ($topics): void {
            foreach ($topics as $topic) {
                $query->orWhereJsonContains('topics', $topic);
            }
        });
    }

    public function reachedDailyLimit(): bool
    {
        return $this->sent_on?->isToday() && $this->sent_that_day >= self::DAILY_LIMIT;
    }

    public function countSent(): void
    {
        $this->forceFill([
            'sent_that_day' => $this->sent_on?->isToday() ? $this->sent_that_day + 1 : 1,
            'sent_on' => today(),
        ])->saveQuietly();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'topics' => 'array',
            'sent_on' => 'date',
        ];
    }
}
