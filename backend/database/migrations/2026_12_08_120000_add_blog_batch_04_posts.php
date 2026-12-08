<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Blog batch 4 (8 Dec 2026), stored in seeders/data/posts.json (bodies drafted in seeders/data/posts-batch-04):
     * 42 published Bengali guides on job exam preparation, admission question solutions and GK, each with a
     * WebP cover in frontend/public/covers/blog.
     */
    private const SLUGS = [
        '49th-50th-bcs-question-trend-analysis',
        'acc-dudok-exam-preparation-2026',
        'agri-cluster-admission-question-solution',
        'army-sainik-exam-preparation-2026',
        'bangla-literature-writers-works-list',
        'bangladesh-bank-officer-exam-preparation-2026',
        'bangladesh-constitution-important-articles',
        'bcs-age-limit-calculation-rules',
        'bcs-medical-science-preparation-special-bcs',
        'bcs-preliminary-most-repeated-questions',
        'combined-bank-officer-general-result-next-steps',
        'computer-ict-mcq-for-job-exams',
        'data-entry-control-operator-exam-question',
        'fifa-world-cup-2026-gk-questions',
        'free-govt-job-preparation-online',
        'govt-job-application-rejected-reasons',
        'govt-job-police-verification-process',
        'govt-job-quota-system-2026',
        'gst-admission-previous-question-solution',
        'health-engineering-department-exam-question',
        'hsc-pass-govt-jobs-list',
        'important-days-list-2027-national-international',
        'jnu-admission-previous-question-solution',
        'liberation-war-gk-questions',
        'low-gpa-university-admission-options',
        'martyred-intellectuals-day-14-december-gk',
        'medical-admission-last-10-days-suggestion',
        'national-university-honours-admission-2026-27',
        'nobel-prize-2026-gk',
        'nsi-exam-preparation-guide-2026',
        'ntrca-preliminary-suggestion-2026',
        'office-assistant-computer-typist-exam-question',
        'office-support-staff-exam-question-solution',
        'police-si-exam-preparation-guide-2026',
        'post-office-job-exam-question-solution',
        'primary-teacher-exam-english-preparation',
        'primary-teacher-exam-math-preparation',
        'primary-teacher-model-question-2026',
        'ssc-2027-study-routine-3-months',
        'ssc-pass-govt-jobs-list',
        'teletalk-photo-signature-size-resize',
        'victory-day-16-december-gk',
    ];

    /**
     * Add the new posts. Every post already on the site (and any of these already added) is left as it is.
     */
    public function up(): void
    {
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
