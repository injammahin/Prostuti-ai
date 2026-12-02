<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 3 (2 Dec 2026), stored in seeders/data/posts.json: 5 finished guides go live, and 17 posts that still
     * need official figures or question papers are saved as drafts, to be completed and published in the admin panel.
     */
    private const SLUGS = [
        '46th-bcs-joining-documents-checklist',
        'computer-typing-test-speed-preparation',
        '3rd-4th-class-job-viva-questions',
        'bcs-cadre-choice-guide',
        '52nd-bcs-circular-preparation-plan',
        'new-pay-scale-2026-grade-wise-salary',
        'bcs-cadre-salary-2026',
        'combined-9-bank-senior-officer-question-solution-2026',
        'bangladesh-bank-ad-question-solution',
        'govt-bank-previous-question-solution',
        'bank-job-salary-govt-vs-private-2026',
        'primary-assistant-teacher-question-solution-2026',
        'ntrca-question-solution-all',
        'primary-teacher-salary-new-pay-scale-2026',
        'dc-office-job-question-solution',
        'taxes-zone-job-exam-question-syllabus',
        'police-constable-trc-written-exam-preparation-2026',
        'bangladesh-cabinet-list-2026',
        'current-affairs-december-2026',
        'government-holiday-list-2027-calendar',
        'budget-2026-27-important-facts-for-job-exam',
        'bangladesh-economic-review-2026-key-statistics',
    ];

    /**
     * Add the new posts. Every post already on the site (and any of these already added) is left exactly as it is.
     */
    public function up(): void
    {
        // Content, not structure: test databases start empty.
        if (app()->runningUnitTests()) {
            return;
        }

        $posts = collect(json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true, flags: JSON_THROW_ON_ERROR))
            ->whereIn('slug', self::SLUGS);
        $existing = DB::table('posts')->whereIn('slug', self::SLUGS)->pluck('slug')->all();
        $now = now();

        foreach ($posts as $post) {
            if (in_array($post['slug'], $existing, true)) {
                continue;
            }

            $isPublished = (bool) ($post['is_published'] ?? true);

            DB::table('posts')->insert([
                'slug' => $post['slug'],
                'title' => $post['title'],
                'category' => $post['category'],
                'lang' => $post['lang'],
                'excerpt' => $post['excerpt'],
                'body' => $post['body'],
                'cover_image' => $post['cover_image'],
                'author' => $post['author'],
                'tags' => json_encode($post['tags'], JSON_UNESCAPED_UNICODE),
                'meta_title' => $post['meta_title'],
                'meta_description' => $post['meta_description'],
                'is_featured' => false,
                'is_published' => $isPublished,
                'published_at' => $isPublished ? Carbon::parse($post['published_at'])->utc()->toDateTimeString() : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        PageShell::refresh();
    }

    /**
     * Remove only these posts.
     */
    public function down(): void
    {
        DB::table('posts')->whereIn('slug', self::SLUGS)->delete();
    }
};
