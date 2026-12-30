<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * "যে প্রশ্ন বারবার আসে": BCS preliminary questions asked in two or more different exams, by subject.
 * Built by scripts/content/repeated-questions/build.py. Without Pro only the first few of each subject come back.
 */
class RepeatedQuestionController extends Controller
{
    /** Questions of each subject open to everyone. */
    public const FREE_PER_SUBJECT = 5;

    public function index(Request $request): JsonResponse
    {
        $isPro = (bool) $request->user('sanctum')?->isPro();

        /** @var array{subjects: list<array{slug: string, nameBn: string, items: list<array<string, mixed>>}>} $data */
        $data = File::json(resource_path('data/repeated-questions.json'));

        $subjects = collect($data['subjects'])->map(fn (array $subject): array => [
            'slug' => $subject['slug'],
            'nameBn' => $subject['nameBn'],
            'count' => count($subject['items']),
            'locked_count' => $isPro ? 0 : max(0, count($subject['items']) - self::FREE_PER_SUBJECT),
            'items' => $isPro ? $subject['items'] : array_slice($subject['items'], 0, self::FREE_PER_SUBJECT),
        ]);

        return response()->json([
            'subjects' => $subjects->values(),
            'total' => $subjects->sum('count'),
            'free_per_subject' => self::FREE_PER_SUBJECT,
            'locked' => ! $isPro && $subjects->sum('locked_count') > 0,
        ]);
    }
}
