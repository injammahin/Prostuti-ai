<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'description', 'exam_slug', 'target_path', 'require_login', 'is_active', 'clicks'])]
class ShareLink extends Model
{
    protected function casts(): array
    {
        return [
            'require_login' => 'boolean',
            'is_active' => 'boolean',
            'clicks' => 'integer',
        ];
    }

    public function shareUrl(): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        return "{$base}/go/{$this->slug}";
    }
}
