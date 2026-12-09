<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One search typed into a search box on the website (guest or signed in).
 */
#[Fillable(['query', 'normalized', 'source', 'results', 'visitor_id', 'user_id', 'path'])]
class SearchLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Where the search box is.
     *
     * @var array<string, string>
     */
    public const SOURCES = [
        'app' => 'Top search bar (app)',
        'questions' => 'Question search',
        'question-bank' => 'Question bank',
        'papers' => 'Previous papers',
        'topics' => 'Topic map',
        'notices' => 'Notices',
        'blog' => 'Blog',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function normalize(string $query): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $query)));
    }
}
