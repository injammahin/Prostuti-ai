<?php

use App\Models\Post;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;

/**
 * "52 bcs syllabus" is the most searched topic today, and the post that ranks for it still opened with the
 * general BCS syllabus (200 marks, 10 subjects). It now opens with the 52nd special BCS marks (300: MCQ 150,
 * intelligence 50, viva 100); the special syllabus post gets a title that names the marks.
 */
return new class extends Migration
{
    public function up(): void
    {
        $data = json_decode((string) file_get_contents(database_path('seeders/data/syllabus-update-2026-12-29.json')), true);

        foreach ($data['posts'] as $slug => $change) {
            $post = Post::query()->where('slug', $slug)->first();
            if (! $post) {
                continue;
            }

            $body = (string) $post->body;
            if (isset($change['title']) && ! str_contains($body, '৫২তম বিশেষ বিসিএসের নম্বর বণ্টন (আপডেট)')) {
                $body = str_contains($body, $data['old_summary'])
                    ? str_replace($data['old_summary'], $data['update'], $body)
                    : self::afterNote($body, $data['update']);
            }

            $post->forceFill([
                ...array_intersect_key($change, array_flip(['title', 'meta_title', 'excerpt', 'meta_description'])),
                'body' => $body,
                'updated_at' => now(),
            ])->saveQuietly();
        }

        if (! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    public function down(): void {}

    /**
     * After the "নতুন খবর" note at the top when there is one, otherwise first.
     */
    private static function afterNote(string $body, string $update): string
    {
        $end = str_starts_with(ltrim($body), '<blockquote><strong>নতুন খবর') ? strpos($body, '</blockquote>') : false;

        return $end === false ? $update.$body : substr_replace($body, $update, $end + strlen('</blockquote>'), 0);
    }
};
