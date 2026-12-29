<?php

use App\Models\Post;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;

/**
 * The 52nd BCS syllabus title was over the 70 characters a search title may have, so it ended "ভাইভা…"
 * without the 100 marks. A shorter one that fits whole.
 */
return new class extends Migration
{
    public function up(): void
    {
        Post::query()->where('slug', '52nd-bcs-syllabus')->first()?->forceFill([
            'meta_title' => '৫২তম বিসিএস সিলেবাস ২০২৬ আপডেট: MCQ ১৫০, বুদ্ধিমত্তা ৫০, ভাইভা ১০০',
        ])->saveQuietly();

        if (! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    public function down(): void {}
};
