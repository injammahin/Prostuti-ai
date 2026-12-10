<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Published posts that still show "[যাচাই করুন]" placeholders. They go back to drafts until the facts are filled in
     * (the 41st–50th preliminary posts also repeat the /bcs paper pages, which their addresses now redirect to).
     */
    private const PLACEHOLDER_POSTS = [
        '50th-bcs-final-result', '50th-bcs-cadre-wise-result-cut-marks', '50th-bcs-non-cadre-recruitment', '52nd-bcs-circular',
        '52nd-bcs-age-limit-eligibility', 'bcs-application-process-teletalk', '9th-ntrca-teacher-registration-exam',
        'primary-assistant-teacher-recruitment', 'nsi-recruitment-preparation', 'petrobangla-recruitment-preparation',
        'special-bcs-health-preparation', 'university-admission-test-dates-2026-27', 'du-admission-unit-wise-preparation',
        'gst-cluster-admission-guide', 'university-minimum-gpa-requirements', 'important-events-2026-top-questions',
        'government-holiday-list-2027', 'national-pay-scale-grade-wise-salary', 'bcs-topic-frequency-analysis',
        'bcs-applicants-vs-posts-trend', '41th-bcs-preliminary-question-solution', '42th-bcs-preliminary-question-solution',
        '43th-bcs-preliminary-question-solution', '44th-bcs-preliminary-question-solution', '45th-bcs-preliminary-question-solution',
        '46th-bcs-preliminary-question-solution', '47th-bcs-preliminary-question-solution', '48th-bcs-preliminary-question-solution',
        '49th-bcs-preliminary-question-solution', '50th-bcs-preliminary-question-solution',
    ];

    /**
     * Typos and factual slips found by the site audit (10 Dec 2026): text => correction.
     */
    private const QUESTION_FIXES = [
        'Travels into Several Remote Places in the World' => 'Travels into Several Remote Nations of the World',
        'A Journey to Stella' => 'A Journal to Stella',
        '- কজী নজরুল' => '- কাজী নজরুল',
        'গ্রামীণ জীভনের' => 'গ্রামীণ জীবনের',
        'Neither pre-scriptively' => 'Neither prescriptively',
        "'Redimentary' শব্দের" => "'Rudimentary' শব্দের",
        'Prove News Agency (PNA)' => 'Probe News Agency (PNA)',
        'নোবেল পুরকার' => 'নোবেল পুরস্কার',
    ];

    /**
     * The guessing maths in the negative-marking post (+1 right, −0.50 wrong): guessing breaks even at a 1/3 hit rate.
     */
    private const NEGATIVE_MARKING_FIXES = [
        'গড়ে লাভ খুব সামান্য, তাই নিজের অনুশীলনের ফল দেখে ঠিক করুন।' => 'গড়ে লাভ-ক্ষতি ঠিক শূন্য (১/৩ × ১ − ২/৩ × ০.৫০ = ০)। তাই এখানে আন্দাজে লাভ নেই, শুধু ঝুঁকি বাড়ে।',
        'চারটির মধ্যে অন্ধ আন্দাজে গড়ে লাভ হয় না, বরং ঝুঁকি থাকে।' => 'চারটির মধ্যে অন্ধ আন্দাজে গড়ে প্রতি প্রশ্নে ০.১২৫ নম্বর কমে (১/৪ × ১ − ৩/৪ × ০.৫০)।',
        'হার অর্ধেকের বেশি হলে ভালো, কম হলে আন্দাজ কমান।' => 'হার এক-তৃতীয়াংশের (প্রায় ৩৩%) বেশি হলে আন্দাজে গড়ে লাভ হয়, কম হলে আন্দাজ কমান।',
    ];

    public function up(): void
    {
        $post = DB::table('posts')->where('slug', 'bcs-negative-marking-strategy')->first(['id', 'body']);

        if ($post) {
            DB::table('posts')->where('id', $post->id)->update(['body' => strtr((string) $post->body, self::NEGATIVE_MARKING_FIXES), 'updated_at' => now()]);
        }

        DB::table('posts')->whereIn('slug', self::PLACEHOLDER_POSTS)->where('body', 'like', '%যাচাই করুন]%')->update(['is_published' => false]);
        DB::table('posts')->whereIn('slug', array_filter(self::PLACEHOLDER_POSTS, fn (string $slug): bool => str_contains($slug, '-preliminary-')))->update(['is_published' => false]);
        DB::table('posts')->where('author', 'like', '%DreamPrep%')->update(['author' => 'Mahin Nur']);

        foreach (self::QUESTION_FIXES as $wrong => $right) {
            DB::table('questions')->where('explanation', 'like', '%'.$wrong.'%')->update(['explanation' => DB::raw('REPLACE(explanation, '.DB::getPdo()->quote($wrong).', '.DB::getPdo()->quote($right).')')]);
        }

        foreach (['answer', 'detail'] as $column) {
            DB::table('current_affairs')->where($column, 'like', '%১৯ কোটি ৪০ লাখ%')->update([$column => DB::raw("REPLACE({$column}, '১৯ কোটি ৪০ লাখ', '১৯ কোটি ৪ লাখ')")]);
        }

        foreach (['title', 'meta_title', 'meta_description'] as $column) {
            if (Schema::hasColumn('notices', $column)) {
                DB::table('notices')->where($column, 'like', '%: 1 Posts%')->update([$column => DB::raw("REPLACE({$column}, ': 1 Posts', ': 1 Post')")]);
            }
        }

        PageShell::refresh();
    }

    /**
     * Content corrections are not undone.
     */
    public function down(): void {}
};
