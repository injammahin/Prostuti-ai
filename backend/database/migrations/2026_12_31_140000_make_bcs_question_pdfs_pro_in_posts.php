<?php

use App\Models\Post;
use App\Services\BcsPdfs;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;

/**
 * The past BCS question-solution PDFs became a Pro download (one sample paper stays free). The "NNth BCS question
 * solution PDF" posts linked straight to the old public files and called them free: they now link to the app page
 * that downloads for Pro students, and say so. Reading the solution online stays open to everyone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Post::query()->where('body', 'like', '%/downloads/bcs-pdfs/%')->each(function (Post $post): void {
            $body = (string) preg_replace_callback(
                '#<a href="/downloads/bcs-pdfs/(\d+)th-bcs-question-solution-pdf\.pdf" download#',
                fn (array $m): string => '<a href="/app/bcs-pdf/'.$m[1].'"',
                (string) $post->body,
            );
            $free = preg_match('#/app/bcs-pdf/(\d+)#', $body, $m) === 1 && BcsPdfs::isFree((int) $m[1]);
            if (! $free) {
                $body = str_replace(
                    ['PDF ফাইলটি বিনামূল্যে সংগ্রহ করুন', 'এবং বিনামূল্যে প্রিন্ট-রেডি PDF ফাইল ডাউনলোড করা যায়'],
                    ['PDF ফাইলটি Pro সদস্যরা ডাউনলোড করতে পারবেন', 'এবং Pro সদস্যদের জন্য প্রিন্ট-রেডি PDF ফাইল ডাউনলোড করা যায়'],
                    $body,
                );
            }
            $post->forceFill([
                'body' => $body,
                'meta_description' => $free ? $post->meta_description : str_replace('and free PDF download', 'and PDF download (Pro)', (string) $post->meta_description),
            ])->saveQuietly();
        });

        if (! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    public function down(): void {}
};
