<?php

use App\Models\Post;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;

/**
 * 52nd BCS Target now opens only the first topic of each subject for free, so the Pro boxes in blog posts say so.
 */
return new class extends Migration
{
    private const OLD = 'প্রতিটি বিষয়ের প্রথম ৩টি টপিক সবার জন্য ফ্রি।';

    private const NEW = 'প্রতিটি বিষয়ের প্রথম টপিক সবার জন্য ফ্রি।';

    public function up(): void
    {
        Post::query()->where('body', 'like', '%'.self::OLD.'%')->each(function (Post $post): void {
            $post->forceFill(['body' => str_replace(self::OLD, self::NEW, (string) $post->body)])->saveQuietly();
        });

        if (! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    public function down(): void {}
};
