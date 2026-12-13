<?php

namespace App\Models;

use Database\Factories\SubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A guest who gave their email for notices and important updates (the box at the bottom of public pages).
 */
#[Fillable(['email', 'exam', 'source', 'visitor_id', 'emails_unsubscribed_at'])]
class Subscriber extends Model
{
    /** @use HasFactory<SubscriberFactory> */
    use HasFactory;

    /** The exams a guest can pick, so emails and sponsors can be matched to them. */
    public const EXAMS = [
        'bcs' => 'BCS',
        'bank' => 'Bank jobs',
        'primary' => 'Primary teacher',
        'ntrca' => 'NTRCA',
        'admission' => 'University admission',
        'other' => 'Other govt jobs',
    ];

    /** Subscribers have no name; campaign emails greet them as a student. */
    public ?string $name = null;

    protected function casts(): array
    {
        return ['emails_unsubscribed_at' => 'datetime'];
    }
}
