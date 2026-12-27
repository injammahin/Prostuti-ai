<?php

use App\Services\PageShell;
use App\Services\PastPapers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Text columns that hold Bangla content shown on the site.
     *
     * @var array<string, list<string>>
     */
    private const COLUMNS = [
        'questions' => ['body', 'options', 'explanation', 'topic'],
        'posts' => ['title', 'excerpt', 'body', 'meta_title', 'meta_description'],
        'notices' => ['title_bn', 'summary_bn'],
        'current_affairs' => ['topic', 'question', 'answer', 'detail'],
    ];

    /**
     * Words that mark a spelling or grammar exercise, whose wrong forms are deliberate.
     */
    private const GUARD = '/বানান|শুদ্ধ|সন্ধি|সমার্থক|প্রতিশব্দ|ভুল/u';

    /**
     * Whole-word Bangla spelling fixes of 27 Dec 2026, stored in seeders/data/spelling-fixes-2026-12-27.json.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $pairs = json_decode((string) file_get_contents(database_path('seeders/data/spelling-fixes-2026-12-27.json')), true)['pairs'];
        $map = [];

        foreach ($pairs as [$wrong, $right]) {
            $map[$this->normalize($wrong)] = $right;
        }

        uksort($map, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $pattern = '/(?<![\x{0980}-\x{09FF}\x{200C}\x{200D}])('.implode('|', array_map(fn (string $word): string => preg_quote($word, '/'), array_keys($map))).')(?![\x{0980}-\x{09FF}\x{200C}\x{200D}])/u';

        foreach (self::COLUMNS as $table => $columns) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                continue;
            }

            DB::table($table)->select(array_merge(['id'], $columns))->orderBy('id')->chunkById(500, function ($rows) use ($table, $columns, $map, $pattern): void {
                foreach ($rows as $row) {
                    $values = [];

                    foreach ($columns as $column) {
                        $old = $row->{$column};

                        if (! is_string($old) || $old === '') {
                            continue;
                        }

                        $new = $this->fix($this->normalize($old), $map, $pattern);

                        if ($new !== $this->normalize($old)) {
                            $values[$column] = $new;
                        }
                    }

                    if ($values !== []) {
                        DB::table($table)->where('id', $row->id)->update($values);
                    }
                }
            });
        }

        PastPapers::refresh();
        PageShell::refresh();
    }

    /**
     * Content corrections are not undone.
     */
    public function down(): void {}

    /**
     * @param  array<string, string>  $map
     */
    private function fix(string $text, array $map, string $pattern): string
    {
        return (string) preg_replace_callback($pattern, function (array $match) use ($text, $map): string {
            $offset = $match[0][1];
            $window = substr($text, max(0, $offset - 1200), 1200 + strlen($match[0][0]) + 150);

            if (preg_match(self::GUARD, $window)) {
                return $match[0][0];
            }

            return $map[$match[0][0]] ?? $match[0][0];
        }, $text, flags: PREG_OFFSET_CAPTURE);
    }

    /**
     * Writes য়, ড় and ঢ় as single characters, so both spellings of the same letter match.
     */
    private function normalize(string $text): string
    {
        return str_replace(["য\u{09BC}", "ড\u{09BC}", "ঢ\u{09BC}"], ['য়', 'ড়', 'ঢ়'], $text);
    }
};
