<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Services\PastPapers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/**
 * "52nd BCS Target" subject exam (Pro): previous BCS questions from every topic of one subject,
 * each topic's share following how many questions it is expected to bring in the 52nd BCS.
 */
class BcsTargetExamController extends Controller
{
    public function show(Request $request, string $subject): JsonResponse
    {
        /** @var array<string, array<string, list<string>>> $topics */
        $topics = collect(File::json(resource_path('data/bcs-target.json')))
            ->filter(fn (array $groups, string $key): bool => str_starts_with($key, "{$subject}/"));
        abort_if($topics->isEmpty(), 404);

        $user = $request->user('sanctum');
        abort_if(! $user, 401, 'Log in first.');
        abort_if(! $user->isPro(), 402, 'Pro needed.');

        $count = max(10, min(100, (int) $request->query('count', 30)));

        /** @var array<string, float> $forecast */
        $forecast = File::json(resource_path('data/bcs-target-forecast.json'));

        $topicByRef = [];
        foreach ($topics as $key => $groups) {
            foreach (collect($groups)->flatten() as $ref) {
                $topicByRef[$ref] ??= substr($key, strlen($subject) + 1);
            }
        }

        // One item per distinct question; the same question in several papers is kept once.
        $items = Question::query()
            ->live()
            ->with('subject')
            ->whereIn('ref', array_keys($topicByRef))
            ->get()
            ->sortByDesc(fn (Question $question): int => (int) $question->source)
            ->groupBy(fn (Question $question): string => PastPapers::textKey($question->body.collect($question->options)->sort()->implode('')))
            ->map(fn (Collection $same): array => [
                ...(new QuestionResource($same->first()))->revealAnswer()->resolve(),
                'topic' => $topicByRef[$same->first()->ref],
                'paper' => PastPapers::label((int) $same->first()->source),
                'also_in' => $same->skip(1)->map(fn (Question $question): array => PastPapers::label((int) $question->source))->values(),
                'papers' => $same->map(fn (Question $question): int => (int) $question->source)->unique()->values(),
            ])
            ->values();

        $pools = $items->groupBy('topic')->map(fn (Collection $pool): Collection => $pool->shuffle());
        $weights = $pools->keys()->mapWithKeys(fn (string $topic): array => [$topic => (float) ($forecast["{$subject}/{$topic}"] ?? 0)]);

        return response()->json([
            'questions' => $this->pick($pools, $weights, min($count, $items->count()))->shuffle()->values(),
        ]);
    }

    /**
     * Quotas proportional to the weights (at least one for every weighted topic), capped by what each topic has;
     * any shortfall is filled from the topics that still have questions.
     *
     * @param  Collection<string, Collection<int, array<string, mixed>>>  $pools
     * @param  Collection<string, float>  $weights
     * @return Collection<int, array<string, mixed>>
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

        return collect($quota)->flatMap(fn (int $q, string $topic): Collection => $pools[$topic]->take($q));
    }
}
