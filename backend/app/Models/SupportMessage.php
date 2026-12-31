<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message in a live support chat, from the student or from the admin.
 */
class SupportMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['from_admin' => 'boolean', 'read_at' => 'datetime'];
    }

    public function chat(): BelongsTo
    {
        return $this->belongsTo(SupportChat::class, 'support_chat_id');
    }

    /** @return array{id: int, from_admin: bool, body: string, at: string, read: bool} */
    public function toChatArray(): array
    {
        return [
            'id' => $this->id,
            'from_admin' => $this->from_admin,
            'body' => $this->body,
            'at' => $this->created_at->toIso8601String(),
            'read' => $this->read_at !== null,
        ];
    }
}
