<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Services\PastPapers;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TopicFrequencyController extends Controller
{
    public function index(): JsonResponse
    {
        $payload = Cache::remember('topic-frequency:bcs:v1', now()->addMinutes(15), function (): array {
            $rows = Question::query()
                ->live()
                ->where('source', 'like', '%BCS%')
                ->with('subject:id,slug,name,name_bn')
                ->get(['id', 'source', 'subject_id', 'topic']);

            $paperMeta = [];
            foreach (PastPapers::numbers() as $num) {
                $paperMeta[$num] = [
                    'number' => $num,
                    'name' => PastPapers::source($num),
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
                if (! isset($paperMeta[$paperNum])) {
                    $paperMeta[$paperNum] = [
                        'number' => $paperNum,
                        'name' => PastPapers::source($paperNum),
                        'year' => PastPapers::year($paperNum),
                        'total' => 0,
                    ];
                }

                $paperMeta[$paperNum]['total']++;
                $totalAnalyzed++;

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
                $subjects[$subSlug]['by_paper'][$paperNum] = ($subjects[$subSlug]['by_paper'][$paperNum] ?? 0) + 1;

                $topicName = trim((string) $q->topic);
                if ($topicName === '') {
                    continue;
                }

                $topicKey = $subSlug . '::' . mb_strtolower($topicName);
                if (! isset($topics[$topicKey])) {
                    $topics[$topicKey] = [
                        'topic' => $topicName,
                        'subject_slug' => $subSlug,
                        'subject_name' => $subName,
                        'subject_bn' => $subBn,
                        'total' => 0,
                        'papers_count' => 0,
                        'latest_paper' => $paperNum,
                        'by_paper' => [],
                    ];
                }
                $topics[$topicKey]['total']++;
                if ($paperNum > $topics[$topicKey]['latest_paper']) {
                    $topics[$topicKey]['latest_paper'] = $paperNum;
                }
                if (! isset($topics[$topicKey]['by_paper'][$paperNum])) {
                    $topics[$topicKey]['papers_count']++;
                }
                $topics[$topicKey]['by_paper'][$paperNum] = ($topics[$topicKey]['by_paper'][$paperNum] ?? 0) + 1;
            }

            // Keep papers with questions, sorted 10th -> 50th
            $papers = collect($paperMeta)
                ->filter(fn (array $p): bool => $p['total'] > 0)
                ->sortBy('number')
                ->values()
                ->all();

            $subjectList = collect($subjects)
                ->sortByDesc('total')
                ->values()
                ->all();

            $topicList = collect($topics)
                ->sortByDesc('total')
                ->take(120)
                ->values()
                ->all();

            return [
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
        });

        return response()->json($payload);
    }
}
