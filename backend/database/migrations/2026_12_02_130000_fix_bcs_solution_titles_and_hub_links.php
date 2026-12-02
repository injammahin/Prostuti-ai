<?php

use App\Services\ExamPages;
use App\Services\PastPapers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The "10th to 50th BCS" hub post, written in the admin panel. */
    private const HUB = '10th-to-50th-bcs-preliminary-question-solution-pdf-govt-job-question-bank-10m-theke-50tm-bisies-prsn-smadhan';

    /** Marks the link list, so it is added only once. */
    private const MARKER = 'id="bcs-solution-links"';

    /**
     * Correct English ordinals in the BCS solution post titles ("43th" → "43rd"; slugs stay as they are), and give the
     * hub post a link to every BCS paper's solution page, newest first.
     */
    public function up(): void
    {
        foreach (PastPapers::numbers() as $number) {
            $wrong = "{$number}th BCS";
            $right = PastPapers::source($number);

            if ($wrong === $right) {
                continue;
            }

            foreach (DB::table('posts')->where('slug', "{$number}th-bcs-question-solution-pdf")->get(['id', 'title', 'meta_title']) as $post) {
                DB::table('posts')->where('id', $post->id)->update([
                    'title' => str_replace($wrong, $right, (string) $post->title),
                    'meta_title' => $post->meta_title === null ? null : str_replace($wrong, $right, (string) $post->meta_title),
                ]);
            }
        }

        $hub = DB::table('posts')->where('slug', self::HUB)->first(['id', 'body']);

        if ($hub && ! str_contains((string) $hub->body, self::MARKER)) {
            $links = collect(PastPapers::numbers())
                ->map(fn (int $number): string => '<li><a href="'.ExamPages::paperPath($number).'">'.PastPapers::label($number)['name_bn'].' প্রশ্ন সমাধান</a></li>')
                ->join("\n");

            DB::table('posts')->where('id', $hub->id)->update([
                'body' => $hub->body."\n<h2 ".self::MARKER.">১০ম থেকে সর্বশেষ বিসিএস: সব প্রশ্ন সমাধানের লিংক</h2>\n<p>প্রতিটি বিসিএসের প্রিলিমিনারি প্রশ্ন, সঠিক উত্তর ও ব্যাখ্যা আলাদা পাতায় দেওয়া আছে। নতুন থেকে পুরোনো ক্রমে:</p>\n<ul>\n{$links}\n</ul>",
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Titles are left corrected; only the added link list is taken out again.
     */
    public function down(): void
    {
        $hub = DB::table('posts')->where('slug', self::HUB)->first(['id', 'body']);

        if ($hub && str_contains((string) $hub->body, self::MARKER)) {
            DB::table('posts')->where('id', $hub->id)->update([
                'body' => (string) preg_replace('#\n<h2 '.preg_quote(self::MARKER, '#').'>.*$#s', '', (string) $hub->body),
            ]);
        }
    }
};
