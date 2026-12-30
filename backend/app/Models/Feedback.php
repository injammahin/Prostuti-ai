<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kind', 'rating', 'helpful', 'category', 'message', 'email', 'display_name', 'context', 'path', 'device', 'visitor_id', 'user_id', 'status', 'featured'])]
class Feedback extends Model
{
    protected $table = 'feedback';

    /** Where the feedback came from. */
    public const KINDS = [
        'site' => 'Site review (popup)',
        'page' => 'Was this page helpful?',
        'feedback' => 'Feedback button',
        'exam' => 'Rating after an exam',
        'pro' => 'Pro review (from a Pro user)',
    ];

    public const CATEGORIES = [
        'bug' => 'Bug / not working',
        'wrong' => 'Wrong information',
        'suggestion' => 'Suggestion',
        'praise' => 'Praise',
    ];

    public const STATUSES = ['new' => 'New', 'seen' => 'Seen', 'done' => 'Fixed / answered'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'helpful' => 'boolean', 'featured' => 'boolean'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
