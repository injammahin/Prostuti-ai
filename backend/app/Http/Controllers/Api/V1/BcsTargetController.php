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
 * "52nd BCS Target": the previous BCS questions of one syllabus topic, newest paper first.
 */
class BcsTargetController extends Controller
{
    /** Topics of each subject open to everyone: the first ones in the file, which keeps the page's order. The rest need Pro. */
    private const FREE_TOPICS = 1;

    /**
     * A question asked in several papers with the same options is given once, with the other papers in `also_in`.
     * `groups` are the parts of the topic's notes it belongs to; `papers` the numbers of every BCS that asked it, oldest first.
     */
    public function show(Request $request, string $subject, string $topic): JsonResponse
    {
        /** @var array<string, array<string, list<string>>> $topics "subject/topic" => [part of the notes => question refs] */
        $topics = File::json(resource_path('data/bcs-target.json'));
        $groups = $topics["{$subject}/{$topic}"] ?? null;
        abort_if($groups === null, 404);

        $place = collect($topics)->keys()->filter(fn (string $key): bool => str_starts_with($key, "{$subject}/"))->values()->search("{$subject}/{$topic}");
        abort_if($place >= self::FREE_TOPICS && ! $request->user('sanctum')?->isPro(), 402, 'Pro needed.');

        $groupsByRef = [];
        foreach ($groups as $group => $refs) {
            foreach ($refs as $ref) {
                $groupsByRef[$ref][] = $group;
            }
        }

        return response()->json([
            'questions' => Question::query()
                ->live()
                ->with('subject')
                ->whereIn('ref', array_keys($groupsByRef))
                ->get()
                ->sortBy([
                    fn (Question $a, Question $b): int => (int) $b->source <=> (int) $a->source,
                    fn (Question $a, Question $b): int => $a->numberOnPaper() <=> $b->numberOnPaper(),
                ])
                ->groupBy(fn (Question $question): string => PastPapers::textKey($question->body.collect($question->options)->sort()->implode('')))
                ->map(fn (Collection $same): array => [
                    ...(new QuestionResource($same->first()))->revealAnswer()->resolve(),
                    'groups' => $same->flatMap(fn (Question $question): array => $groupsByRef[$question->ref])->unique()->values(),
                    'paper' => PastPapers::label((int) $same->first()->source),
                    'also_in' => $same->skip(1)->map(fn (Question $question): array => PastPapers::label((int) $question->source))->values(),
                    'papers' => $same->map(fn (Question $question): int => (int) $question->source)->unique()->sort()->values(),
                ])
                ->values(),
            'practice' => self::practice($subject, $topic),
        ]);
    }

    /**
     * New practice questions written for a topic (resources/data/target-practice/<subject>-<topic>.json), with answers.
     * They are not from any BCS paper, so they carry no paper and the page shows them apart from the previous questions.
     *
     * @return list<array<string, mixed>>
     */
    private static function practice(string $subject, string $topic): array
    {
        $file = resource_path("data/target-practice/{$subject}-{$topic}.json");
        if (! File::exists($file)) {
            return [];
        }

        return collect(File::json($file))
            ->values()
            ->map(fn (array $question, int $index): array => [
                'id' => "practice-{$subject}-{$topic}-".($index + 1),
                'practice' => true,
                'topic' => $topic,
                'difficulty' => $question['difficulty'] ?? null,
                'source' => null,
                'lang' => 'bn',
                'body' => $question['body'],
                'options' => $question['options'],
                'answer_index' => (int) $question['answer_index'],
                'explanation' => $question['explanation'] ?? null,
                'groups' => [$question['group']],
                'paper' => null,
                'also_in' => [],
                'papers' => [],
            ])
            ->all();
    }
}
