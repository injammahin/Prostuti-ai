<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Services\PastPapers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Previous exam preliminary papers, newest first.
 */
class PastPaperController extends Controller
{
    /**
     * @var array<string, array<int, array{source: string, name: string, name_bn: string, exam_date: string, total: int, full_marks: int}>>
     */
    private const EXAM_PAPERS = [
        'nsi' => [
            1 => ['source' => 'NSI AD 2025', 'name' => 'NSI Assistant Director (2025)', 'name_bn' => 'এনএসআই সহকারী পরিচালক (২০২৫)', 'exam_date' => '2025-05-23', 'total' => 80, 'full_marks' => 80],
            2 => ['source' => 'NSI FO 2023', 'name' => 'NSI Field Officer (2023)', 'name_bn' => 'এনএসআই ফিল্ড অফিসার (২০২৩)', 'exam_date' => '2023-06-23', 'total' => 74, 'full_marks' => 80],
            3 => ['source' => 'NSI AD 2021', 'name' => 'NSI Assistant Director (2021)', 'name_bn' => 'এনএসআই সহকারী পরিচালক (২০২১)', 'exam_date' => '2021-10-08', 'total' => 80, 'full_marks' => 80],
            4 => ['source' => 'NSI AD 2019', 'name' => 'NSI Assistant Director (2019)', 'name_bn' => 'এনএসআই সহকারী পরিচালক (২০১৯)', 'exam_date' => '2019-12-04', 'total' => 80, 'full_marks' => 80],
            5 => ['source' => 'NSI FO 2019', 'name' => 'NSI Field Officer (2019)', 'name_bn' => 'এনএসআই ফিল্ড অফিসার (২০১৯)', 'exam_date' => '2019-12-04', 'total' => 80, 'full_marks' => 80],
        ],
        'petrobangla' => [
            1 => ['source' => 'Petrobangla AM 2024', 'name' => 'Petrobangla Assistant Manager (2024)', 'name_bn' => 'পেট্রোবাংলা সহকারী ব্যবস্থাপক (২০২৪)', 'exam_date' => '2024-11-22', 'total' => 70, 'full_marks' => 70],
            2 => ['source' => 'BAPEX AM 2023', 'name' => 'BAPEX Assistant Manager (2023)', 'name_bn' => 'বাপেক্স সহকারী ব্যবস্থাপক (২০২৩)', 'exam_date' => '2023-09-15', 'total' => 60, 'full_marks' => 60],
            3 => ['source' => 'Petrobangla Upcoming Exam Analysis', 'name' => 'Upcoming Exam Analysis Question', 'name_bn' => 'আসন্ন পরীক্ষার বিশ্লেষণমূলক প্রশ্ন (৫২৯টি)', 'exam_date' => '2026-11-29', 'total' => 529, 'full_marks' => 529],
        ],
    ];

    public function index(Request $request): JsonResponse
    {
        $exam = (string) $request->query('exam', 'bcs-general');

        if ($exam === 'bcs-medical') {
            $ready = PastPapers::index()->countBy('paper');
            $all = $ready->sum();

            return response()->json([
                'papers' => collect([48, 42, 39])
                    ->map(fn (int $number): array => self::paper($number, $own = $ready[$number] ?? 0, max(0, min(PastPapers::size($number) - $own, $all - $own))))
                    ->values(),
            ]);
        }

        if ($exam !== 'bcs-general') {
            $papers = self::papersForExam($exam);

            return response()->json([
                'papers' => $papers->values(),
            ]);
        }

        $ready = PastPapers::index()->countBy('paper');
        $all = $ready->sum();

        return response()->json([
            'papers' => collect(PastPapers::numbers())
                ->map(fn (int $number): array => self::paper($number, $own = $ready[$number] ?? 0, max(0, min(PastPapers::size($number) - $own, $all - $own))))
                ->values(),
        ]);
    }

