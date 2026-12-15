<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SLUG = 'nsi-exam-preparation-guide-2026';

    /**
     * The post competed with /exams/nsi in search results: it is now only about preparation, that page about the
     * circular and syllabus. Column => [old text, new text]; a text changed in the admin panel since then is kept.
     */
    private const TEXTS = [
        'title' => ['এনএসআই নিয়োগ পরীক্ষার প্রস্তুতি ২০২৬: ফিল্ড অফিসার, সহকারী পরিচালকসহ সব পদের সিলেবাস ও কৌশল', 'এনএসআই পরীক্ষার প্রস্তুতি ২০২৬: ৪৫ দিনের পরিকল্পনা, বিষয়ভিত্তিক কৌশল ও ভাইভা'],
        'meta_title' => ['NSI পরীক্ষার প্রস্তুতি ২০২৬ | এনএসআই সিলেবাস ও প্রশ্ন', 'NSI প্রস্তুতি ২০২৬: ৪৫ দিনের রুটিন, বিষয়ভিত্তিক কৌশল ও ভাইভা'],
        'meta_description' => ['৭৪৬ পদের এনএসআই নিয়োগ ২০২৬-এর পদভিত্তিক সিলেবাস, প্রশ্নের ধরন ও ৪৫ দিনের প্রস্তুতি পরিকল্পনা।', 'এনএসআই পরীক্ষার প্রস্তুতি কীভাবে নেবেন: ৪৫ দিনের রুটিন, সহকারী পরিচালক, ফিল্ড অফিসার ও ফিল্ড স্টাফ পদের আলাদা কৌশল, বিগত প্রশ্ন ও ভাইভার পরামর্শ।'],
        'excerpt' => ['৭৪৬ পদের এনএসআই নিয়োগ ২০২৬-এর পদভিত্তিক সিলেবাস, প্রশ্নের ধরন ও ৪৫ দিনের প্রস্তুতি পরিকল্পনা।', 'এনএসআই পরীক্ষার ৪৫ দিনের রুটিন, পদভিত্তিক আলাদা কৌশল, বিগত প্রশ্ন অনুশীলন ও ভাইভার প্রস্তুতি।'],
    ];

    private const OLD_LINKS = 'হালনাগাদ তথ্য পাবেন এনএসআই নিয়োগ বিজ্ঞপ্তি পাতায় এবং পরীক্ষার পরিচিতি <a href="/exams/nsi">এনএসআই পরীক্ষা</a> পাতায়।';

    private const NEW_LINKS = 'বিজ্ঞপ্তি, সিলেবাস ও নম্বর বণ্টন দেখুন <a href="/exams/nsi">এনএসআই নিয়োগ ২০২৬: সিলেবাস ও নম্বর বণ্টন</a> পাতায়, আর আসল প্রশ্ন অনুশীলন করুন <a href="/blog/nsi-previous-question-solution">এনএসআই বিগত প্রশ্ন সমাধান</a> থেকে।';

    public function up(): void
    {
        $this->change(0, 1, self::OLD_LINKS, self::NEW_LINKS);
    }

    public function down(): void
    {
        $this->change(1, 0, self::NEW_LINKS, self::OLD_LINKS);
    }

    private function change(int $from, int $to, string $oldLinks, string $newLinks): void
    {
        $post = DB::table('posts')->where('slug', self::SLUG)->first();

        if (! $post) {
            return;
        }

        $changes = collect(self::TEXTS)
            ->filter(fn (array $texts, string $column): bool => $post->{$column} === $texts[$from])
            ->map(fn (array $texts): string => $texts[$to])
            ->all();

        DB::table('posts')->where('id', $post->id)->update([
            ...$changes,
            'body' => str_replace($oldLinks, $newLinks, (string) $post->body),
            'updated_at' => now(),
        ]);

        PageShell::refresh();
    }
};
