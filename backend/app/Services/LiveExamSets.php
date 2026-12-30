<?php

namespace App\Services;

use App\Models\LiveExam;
use App\Models\ModelTest;
use App\Models\Question;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * The automatic Friday 8 pm live model test (52nd Special BCS preliminary: 150 MCQ, 90 minutes).
 *
 * Questions come from resources/data/live-exam-sets/<YYYY-MM-DD>.json when it exists:
 * {title, sections: [{slug, nameBn, questions: [{ref} | {body, options[4], answer (0-3), explanation}]}]}.
 * Without a set file, each section gets 30 previous BCS questions from the bank (bcs-target.json topics), weighted
 * toward the topics expected to bring more marks, never repeating a question used in an earlier live exam.
 */
class LiveExamSets
{
    public const TIMEZONE = 'Asia/Dhaka';

    public const START_HOUR = 20;

    public const DURATION_MINUTES = 90;

    public const NEGATIVE_MARK = 0.5;

    public const PER_SECTION = 30;

    /** Section slug => [Bangla name, English name], in exam order. */
    public const SECTIONS = [
        'bangla' => ['বাংলা ভাষা ও সাহিত্য', 'Bangla Language & Literature'],
        'english' => ['ইংরেজি ভাষা ও সাহিত্য', 'English Language & Literature'],
        'bd-affairs' => ['বাংলাদেশ বিষয়াবলি', 'Bangladesh Affairs'],
        'intl-affairs' => ['আন্তর্জাতিক বিষয়াবলি', 'International Affairs'],
        'math' => ['গাণিতিক যুক্তি', 'Mathematical Reasoning'],
    ];

    /** Where a short section is topped up from when the bank has too few of its own questions. */
    private const TOP_UP = ['math' => 'mental'];

    public function setPath(string $date): string
    {
        return resource_path("data/live-exam-sets/{$date}.json");
    }

    public static function slugFor(string $date): string
    {
        return "weekly-{$date}";
    }

    /** "সাপ্তাহিক লাইভ মডেল টেস্ট · ৫২তম বিশেষ বিসিএস · ১ জানুয়ারি" */
    public static function titleFor(Carbon $start): string
    {
        $day = preg_replace('/\s\S+$/u', '', Bangla::date($start->copy()->timezone(self::TIMEZONE)));

        return "সাপ্তাহিক লাইভ মডেল টেস্ট · ৫২তম বিশেষ বিসিএস · {$day}";
    }

    /**
     * Make sure the Friday that starts at $start (8 pm Dhaka) has its published live exam, rebuilt from the set file
     * when that file is new or changed and the exam has not started yet.
     *
     * @return 'created'|'updated'|'unchanged'|'skipped'
     */
    public function ensureWeekly(Carbon $start): string
    {
        $start = $start->copy()->timezone(self::TIMEZONE);
        $date = $start->format('Y-m-d');
        $slug = self::slugFor($date);
        $path = $this->setPath($date);
        $hash = is_file($path) ? sha1_file($path) : null;

        $exam = LiveExam::query()->where('slug', $slug)->first();

        if ($exam) {
            if (! $exam->starts_at->isFuture() || $hash === null || $hash === $exam->set_hash) {
                return 'unchanged';
            }

            try {
                $built = $this->fromFile($path, $slug);
            } catch (RuntimeException $e) {
                Log::error("Live exam set {$date}.json not used: {$e->getMessage()}");

                return 'unchanged';
            }

            $this->saveModelTest($slug, $start, $built);
            $exam->forceFill(['set_hash' => $hash])->save();

            return 'updated';
        }

        $built = null;
        if ($hash !== null) {
            try {
                $built = $this->fromFile($path, $slug);
            } catch (RuntimeException $e) {
                Log::error("Live exam set {$date}.json not used, built from the question bank: {$e->getMessage()}");
                $hash = null;
            }
        }
        $built ??= $this->fromBank($slug);

        if ($built['questions'] === []) {
            Log::warning("Live exam {$slug} not created: no questions available.");

            return 'skipped';
        }

        $test = $this->saveModelTest($slug, $start, $built);
        $title = self::titleFor($start);
        $appStart = $start->copy()->timezone(config('app.timezone'));
        $appEnd = $appStart->copy()->addMinutes(self::DURATION_MINUTES);

        LiveExam::query()->create([
            'slug' => $slug,
            'title' => $title,
            'title_bn' => $title,
            'description' => $this->description($built['syllabus']),
            'model_test_id' => $test->id,
            'starts_at' => $appStart,
            'ends_at' => $appEnd,
            'results_at' => $appEnd,
            'negative_mark' => self::NEGATIVE_MARK,
            'set_hash' => $hash ?? 'bank',
            'is_published' => true,
            'registration_open' => true,
        ]);

        return 'created';
    }

