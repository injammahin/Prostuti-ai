<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\Exam;
use App\Models\Notice;
use App\Models\Question;
use App\Services\PastPapers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuestionSearchController extends Controller
{
    private const REPEAT_INDEX_KEY = 'questions:global-repeat-index:v1';

    /**
     * Global Central-Job-Solution search across all live questions (BCS, Bank, NTRCA, Primary, NSI, Petrobangla)
     * with "Repeated X times (44th BCS, 17th NTRCA, ...)" detection + matching job notices.
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $examSlug = (string) $request->query('exam', 'all');
        $subjectSlug = (string) $request->query('subject', 'all');
        $repeatedOnly = $request->boolean('repeated_only');
        $perPage = max(10, min((int) $request->query('per_page', 30), 50));

        $repeatIndex = self::repeatIndex();

        $query = Question::query()
            ->live()
            ->with(['subject:id,slug,name,name_bn', 'exam:id,slug,name,name_bn']);

        if ($examSlug !== '' && $examSlug !== 'all') {
            $query->whereHas('exam', fn ($b) => $b->where('slug', $examSlug));
        }

        if ($subjectSlug !== '' && $subjectSlug !== 'all') {
            $query->whereHas('subject', fn ($b) => $b->where('slug', $subjectSlug));
        }

        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $query->where(function ($b) use ($like): void {
                $b->where('body', 'like', $like)
                    ->orWhere('topic', 'like', $like)
                    ->orWhere('source', 'like', $like)
                    ->orWhere('explanation', 'like', $like);
            });
        } elseif ($repeatedOnly || $q === '') {
            // Default showcase: surface repeated / high-value questions first
            $repeatedKeys = collect($repeatIndex)
                ->filter(fn (array $sources): bool => count($sources) > 1)
                ->keys()
                ->all();

            if ($repeatedOnly && $repeatedKeys !== []) {
                // Narrow down to questions whose source is in repeated sets
                $query->whereNotNull('source')->where('source', '!=', '');
            }
        }

        // If repeated_only is requested (with or without query), filter by textKey in PHP on candidate IDs
        if ($repeatedOnly) {
            $candidateRows = (clone $query)
                ->orderBy('id')
                ->limit(1500)
                ->get(['id', 'body', 'source']);

            $matchedIds = $candidateRows
                ->filter(function (Question $row) use ($repeatIndex): bool {
                    $key = PastPapers::textKey($row->body);
                    return count($repeatIndex[$key] ?? []) > 1;
                })
                ->pluck('id')
                ->all();

            $query->whereIn('id', $matchedIds ?: [0]);
        }

        $paginator = $query->orderByDesc('id')->paginate($perPage);

        $questions = collect($paginator->items())->map(function (Question $item) use ($repeatIndex): array {
            $key = PastPapers::textKey($item->body);
            $sources = $repeatIndex[$key] ?? ($item->source ? [$item->source] : []);
            $resolved = (new QuestionResource($item))->revealAnswer()->resolve();

            return [
                ...$resolved,
                'exam' => $item->exam ? [
                    'slug' => $item->exam->slug,
                    'name' => $item->exam->name,
                    'name_bn' => $item->exam->name_bn,
                ] : null,
                'repeat_count' => count($sources),
                'repeat_sources' => array_values($sources),
            ];
        })->values();

        // Also return up to 4 matching notices when a search keyword is entered
        $notices = [];
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $notices = Notice::query()
                ->published()
                ->where(function ($b) use ($like): void {
                    $b->where('title', 'like', $like)
                        ->orWhere('title_bn', 'like', $like)
                        ->orWhere('org', 'like', $like);
                })
                ->orderByDesc('published_on')
                ->limit(4)
                ->get(['slug', 'title', 'title_bn', 'org', 'type', 'apply_until'])
                ->toArray();
        }

        $exams = Exam::query()->orderBy('sort')->get(['slug', 'name', 'name_bn']);

        return response()->json([
            'questions' => $questions,
            'notices' => $notices,
            'exams' => $exams,
            'meta' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Map normalized question text -> unique list of exam/paper sources where it appeared.
     *
     * @return array<string, list<string>>
     */
    private static function repeatIndex(): array
    {
        return Cache::remember(self::REPEAT_INDEX_KEY, now()->addHours(6), function (): array {
            $map = [];
            Question::query()
                ->live()
                ->whereNotNull('source')
                ->where('source', '!=', '')
                ->orderBy('id')
                ->chunkById(1000, function ($rows) use (&$map): void {
                    foreach ($rows as $row) {
                        $key = PastPapers::textKey($row->body);
                        $src = trim((string) $row->source);
                        if ($src === '') {
                            continue;
                        }
                        if (! isset($map[$key])) {
                            $map[$key] = [$src];
                        } elseif (! in_array($src, $map[$key], true)) {
                            $map[$key][] = $src;
                        }
                    }
                });

            return $map;
        });
    }
}
