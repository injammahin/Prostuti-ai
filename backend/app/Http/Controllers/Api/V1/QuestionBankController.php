<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionBankController extends Controller
{
    private const EXAM_TOPIC_PATTERN = '/\b(?:19|20)\d{2}\b|\bNTRCA\b|\bBCS\b|\bMock Test\b|\bNSI\b|\bBAPEX\b|\bPetrobangla\b/i';

    /**
     * Browse all live questions by subject and topic/chapter with zero restrictions.
     * Supports optional exam filtering (for subject list), topic filter, text search, and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $examSlug = (string) $request->query('exam', '');
        $subjectSlug = (string) $request->query('subject', '');
        $topic = trim((string) $request->query('topic', 'all'));
        $search = trim((string) $request->query('q', ''));
        $perPage = max(10, min((int) $request->query('per_page', 50), 100));

        $subjectCounts = Question::query()
            ->live()
            ->selectRaw('subject_id, COUNT(*) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        $allSubjects = Subject::query()
            ->with('exams:id,slug')
            ->orderBy('sort')
            ->get()
            ->filter(fn (Subject $s): bool => (int) ($subjectCounts[$s->id] ?? 0) > 0)
            ->values();

        if ($examSlug !== '' && $examSlug !== 'all') {
            $forExam = $allSubjects->filter(fn (Subject $s): bool => $s->exams->contains('slug', $examSlug))->values();
            if ($forExam->isNotEmpty()) {
                $allSubjects = $forExam;
            }
        }

        // Top 3 clean chapter previews per subject for the subject cards view
        $rawTopTopics = Question::query()
            ->live()
            ->whereIn('subject_id', $allSubjects->pluck('id'))
            ->whereNotNull('topic')
            ->where('topic', '!=', '')
            ->selectRaw('subject_id, topic, COUNT(*) as cnt')
            ->groupBy('subject_id', 'topic')
            ->orderByDesc('cnt')
            ->get()
            ->groupBy('subject_id');

        $subjectsPayload = $allSubjects->map(function (Subject $s) use ($subjectCounts, $rawTopTopics): array {
            $preview = ($rawTopTopics->get($s->id) ?? collect())
                ->pluck('topic')
                ->filter(fn (string $t): bool => ! preg_match(self::EXAM_TOPIC_PATTERN, $t) && $t !== $s->name && $t !== $s->name_bn)
                ->take(3)
                ->values();

            return [
                'slug' => $s->slug,
                'name' => $s->name,
                'name_bn' => $s->name_bn,
                'icon' => $s->icon,
                'count' => (int) ($subjectCounts[$s->id] ?? 0),
                'preview_topics' => $preview,
            ];
        })->values();

        if ($subjectSlug === '') {
            return response()->json([
                'subjects' => $subjectsPayload,
                'active_subject' => null,
                'topics' => [],
                'questions' => [],
                'meta' => ['total' => 0, 'per_page' => $perPage, 'current_page' => 1, 'last_page' => 1],
            ]);
        }

        $activeSubject = $allSubjects->firstWhere('slug', $subjectSlug);
        if (! $activeSubject) {
            return response()->json([
                'subjects' => $subjectsPayload,
                'active_subject' => null,
                'topics' => [],
                'questions' => [],
                'meta' => ['total' => 0, 'per_page' => $perPage, 'current_page' => 1, 'last_page' => 1],
            ]);
        }

        // Clean chapter/topic tabs for the active subject
        $allTopicRows = Question::query()
            ->live()
            ->where('subject_id', $activeSubject->id)
            ->whereNotNull('topic')
            ->where('topic', '!=', '')
            ->selectRaw('topic, COUNT(*) as count')
            ->groupBy('topic')
            ->orderByDesc('count')
            ->get();

        $cleanTopics = $allTopicRows
            ->filter(fn ($row): bool => ! preg_match(self::EXAM_TOPIC_PATTERN, (string) $row->topic) && (int) $row->count >= 3)
            ->values();

        $topics = ($cleanTopics->isNotEmpty() ? $cleanTopics : $allTopicRows)
            ->map(fn ($row): array => [
                'name' => (string) $row->topic,
                'count' => (int) $row->count,
            ])
            ->values();

        $query = Question::query()
            ->live()
            ->with('subject')
            ->where('subject_id', $activeSubject->id);

        if ($topic !== '' && $topic !== 'all') {
            $query->where('topic', $topic);
        }

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(function ($q) use ($like): void {
                $q->where('body', 'like', $like)
                    ->orWhere('topic', 'like', $like)
                    ->orWhere('source', 'like', $like);
            });
        }

        $paginator = $query->orderBy('id')->paginate($perPage);

        return response()->json([
            'subjects' => $subjectsPayload,
            'active_subject' => $activeSubject->slug,
            'topics' => $topics,
            'questions' => collect($paginator->items())->map(fn (Question $q): array => [
                ...(new QuestionResource($q))->revealAnswer()->resolve(),
            ])->values(),
            'meta' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}