    /**
     * @return array{questions: list<array<string, mixed>>, syllabus: list<array<string, mixed>>}
     */
    public function fromFile(string $path, string $slug): array
    {
        $data = json_decode((string) File::get($path), true);
        if (! is_array($data) || ! is_array($data['sections'] ?? null)) {
            throw new RuntimeException('not valid JSON with a "sections" list');
        }

        $refs = collect($data['sections'])->flatMap(fn ($s): array => is_array($s['questions'] ?? null) ? $s['questions'] : [])
            ->pluck('ref')->filter()->unique()->values()->all();
        $bank = Question::query()->live()->with('subject')->whereIn('ref', $refs)->get()->keyBy('ref');

        $sections = [];
        foreach ($data['sections'] as $section) {
            $sectionSlug = (string) ($section['slug'] ?? '');
            if ($sectionSlug === '' || ! is_array($section['questions'] ?? null)) {
                continue;
            }
            $nameBn = (string) ($section['nameBn'] ?? self::SECTIONS[$sectionSlug][0] ?? $sectionSlug);

            $items = [];
            foreach ($section['questions'] as $item) {
                $question = filled($item['ref'] ?? null) ? $bank->get($item['ref']) : null;
                // The set file's own text wins: it carries checked spelling fixes, balanced option order and short explanations.
                if (filled($item['body'] ?? null) && count((array) ($item['options'] ?? [])) === 4
                    && is_numeric($item['answer'] ?? null) && (int) $item['answer'] >= 0 && (int) $item['answer'] <= 3) {
                    $items[] = [
                        'ref' => $item['ref'] ?? null,
                        'bank_ref' => $question?->ref,
                        'body' => (string) $item['body'],
                        'options' => array_values(array_map('strval', $item['options'])),
                        'answer' => (int) $item['answer'],
                        'explanation' => $item['explanation'] ?? $question?->ownExplanation(),
                        'topic' => $item['topic'] ?? $question?->topic,
                        'lang' => $item['lang'] ?? ($sectionSlug === 'english' ? 'en' : 'bn'),
                        'source' => $question?->source,
                    ];
                } elseif ($question && $this->isUsable($question)) {
                    $items[] = $this->fromQuestion($question);
                } else {
                    Log::warning("Live exam set for {$slug}: question skipped", ['item' => $item]);
                }
            }

            if ($items !== []) {
                $sections[] = ['slug' => $sectionSlug, 'nameBn' => $nameBn, 'items' => $items];
            }
        }

        if ($sections === []) {
            throw new RuntimeException('no usable questions');
        }

        return $this->assemble($slug, $sections);
    }

    /**
     * @return array{questions: list<array<string, mixed>>, syllabus: list<array<string, mixed>>}
     */
    public function fromBank(string $slug): array
    {
        /** @var array<string, array<string, list<string>>> $topics */
        $topics = File::json(resource_path('data/bcs-target.json'));
        /** @var array<string, float> $forecast */
        $forecast = File::json(resource_path('data/bcs-target-forecast.json'));
        [$usedRefs, $usedKeys] = $this->usedElsewhere($slug);

        $sections = [];
        foreach (self::SECTIONS as $sectionSlug => [$nameBn]) {
            $picked = $this->pickFromBank($sectionSlug, self::PER_SECTION, $topics, $forecast, $usedRefs, $usedKeys);
            if ($picked->count() < self::PER_SECTION && isset(self::TOP_UP[$sectionSlug])) {
                $usedKeys = [...$usedKeys, ...$picked->map(fn (Question $q): string => $this->textKey($q))->all()];
                $picked = $picked->concat($this->pickFromBank(self::TOP_UP[$sectionSlug], self::PER_SECTION - $picked->count(), $topics, $forecast, $usedRefs, $usedKeys));
            }

            if ($picked->isNotEmpty()) {
                $sections[] = ['slug' => $sectionSlug, 'nameBn' => $nameBn, 'items' => $picked->shuffle()->map(fn (Question $q): array => $this->fromQuestion($q))->all()];
            }
        }

        return $this->assemble($slug, $sections);
    }

