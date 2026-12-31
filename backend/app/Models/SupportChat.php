<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One live support conversation with a Pro student: waiting (in the queue) → active (the admin accepted) → closed.
 */
class SupportChat extends Model
{
    public const WAITING = 'waiting';

    public const ACTIVE = 'active';

    public const CLOSED = 'closed';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'started_by_admin' => 'boolean',
            'accepted_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class);
    }

    /** @param  Builder<SupportChat>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [self::WAITING, self::ACTIVE]);
    }

    public function isOpen(): bool
    {
        return $this->status !== self::CLOSED;
    }

    /** Place in the queue (1 = next) while waiting; null once accepted or closed. */
    public function queuePosition(): ?int
    {
        if ($this->status !== self::WAITING) {
            return null;
        }

        return static::query()->where('status', self::WAITING)->where('id', '<=', $this->id)->count();
    }
}