    /**
     * One paper with every question, its correct answer and explanation (the "solutions" view), plus the questions
     * from other papers that complete it to a full set.
     */
    public function show(Request $request, string $number): JsonResponse
    {
        $exam = (string) $request->query('exam', 'bcs-general');
        $num = (int) $number;

        if ($exam !== 'bcs-general' && $exam !== 'bcs-medical') {
            $meta = self::papersForExam($exam)->firstWhere('number', $num);
            abort_if($meta === null, 404);

            $targets = self::targetTopics();
            $questions = Question::query()
                ->live()
                ->with('subject')
                ->whereHas('exam', fn ($q) => $q->where('slug', $exam))
                ->where('source', $meta['source'])
                ->orderBy('id')
                ->get()
                ->values();

            return response()->json([
                'paper' => $meta,
                'questions' => $questions->map(function (Question $question, int $index) use ($targets): array {
                    return [
                        ...(new QuestionResource($question))->revealAnswer()->resolve(),
                        'number' => $index + 1,
                        'from' => null,
                        'also_in' => [],
                        'target' => $targets[$question->ref] ?? null,
                    ];
                }),
                'extra_questions' => [],
            ]);
        }

        abort_unless($num >= (int) config('bcs_papers.first') && $num <= (int) config('bcs_papers.latest'), 404);

        $questions = Question::query()
            ->live()
            ->with('subject')
            ->onPaper(PastPapers::source($num))
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Question $question): int => $question->numberOnPaper() ?? PHP_INT_MAX)
            ->values();

        $fillers = Question::query()->live()->with('subject')->whereIn('id', PastPapers::fillers($num))->orderBy('id')->get();
        $repeats = PastPapers::repeats();
        $targets = self::targetTopics();

        return response()->json([
            'paper' => self::paper($num, $questions->count(), $fillers->count()),
            'questions' => $questions->map(fn (Question $question): array => self::question($question, $num, $repeats, $targets)),
            'extra_questions' => $fillers->map(fn (Question $question): array => self::question($question, $num, $repeats, $targets)),
        ]);
    }

    /**
     * Build the ordered list of previous papers for any non-BCS exam.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private static function papersForExam(string $exam): Collection
    {
        $counts = Question::query()
            ->live()
            ->whereHas('exam', fn ($q) => $q->where('slug', $exam))
            ->whereNotNull('source')
            ->where('source', '!=', '')
            ->selectRaw('source, COUNT(*) as cnt')
            ->groupBy('source')
            ->pluck('cnt', 'source');

        if (isset(self::EXAM_PAPERS[$exam])) {
            return collect(self::EXAM_PAPERS[$exam])
                ->map(function (array $meta, int $number) use ($counts): array {
                    $own = (int) ($counts[$meta['source']] ?? 0);

                    return [
                        'number' => $number,
                        'source' => $meta['source'],
                        'name' => $meta['name'],
                        'name_bn' => $meta['name_bn'],
                        'special' => false,
                        'questions' => $own,
                        'added' => 0,
                        'shown' => $own,
                        'total' => $meta['total'],
                        'full_marks' => $meta['full_marks'],
                        'exam_date' => $meta['exam_date'],
                    ];
                })
                ->values();
        }

        // Dynamic grouping for NTRCA, Primary Teacher, Combined Bank, Bangladesh Bank, etc.
        $hasFullPapers = $counts->contains(fn (int $c): bool => $c >= 20);
        $filtered = $hasFullPapers ? $counts->filter(fn (int $c): bool => $c >= 20) : $counts;

        return $filtered
            ->sortKeysUsing(function (string $a, string $b): int {
                $score = static function (string $s): int {
                    if (preg_match('/(20\d\d)/', $s, $m)) {
                        $yr = (int) $m[1] * 100;
                        if (preg_match('/(\d+)(?:st|nd|rd|th)\s+Phase/i', $s, $p)) {
                            $yr += (int) $p[1];
                        }

                        return $yr;
                    }
                    if (preg_match('/^(\d+)(?:st|nd|rd|th)/i', $s, $m)) {
                        return (int) $m[1] * 10 + (str_contains($s, 'College') ? 2 : 1);
                    }

                    return 0;
                };

                return $score($b) <=> $score($a) ?: strcmp($b, $a);
            })
            ->keys()
            ->values()
            ->map(function (string $source, int $idx) use ($counts): array {
                $own = (int) $counts[$source];

                return [
                    'number' => $idx + 1,
                    'source' => $source,
                    'name' => $source,
                    'name_bn' => $source,
                    'special' => false,
                    'questions' => $own,
                    'added' => 0,
                    'shown' => $own,
                    'total' => $own,
                    'full_marks' => $own,
                    'exam_date' => null,
                ];
            });
    }

    /**
     * `questions` is how many of the paper's own questions are ready; `total` is how many the real paper had;
     * `shown` also counts the questions added from other papers.
     *
     * @return array<string, mixed>
     */
    private static function paper(int $number, int $ready, int $added): array
    {
        return [
            'number' => $number,
            'source' => PastPapers::source($number),
            'name' => PastPapers::source($number),
            'name_bn' => PastPapers::label($number)['name_bn'],
            'special' => in_array($number, config('bcs_papers.special', []), true),
            'questions' => $ready,
            'added' => $added,
            'shown' => $ready + $added,
            'total' => PastPapers::size($number),
            'full_marks' => config('bcs_papers.marks')[$number] ?? PastPapers::size($number),
            'exam_date' => config('bcs_papers.dates')[$number] ?? null,
        ];
    }

    /**
     * @param  Collection<string, list<int>>  $repeats
     * @param  array<string, array{0: string, 1: string}>  $targets
     * @return array<string, mixed>
     */
    private static function question(Question $question, int $number, Collection $repeats, array $targets): array
    {
        $ownPaper = (int) $question->source;
        $papers = $repeats[PastPapers::textKey($question->body)] ?? [];

        return [
            ...(new QuestionResource($question))->revealAnswer()->resolve(),
            'number' => $ownPaper === $number ? $question->numberOnPaper() : null,
            'from' => $ownPaper === $number ? null : PastPapers::label($ownPaper),
            'also_in' => collect($papers)
                ->reject(fn (int $paper): bool => $paper === $ownPaper)
                ->map(fn (int $paper): array => PastPapers::label($paper))
                ->values(),
            'target' => $targets[$question->ref] ?? null,
        ];
    }

    /**
     * Question ref => [subject, topic] of the first BCS Target topic that holds it, for the weak-topic report.
     * Cached until bcs-target.json changes.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private static function targetTopics(): array
    {
        $path = resource_path('data/bcs-target.json');

        return Cache::rememberForever('bcs-target-ref-topics:'.File::lastModified($path), function () use ($path): array {
            $map = [];
            foreach (File::json($path) as $key => $groups) {
                $topic = explode('/', (string) $key, 2);
                foreach ($groups as $refs) {
                    foreach ($refs as $ref) {
                        $map[$ref] ??= $topic;
                    }
                }
            }

            return $map;
        });
    }
}