    /**
     * @param  array<string, array<string, list<string>>>  $topics
     * @param  array<string, float>  $forecast
     * @param  list<string>  $usedRefs
     * @param  list<string>  $usedKeys
     * @return Collection<int, Question>
     */
    private function pickFromBank(string $subject, int $count, array $topics, array $forecast, array $usedRefs, array $usedKeys): Collection
    {
        $topicByRef = [];
        foreach ($topics as $key => $groups) {
            if (! str_starts_with($key, "{$subject}/")) {
                continue;
            }
            foreach (collect($groups)->flatten() as $ref) {
                $topicByRef[$ref] ??= $key;
            }
        }
        if ($topicByRef === []) {
            return collect();
        }

        $used = array_flip($usedKeys);
        $questions = Question::query()
            ->live()
            ->with('subject')
            ->whereIn('ref', array_diff(array_keys($topicByRef), $usedRefs))
            ->whereNotNull('answer_index')
            ->where(fn ($q) => $q->whereNull('answer_confidence')->orWhere('answer_confidence', '!=', 'conflict'))
            ->get()
            ->filter(fn (Question $q): bool => $this->isUsable($q) && ! isset($used[$this->textKey($q)]))
            ->unique(fn (Question $q): string => $this->textKey($q));

        $pools = $questions->groupBy(fn (Question $q): string => $topicByRef[$q->ref])
            ->map(fn (Collection $pool): Collection => $pool->shuffle()->sortByDesc(fn (Question $q): int => (int) $q->verified)->values());
        $weights = $pools->keys()->mapWithKeys(fn (string $key): array => [$key => (float) ($forecast[$key] ?? 0)]);

        return $this->pick($pools, $weights, min($count, $questions->count()));
    }

    /**
     * Quotas proportional to the weights (at least one for each weighted topic), capped by what each topic has;
     * any shortfall is filled from the topics that still have questions.
     *
     * @param  Collection<string, Collection<int, Question>>  $pools
     * @param  Collection<string, float>  $weights
     * @return Collection<int, Question>
     */
    private function pick(Collection $pools, Collection $weights, int $count): Collection
    {
        $total = $weights->sum() ?: 1;
        $raw = $weights->map(fn (float $w): float => $count * $w / $total)->all();
        $quota = [];
        foreach ($raw as $topic => $r) {
            $quota[$topic] = min($pools[$topic]->count(), $weights[$topic] > 0 ? max(1, (int) floor($r)) : 0);
        }

        while (array_sum($quota) > $count) {
            arsort($quota);
            $quota[array_key_first($quota)]--;
        }

        while (array_sum($quota) < $count) {
            $open = array_filter(array_keys($quota), fn (string $topic): bool => $quota[$topic] < $pools[$topic]->count());
            if ($open === []) {
                break;
            }
            usort($open, fn (string $a, string $b): int => ($raw[$b] - $quota[$b]) <=> ($raw[$a] - $quota[$a]));
            $quota[$open[0]]++;
        }

        return collect($quota)->flatMap(fn (int $q, string $topic): Collection => $pools[$topic]->take($q))->values();
    }

    /**
     * Refs and question texts already used in other live exams.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function usedElsewhere(string $slug): array
    {
        $refs = [];
        $keys = [];
        LiveExam::query()->where('slug', '!=', $slug)->with('modelTest:id,questions_data')->get()
            ->each(function (LiveExam $exam) use (&$refs, &$keys): void {
                foreach ($exam->modelTest?->questions_data ?? [] as $q) {
                    if (filled($q['bank_ref'] ?? null)) {
                        $refs[] = $q['bank_ref'];
                    }
                    $keys[] = PastPapers::textKey(($q['body'] ?? '').collect($q['options'] ?? [])->sort()->implode(''));
                }
            });

        return [array_values(array_unique($refs)), array_values(array_unique($keys))];
    }

    private function textKey(Question $question): string
    {
        return PastPapers::textKey($question->body.collect($question->options)->sort()->implode(''));
    }

    private function isUsable(Question $question): bool
    {
        return count((array) $question->options) === 4
            && $question->answer_index !== null
            && $question->answer_index >= 0 && $question->answer_index <= 3
            && ! $question->hasBrokenOptions();
    }

    /**
     * @return array<string, mixed>
     */
    private function fromQuestion(Question $question): array
    {
        return [
            'ref' => $question->ref,
            'bank_ref' => $question->ref,
            'body' => $question->body,
            'options' => array_values((array) $question->options),
            'answer' => (int) $question->answer_index,
            'explanation' => $question->ownExplanation(),
            'topic' => $question->topic,
            'lang' => $question->lang,
            'source' => $question->source,
        ];
    }

