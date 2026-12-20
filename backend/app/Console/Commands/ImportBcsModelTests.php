<?php

namespace App\Console\Commands;

use App\Models\ModelTest;
use App\Services\ModelTestGeneratorService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Full BCS preliminary model tests written by hand (not drawn from past papers), one text file per test.
 *
 * File: database/seeders/data/model-tests/bcs-52-standard-NN.txt. A line "# slug" starts a subject; every other
 * line is one question: "question | correct answer | wrong 1 | wrong 2 | wrong 3 | explanation". The options are
 * shuffled with a fixed seed, so the right answer lands in a different place each time but never moves between imports.
 * Each test must follow the 200-mark BCS preliminary distribution (see SYLLABUS). New tests are drafts unless --publish.
 */
#[Signature('model-tests:import-bcs {--publish : Publish the tests instead of saving drafts} {--dry-run : Only check the files} {--dir=database/seeders/data/model-tests : Folder with the files}')]
#[Description('Import the hand-written BCS preliminary standard model tests')]
class ImportBcsModelTests extends Command
{
    /** The BCS preliminary paper: subject slug => number of questions (200 marks). */
    public const SYLLABUS = [
        'bangla' => 35, 'english' => 35, 'bd-affairs' => 30, 'intl-affairs' => 20, 'geography' => 10,
        'science' => 15, 'ict' => 15, 'math' => 15, 'mental' => 15, 'ethics' => 10,
    ];

    public function handle(): int
    {
        $folder = base_path((string) $this->option('dir'));
        $files = glob($folder.'/bcs-52-standard-*.txt') ?: [];
        sort($files);

        if ($files === []) {
            $this->error("No test files in {$folder}");

            return self::FAILURE;
        }

        $seen = [];
        $tests = [];
        $failed = false;

        foreach ($files as $file) {
            $number = (int) (preg_match('/(\d+)\.txt$/', $file, $match) ? $match[1] : 0);
            [$questions, $errors] = self::parse((string) file_get_contents($file));

            $repeats = 0;
            $inFile = [];
            foreach ($questions as $question) {
                $key = self::fingerprint($question['body'].' '.$question['options'][$question['answer']]);
                if (isset($inFile[$key])) {
                    $errors[] = "repeated in this test: {$question['body']}";
                } elseif (isset($seen[$key])) {
                    $repeats++;
                }
                $inFile[$key] = true;
                $seen[$key] ??= basename($file);
            }

            if ($repeats > 0 && $errors === []) {
                $this->warn(basename($file).": {$repeats} questions also appear in an earlier test");
            }

            if ($errors !== []) {
                $failed = true;
                $this->error(basename($file).':');
                foreach ($errors as $error) {
                    $this->line("  - {$error}");
                }

                continue;
            }

            $tests[$number] = $questions;
            $this->info(basename($file).': '.count($questions).' questions OK');
        }

        if ($failed) {
            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        foreach ($tests as $number => $questions) {
            self::save($number, $questions, (bool) $this->option('publish'));
        }

        $this->info(count($tests).' model tests saved'.($this->option('publish') ? ' and published.' : ' as drafts.'));

        return self::SUCCESS;
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: list<string>}
     */
    public static function parse(string $text): array
    {
        $subjects = collect(ModelTestGeneratorService::BCS_SYLLABUS)->keyBy('slug');
        $questions = [];
        $errors = [];
        $counts = [];
        $slug = null;

        foreach (preg_split('/\R/u', $text) as $lineNumber => $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '#')) {
                $slug = trim(substr($line, 1));
                if (! isset(self::SYLLABUS[$slug])) {
                    $errors[] = 'line '.($lineNumber + 1).": unknown subject {$slug}";
                }

                continue;
            }

            $parts = array_map('trim', explode('|', $line));

            if ($slug === null || count($parts) < 5) {
                $errors[] = 'line '.($lineNumber + 1).': needs a subject and "question | correct | wrong | wrong | wrong | explanation"';

                continue;
            }

            $body = $parts[0];
            $correct = $parts[1];
            $options = array_slice($parts, 1, 4);

            if (in_array('', $options, true) || count(array_unique($options)) !== 4) {
                $errors[] = 'line '.($lineNumber + 1).": empty or repeated option: {$body}";

                continue;
            }

            $options = (new Randomizer(new Mt19937(crc32($body))))->shuffleArray($options);

            $counts[$slug] = ($counts[$slug] ?? 0) + 1;
            $subject = $subjects[$slug] ?? ['name' => $slug, 'name_bn' => $slug];
            $questions[] = [
                'subject_slug' => $slug,
                'subject' => ['name' => $subject['name'], 'name_bn' => $subject['name_bn'], 'slug' => $slug],
                'subject_name' => $subject['name'],
                'subject_name_bn' => $subject['name_bn'],
                'topic' => $subject['name_bn'],
                'lang' => $slug === 'english' ? 'en' : 'bn',
                'body' => $body,
                'options' => $options,
                'answer' => array_search($correct, $options, true),
                'explanation' => $parts[5] ?? '',
            ];
        }

        foreach (self::SYLLABUS as $slug => $count) {
            if (($counts[$slug] ?? 0) !== $count) {
                $errors[] = "{$slug}: ".($counts[$slug] ?? 0)." questions, needs {$count}";
            }
        }

        return [$questions, $errors];
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     */
    private static function save(int $number, array $questions, bool $publish): void
    {
        $slug = sprintf('bcs-52-standard-model-test-%02d', $number);
        $negative = ModelTestGeneratorService::negativeMark('bcs-general');

        $data = array_values(array_map(fn (array $question, int $index): array => [
            ...$question,
            'id' => "{$slug}-q".($index + 1),
            'number' => $index + 1,
            'ref' => "{$slug}-q".($index + 1),
            'exam' => 'bcs-general',
            'difficulty' => 'medium',
            'source' => '52nd BCS Standard Model Test',
            'answer_index' => $question['answer'],
            'marks' => 1,
            'negative_marks' => $negative,
            'cancelled' => false,
        ], $questions, array_keys($questions)));

        $syllabus = collect(ModelTestGeneratorService::BCS_SYLLABUS)
            ->map(fn (array $subject): array => [...$subject, 'count' => self::SYLLABUS[$subject['slug']]])
            ->values()->all();

        $test = ModelTest::query()->firstOrNew(['slug' => $slug]);
        $test->fill([
            'title' => "52nd BCS Standard Preliminary Model Test #{$number}",
            'title_bn' => '৫২তম বিসিএস স্ট্যান্ডার্ড প্রিলিমিনারি মডেল টেস্ট #'.strtr((string) $number, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']),
            'exam_slug' => 'bcs-general',
            'type' => 'full',
            'duration_minutes' => 120,
            'total_marks' => count($data),
            'pass_marks' => 100,
            'negative_marking' => $negative,
            'total_questions' => count($data),
            'syllabus' => $syllabus,
            'questions_data' => $data,
            'difficulty' => 'standard',
        ]);

        if (! $test->exists) {
            $test->status = $publish ? 'published' : 'draft';
            $test->starts_at = now();
            $test->attempts_count = 0;
        } elseif ($publish) {
            $test->status = 'published';
        }

        $test->save();
    }

    private static function fingerprint(string $body): string
    {
        return md5(mb_strtolower(preg_replace('/[\s\p{P}]+/u', '', $body)));
    }
}
