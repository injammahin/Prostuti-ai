<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use App\Services\PastPapers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TopicFrequencyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $examSlug = (string) $request->query('exam', 'bcs-general');
        if ($examSlug === '') {
            $examSlug = 'bcs-general';
        }

        $payload = Cache::remember("topic-frequency:v2:{$examSlug}", now()->addMinutes(15), function () use ($examSlug): array {
            $examModel = Exam::query()->where('slug', $examSlug)->first();

            if ($examSlug === 'bcs-general' || $examSlug === 'bcs-medical') {
                return $this->buildBcsMap($examSlug, $examModel);
            }

            return $this->buildExamMap($examSlug, $examModel);
        });

        return response()->json($payload);
    }

    private function buildBcsMap(string $examSlug, ?Exam $examModel): array
    {
        $allowedMedical = [39, 42, 48];

        $rows = Question::query()
            ->live()
            ->where('source', 'like', '%BCS%')
            ->with('subject:id,slug,name,name_bn')
            ->get(['id', 'source', 'subject_id', 'topic']);

        $paperMeta = [];
        $numbers = $examSlug === 'bcs-medical' ? $allowedMedical : PastPapers::numbers();
        foreach ($numbers as $num) {
            $paperMeta[$num] = [
                'key' => (string) $num,
                'number' => $num,
                'name' => PastPapers::source($num),
                'short' => (string) $num,
                'year' => PastPapers::year($num),
                'total' => 0,
            ];
        }

        $subjects = [];
        $topics = [];
        $totalAnalyzed = 0;

        foreach ($rows as $q) {
            if (! preg_match('/^(\d+)(?:st|nd|rd|th)\s+BCS$/i', (string) $q->source, $m)) {
                continue;
            }
            $paperNum = (int) $m[1];
            if ($examSlug === 'bcs-medical' && ! in_array($paperNum, $allowedMedical, true)) {
                continue;
            }

            $key = (string) $paperNum;
            if (! isset($paperMeta[$paperNum])) {
                $paperMeta[$paperNum] = [
                    'key' => $key,
                    'number' => $paperNum,
                    'name' => PastPapers::source($paperNum),
                    'short' => (string) $paperNum,
                    'year' => PastPapers::year($paperNum),
                    'total' => 0,
                ];
            }

            $paperMeta[$paperNum]['total']++;
            $totalAnalyzed++;
            $this->accumulate($q, $key, $paperNum, $subjects, $topics);
        }

        $papers = collect($paperMeta)
            ->filter(fn (array $p): bool => $p['total'] > 0)
            ->sortBy('number')
            ->values()
            ->all();

        return $this->formatResponse($examSlug, $examModel, $totalAnalyzed, $papers, $subjects, $topics);
    }

    private function buildExamMap(string $examSlug, ?Exam $examModel): array
    {
        $rows = Question::query()
            ->live()
            ->whereHas('exam', fn ($q) => $q->where('slug', $examSlug))
            ->with('subject:id,slug,name,name_bn')
            ->get(['id', 'source', 'subject_id', 'topic']);

        $paperMeta = [];
        $subjects = [];
        $topics = [];
        $totalAnalyzed = 0;

        foreach ($rows as $q) {
            $sourceLabel = trim((string) $q->source);
            if ($sourceLabel === '') {
                $sourceLabel = 'Question Bank';
            }

            $key = $sourceLabel;
            $year = preg_match('/(20\d{2}|19\d{2})/', $sourceLabel, $ym) ? (int) $ym[1] : null;
            $short = mb_strlen($sourceLabel) > 14 ? mb_substr($sourceLabel, 0, 12).'…' : $sourceLabel;

            if (! isset($paperMeta[$key])) {
                $paperMeta[$key] = [
                    'key' => $key,
                    'number' => $year ?? 0,
                    'name' => $sourceLabel,
                    'short' => $short,
                    'year' => $year,
                    'total' => 0,
                ];
            }

            $paperMeta[$key]['total']++;
            $totalAnalyzed++;
            $this->accumulate($q, $key, $year ?? 0, $subjects, $topics);
        }

        $papers = collect($paperMeta)
            ->sortBy('year')
            ->values()
            ->all();

        return $this->formatResponse($examSlug, $examModel, $totalAnalyzed, $papers, $subjects, $topics);
    }

    private function accumulate(Question $q, string $paperKey, int $sortOrder, array &$subjects, array &$topics): void
    {
        $subSlug = $q->subject?->slug ?? 'general';
        $subName = $q->subject?->name ?? 'General';
        $subBn = $q->subject?->name_bn ?? $subName;

        if (! isset($subjects[$subSlug])) {
            $subjects[$subSlug] = [
                'slug' => $subSlug,
                'name' => $subName,
                'name_bn' => $subBn,
                'total' => 0,
                'by_paper' => [],
            ];
        }
        $subjects[$subSlug]['total']++;
        $subjects[$subSlug]['by_paper'][$paperKey] = ($subjects[$subSlug]['by_paper'][$paperKey] ?? 0) + 1;

        $topicName = trim((string) $q->topic);
        if ($topicName === '') {
            return;
        }

        $topicKey = $subSlug.'::'.mb_strtolower($topicName);
        if (! isset($topics[$topicKey])) {
            $topics[$topicKey] = [
                'topic' => $topicName,
                'subject_slug' => $subSlug,
                'subject_name' => $subName,
                'subject_bn' => $subBn,
                'total' => 0,
                'papers_count' => 0,
                'latest_paper' => $sortOrder,
                'by_paper' => [],
            ];
        }
        $topics[$topicKey]['total']++;
        if ($sortOrder > $topics[$topicKey]['latest_paper']) {
            $topics[$topicKey]['latest_paper'] = $sortOrder;
        }
        if (! isset($topics[$topicKey]['by_paper'][$paperKey])) {
            $topics[$topicKey]['papers_count']++;
        }
        $topics[$topicKey]['by_paper'][$paperKey] = ($topics[$topicKey]['by_paper'][$paperKey] ?? 0) + 1;
    }

    private function formatResponse(string $examSlug, ?Exam $examModel, int $totalAnalyzed, array $papers, array $subjects, array $topics): array
    {
        $subjectList = collect($subjects)->sortByDesc('total')->values()->all();
        $topicList = collect($topics)->sortByDesc('total')->take(120)->values()->all();

        return [
            'exam' => [
                'slug' => $examSlug,
                'name' => $examModel?->name ?? $examSlug,
                'name_bn' => $examModel?->name_bn ?? ($examModel?->name ?? $examSlug),
            ],
            'summary' => [
                'total_questions' => $totalAnalyzed,
                'total_papers' => count($papers),
                'total_subjects' => count($subjectList),
                'total_topics' => count($topics),
                'top_subject' => $subjectList[0]['name'] ?? null,
                'top_topic' => $topicList[0]['topic'] ?? null,
            ],
            'papers' => $papers,
            'subjects' => $subjectList,
            'topics' => $topicList,
        ];
    }
}