    /**
     * Number the questions 1..N in section order and give each a stable id.
     *
     * @param  list<array{slug: string, nameBn: string, items: list<array<string, mixed>>}>  $sections
     * @return array{questions: list<array<string, mixed>>, syllabus: list<array<string, mixed>>}
     */
    private function assemble(string $slug, array $sections): array
    {
        $questions = [];
        $syllabus = [];
        $number = 0;

        foreach ($sections as $section) {
            $name = self::SECTIONS[$section['slug']][1] ?? $section['nameBn'];
            $syllabus[] = ['slug' => $section['slug'], 'name' => $name, 'name_bn' => $section['nameBn'], 'count' => count($section['items']), 'marks' => count($section['items'])];

            foreach ($section['items'] as $item) {
                $number++;
                $id = "{$slug}-q{$number}";
                $questions[] = [
                    'id' => $id,
                    'number' => $number,
                    'ref' => $item['ref'] ?? $id,
                    'bank_ref' => $item['bank_ref'] ?? null,
                    'section' => $section['slug'],
                    'section_name_bn' => $section['nameBn'],
                    'subject_slug' => $section['slug'],
                    'subject' => ['name' => $name, 'name_bn' => $section['nameBn'], 'slug' => $section['slug']],
                    'subject_name' => $name,
                    'subject_name_bn' => $section['nameBn'],
                    'topic' => $item['topic'] ?? null,
                    'lang' => $item['lang'] ?? 'bn',
                    'body' => $item['body'],
                    'options' => $item['options'],
                    'answer' => $item['answer'],
                    'answer_index' => $item['answer'],
                    'explanation' => $item['explanation'] ?? null,
                    'source' => $item['source'] ?? null,
                    'marks' => 1,
                    'negative_marks' => self::NEGATIVE_MARK,
                ];
            }
        }

        return ['questions' => $questions, 'syllabus' => $syllabus];
    }

    /**
     * @param  array{questions: list<array<string, mixed>>, syllabus: list<array<string, mixed>>}  $built
     */
    private function saveModelTest(string $slug, Carbon $start, array $built): ModelTest
    {
        $title = self::titleFor($start);
        $count = count($built['questions']);

        // Status "live-exam" keeps the paper out of the public model test list (its answers are inside).
        return ModelTest::query()->updateOrCreate(['slug' => "live-{$slug}"], [
            'title' => $title,
            'title_bn' => $title,
            'exam_slug' => 'bcs-general',
            'type' => 'full',
            'duration_minutes' => self::DURATION_MINUTES,
            'total_marks' => $count,
            'pass_marks' => round($count * 0.5),
            'negative_marking' => self::NEGATIVE_MARK,
            'total_questions' => $count,
            'syllabus' => $built['syllabus'],
            'questions_data' => $built['questions'],
            'difficulty' => 'standard',
            'status' => 'live-exam',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $syllabus
     */
    private function description(array $syllabus): string
    {
        $total = array_sum(array_column($syllabus, 'count'));
        $parts = implode(', ', array_map(fn (array $s): string => $s['name_bn'].' '.Bangla::digits($s['count']), $syllabus));

        return '৫২তম বিশেষ বিসিএস প্রিলিমিনারির নতুন সিলেবাসে '.Bangla::digits($total).' নম্বরের পূর্ণাঙ্গ লাইভ মডেল টেস্ট ('.$parts.')। '
            .'সময় ১ ঘণ্টা ৩০ মিনিট, প্রতিটি ভুল উত্তরে ০.৫ নম্বর কাটা যাবে। পরীক্ষা শেষ হলেই মেধাতালিকা প্রকাশ।';
    }
}
