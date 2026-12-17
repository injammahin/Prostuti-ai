<?php

use App\Services\PageShell;
use App\Services\PastPapers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Three Bengali BCS guides, stored in seeders/data/posts.json.
     */
    private const NEW_POSTS = [
        '52nd-bcs-preliminary-syllabus-2026',
        'united-nations-bcs-common-questions',
        '36-july-uprising-bcs-important-questions',
    ];

    /**
     * Content corrections of 17 Dec 2026, stored in seeders/data/fixes-2026-12-17.json: old BCS mark distributions
     * and placeholders in posts, unreadable or wrongly filed BCS questions, and admission test dates.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $fixes = $this->read('fixes-2026-12-17.json');

        DB::transaction(function () use ($fixes): void {
            $this->fixPosts($fixes['posts']);
            $this->addPosts();
            $this->fixQuestions($fixes['questions']);
            $this->fixNotices($fixes['notices']);
        });

        PastPapers::refresh();
        PageShell::refresh();
    }

    /**
     * Content corrections are not undone.
     */
    public function down(): void {}

    /**
     * @param  array<string, list<array{0: string, 1: string}>>  $posts
     */
    private function fixPosts(array $posts): void
    {
        foreach ($posts as $slug => $pairs) {
            $old = DB::table('posts')->where('slug', $slug)->value('body');

            if ($old === null) {
                continue;
            }

            $body = array_reduce($pairs, fn (string $text, array $pair): string => str_replace($pair[0], $pair[1], $text), (string) $old);

            if ($body !== $old) {
                DB::table('posts')->where('slug', $slug)->update(['body' => $body, 'updated_at' => now()]);
            }
        }
    }

    private function addPosts(): void
    {
        $posts = collect($this->read('posts.json'))->keyBy('slug');
        $now = now();

        foreach (self::NEW_POSTS as $slug) {
            $post = $posts[$slug];

            DB::table('posts')->insertOrIgnore([
                'slug' => $slug,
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
                'is_published' => true,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $questions
     */
    private function fixQuestions(array $questions): void
    {
        $subjects = DB::table('subjects')->pluck('id', 'name');

        foreach ($questions as $ref => $fix) {
            $question = DB::table('questions')->where('ref', $ref)->first(['id', 'subject_id']);

            if (! $question) {
                continue;
            }

            $values = array_intersect_key($fix, array_flip(['body', 'explanation', 'topic']));

            if (isset($fix['options'])) {
                $values['options'] = json_encode($fix['options'], JSON_UNESCAPED_UNICODE);
            }

            if (isset($fix['answer'])) {
                $values['answer_index'] = $fix['answer'];
            }

            // A question someone already moved to another subject stays there.
            if (isset($fix['subject']) && $question->subject_id === $subjects[$fix['subject'][0]]) {
                $values['subject_id'] = $subjects[$fix['subject'][1]];
            }

            if ($fix['hide'] ?? false) {
                $values['status'] = 'draft';
            } elseif (isset($fix['body']) || isset($fix['options'])) {
                $values['status'] = 'live';
            }

            if ($values) {
                DB::table('questions')->where('id', $question->id)->update([...$values, 'updated_at' => now()]);
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $notices
     */
    private function fixNotices(array $notices): void
    {
        foreach ($notices as $slug => $values) {
            if (isset($values['changes'])) {
                $values['changes'] = json_encode($values['changes'], JSON_UNESCAPED_UNICODE);
            }

            DB::table('notices')->where('slug', $slug)->update([...$values, 'updated_at' => now()]);
        }

        // The Petrobangla circular has 753 posts in all.
        $petrobangla = DB::table('notices')->where('slug', 'petrobangla-job-circular-2026')->where('vacancies', 656)->first();

        if ($petrobangla) {
            $texts = collect(['title', 'title_bn', 'summary', 'summary_bn', 'meta_description'])
                ->mapWithKeys(fn (string $column): array => [$column => str_replace(['656', '৬৫৬'], ['753', '৭৫৩'], (string) $petrobangla->{$column})])
                ->all();

            DB::table('notices')->where('id', $petrobangla->id)->update([...$texts, 'vacancies' => 753, 'updated_at' => now()]);
        }
    }

    /**
     * @return array<mixed>
     */
    private function read(string $file): array
    {
        return json_decode((string) file_get_contents(database_path("seeders/data/{$file}")), true, flags: JSON_THROW_ON_ERROR);
    }
};
