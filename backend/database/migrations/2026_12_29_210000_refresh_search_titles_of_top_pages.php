<?php

use App\Models\Notice;
use App\Models\Post;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;

/**
 * Search Console showed many impressions but few clicks on these pages: their titles still said the
 * 52nd BCS circular was "expected", or did not start with what people search. New titles and descriptions.
 */
return new class extends Migration
{
    /** slug => [title shown on the page (null keeps it), title in Google, description in Google] */
    private const POSTS = [
        '52nd-bcs-circular-preparation-plan' => [
            '৫২তম বিসিএস বিজ্ঞপ্তি প্রকাশিত: ৭০০ পদ, আবেদন ও প্রস্তুতি পরিকল্পনা',
            '৫২তম বিসিএস বিজ্ঞপ্তি প্রকাশিত: ৭০০ পদ, আবেদন ও প্রস্তুতি পরিকল্পনা',
            '৫২তম বিশেষ বিসিএসের বিজ্ঞপ্তি ২৯ ডিসেম্বর প্রকাশিত: প্রশাসনে ৪০০ ও পুলিশে ৩০০ পদ। আবেদন ১০–৩১ জানুয়ারি। প্রিলির মানবণ্টন ও প্রস্তুতির পরিকল্পনা দেখুন।',
        ],
        '52nd-bcs-circular' => [
            '৫২তম বিসিএস সার্কুলার ২০২৬ প্রকাশিত: ৭০০ পদ, আবেদনের তারিখ ও যোগ্যতা',
            '৫২তম বিসিএস সার্কুলার ২০২৬ প্রকাশিত: ৭০০ পদ, আবেদনের তারিখ ও যোগ্যতা',
            '৫২তম বিসিএস সার্কুলার প্রকাশিত হয়েছে ২৯ ডিসেম্বর ২০২৬। প্রশাসন ও পুলিশ ক্যাডারে ৭০০ পদ, আবেদন ১০ জানুয়ারি থেকে, ফি ২০৫ টাকা, বয়স ২১–৩২ বছর।',
        ],
        '52nd-bcs-age-limit-eligibility' => [
            null,
            '৫২তম বিসিএস বয়সসীমা: ২১–৩২ বছর, কোন তারিখ ধরে গণনা ও যোগ্যতা',
            '৫২তম বিশেষ বিসিএসে বয়স ১ ডিসেম্বর ২০২৬ তারিখে ২১–৩২ বছর হতে হবে। কোন ডিগ্রি লাগে, তৃতীয় বিভাগ থাকলে কী হয় ও বয়স গণনার নিয়ম জানুন।',
        ],
        'nsi-exam-preparation-guide-2026' => [
            null,
            'NSI Syllabus 2026 ও প্রস্তুতি: মানবণ্টন, ৪৫ দিনের রুটিন ও ভাইভা',
            null,
        ],
        'bangladesh-economic-review-2026-key-statistics' => [
            null,
            'বাংলাদেশ অর্থনৈতিক সমীক্ষা ২০২৬: গুরুত্বপূর্ণ তথ্য ও পরিসংখ্যান',
            null,
        ],
        'bcs-book-list' => [
            null,
            'বিসিএস বই তালিকা ২০২৬: প্রিলি ও লিখিতের বিষয়ভিত্তিক সেরা বই',
            null,
        ],
        'bcs-age-limit-calculation-rules' => [
            null,
            'বিসিএস বয়স হিসাব: কোন তারিখ ধরে গণনা, নিয়ম ও সাধারণ ভুল',
            null,
        ],
        'govt-job-medical-test-joining-process' => [
            null,
            'সরকারি চাকরির মেডিকেল টেস্ট ও পুলিশ ভেরিফিকেশন: কী লাগে, কীভাবে হয়',
            null,
        ],
        'english-preposition-rules-appropriate-preposition-job-exam' => [
            null,
            'Appropriate Preposition তালিকা ও নিয়ম (বাংলায়): চাকরির পরীক্ষার জন্য',
            null,
        ],
        'acc-dudok-exam-preparation-2026' => [
            null,
            'দুদক নিয়োগ পরীক্ষার প্রশ্ন ও প্রস্তুতি ২০২৬: ১৫৯ পদের সিলেবাস',
            null,
        ],
        'bangla-karok-bibhakti-rules-job-exam' => [
            null,
            'কারক ও বিভক্তি নির্ণয়ের সহজ নিয়ম: উদাহরণসহ (বিসিএস ও চাকরি)',
            null,
        ],
    ];

    public function up(): void
    {
        foreach (self::POSTS as $slug => [$title, $metaTitle, $description]) {
            $post = Post::query()->where('slug', $slug)->first();
            if (! $post) {
                continue;
            }
            $post->forceFill(array_filter([
                'title' => $title,
                'meta_title' => $metaTitle,
                'meta_description' => $description,
            ]))->saveQuietly();
        }

        Notice::query()->where('slug', '52nd-bcs-circular-status')->first()?->forceFill([
            'title' => '52nd BCS circular published: 700 posts, apply from 10 January 2027',
            'title_bn' => '৫২তম বিসিএস বিজ্ঞপ্তি প্রকাশিত: ৭০০ পদ, আবেদন ১০ জানুয়ারি থেকে',
            'summary' => 'BPSC published the 52nd (special) BCS circular on 29 December 2026: 700 posts, 400 in the administration cadre and 300 in the police cadre (the number may change). Apply online at bpsc.teletalk.com.bd from 10 January 2027 (10 am) to 31 January 2027 (6 pm); the fee of Tk 205 (Tk 55 for ethnic minority, disabled and third-gender candidates) must be paid by 3 February 2027. Age 21–32 years on 1 December 2026. Source: bpsc.gov.bd.',
            'summary_bn' => 'বিপিএসসি ২৯ ডিসেম্বর ২০২৬ ৫২তম (বিশেষ) বিসিএসের বিজ্ঞপ্তি প্রকাশ করেছে: মোট ৭০০ পদ, প্রশাসন ক্যাডারে ৪০০ ও পুলিশ ক্যাডারে ৩০০ (পদসংখ্যা বাড়তে বা কমতে পারে)। আবেদন bpsc.teletalk.com.bd-এ ১০ জানুয়ারি ২০২৭ সকাল ১০টা থেকে ৩১ জানুয়ারি সন্ধ্যা ৬টা পর্যন্ত; ফি ২০৫ টাকা (ক্ষুদ্র নৃগোষ্ঠী, প্রতিবন্ধী ও তৃতীয় লিঙ্গের প্রার্থীদের ৫৫ টাকা), জমা দিতে হবে ৩ ফেব্রুয়ারির মধ্যে। বয়স ১ ডিসেম্বর ২০২৬ তারিখে ২১–৩২ বছর। সূত্র: bpsc.gov.bd।',
            'meta_description' => '৫২তম বিসিএস বিজ্ঞপ্তি প্রকাশিত: ৭০০ পদ (প্রশাসন ৪০০, পুলিশ ৩০০)। আবেদন ১০–৩১ জানুয়ারি ২০২৭, ফি ২০৫ টাকা, বয়স ২১–৩২ বছর।',
            'published_on' => '2026-12-29',
            'apply_from' => '2027-01-10',
            'apply_until' => '2027-01-31',
        ])->saveQuietly();

        if (! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    public function down(): void {}
};
