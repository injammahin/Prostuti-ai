<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\LiveExamConfirmationMail;
use App\Models\LiveExam;
use App\Models\LiveExamRegistration;
use App\Models\LiveExamSubmission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LiveExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $exams = LiveExam::query()
            ->published()
            ->with('modelTest:id,title,title_bn,slug,exam_slug,duration_minutes,total_marks,negative_marking,total_questions')
            ->withCount(['registrations', 'submissions'])
            ->orderByDesc('starts_at')
            ->get()
            ->map(function (LiveExam $exam) use ($user): array {
                $sub = $user
                    ? $exam->submissions()->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->first()
                    : null;
                $reg = $user
                    ? $exam->registrations()->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->first()
                    : null;

                return $this->serializeExam($exam, $reg, $sub);
            });

        return response()->json(['live_exams' => $exams]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $exam = LiveExam::query()
            ->published()
            ->where('slug', $slug)
            ->with('modelTest:id,title,title_bn,slug,exam_slug,duration_minutes,total_marks,negative_marking,total_questions,syllabus')
            ->withCount(['registrations', 'submissions'])
            ->firstOrFail();

        $user = $request->user('sanctum');
        $token = $request->query('token') ?: $request->header('X-Live-Token');

        $reg = $this->resolveRegistration($exam, $user, $token);
        $sub = $this->resolveSubmission($exam, $user, $reg);

        return response()->json([
            'live_exam' => $this->serializeExam($exam, $reg, $sub),
            'server_now' => now()->toIso8601String(),
        ]);
    }

    public function register(Request $request, string $slug): JsonResponse
    {
        $exam = LiveExam::query()
            ->published()
            ->where('slug', $slug)
            ->with('modelTest')
            ->firstOrFail();

        if (! $exam->registration_open && $exam->phase() !== 'live') {
            return response()->json(['message' => 'Registration is closed for this live exam.'], 422);
        }

        if ($exam->phase() === 'awaiting_results' || $exam->phase() === 'completed') {
            return response()->json(['message' => 'This live exam has already ended.'], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $authUser = $request->user('sanctum');
        $linkedUserId = $authUser?->id ?? User::query()->where('email', $email)->value('id');

        $existing = LiveExamRegistration::query()
            ->where('live_exam_id', $exam->id)
            ->where('email', $email)
            ->first();

        if ($existing) {
            if ($linkedUserId && ! $existing->user_id) {
                $existing->user_id = $linkedUserId;
                $existing->save();
            }

            return response()->json([
                'already_registered' => true,
                'registration' => [
                    'name' => $existing->name,
                    'email' => $existing->email,
                    'token' => $existing->token,
                    'registered_at' => $existing->registered_at?->toIso8601String(),
                ],
                'message' => 'You are already registered for this live exam.',
            ]);
        }

        $registration = LiveExamRegistration::query()->create([
            'live_exam_id' => $exam->id,
            'user_id' => $linkedUserId,
            'name' => trim($validated['name']),
            'email' => $email,
            'phone' => filled($validated['phone'] ?? null) ? trim($validated['phone']) : null,
            'token' => Str::random(48),
            'registered_at' => now(),
        ]);

        try {
            Mail::to($registration->email)->send(new LiveExamConfirmationMail($exam, $registration));
            $registration->forceFill(['confirmation_sent_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::warning('Failed sending live exam confirmation email: ' . $e->getMessage(), [
                'live_exam_id' => $exam->id,
                'email' => $registration->email,
            ]);
        }

        return response()->json([
            'already_registered' => false,
            'registration' => [
                'name' => $registration->name,
                'email' => $registration->email,
                'token' => $registration->token,
                'registered_at' => $registration->registered_at?->toIso8601String(),
            ],
            'message' => 'Registration confirmed! Check your email for the exam details.',
        ], 201);
    }

    public function questions(Request $request, string $slug): JsonResponse
    {
        $exam = LiveExam::query()
            ->published()
            ->where('slug', $slug)
            ->with('modelTest')
            ->firstOrFail();

        $phase = $exam->phase();
        if ($phase !== 'live') {
            return response()->json([
                'message' => $phase === 'upcoming'
                    ? 'The live exam has not started yet.'
                    : 'This live exam has already ended.',
                'phase' => $phase,
            ], 422);
        }

        $user = $request->user('sanctum');
        $token = $request->query('token') ?: $request->header('X-Live-Token');
        $reg = $this->resolveRegistration($exam, $user, $token);

        if (! $reg && $user) {
            $reg = LiveExamRegistration::query()->firstOrCreate(
                ['live_exam_id' => $exam->id, 'email' => mb_strtolower($user->email)],
                [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'token' => Str::random(48),
                    'registered_at' => now(),
                ]
            );
        }

        if (! $reg) {
            return response()->json(['message' => 'Please register first to enter the live exam.'], 403);
        }

        $existingSub = $this->resolveSubmission($exam, $user, $reg);
        if ($existingSub) {
            return response()->json([
                'already_submitted' => true,
                'submission' => [
                    'score' => (float) $existingSub->score,
                    'correct' => $existingSub->correct,
                    'wrong' => $existingSub->wrong,
                    'unanswered' => $existingSub->unanswered,
                    'used_seconds' => $existingSub->used_seconds,
                    'submitted_at' => $existingSub->submitted_at?->toIso8601String(),
                ],
                'results_at' => $exam->results_at->toIso8601String(),
            ]);
        }

        $test = $exam->modelTest;
        $questions = collect($test->questions_data ?? [])->map(function (array $q): array {
            return [
                'id' => $q['id'] ?? $q['ref'] ?? $q['number'],
                'number' => $q['number'] ?? null,
                'body' => $q['body'] ?? '',
                'options' => $q['options'] ?? [],
                'subject' => $q['subject'] ?? null,
                'subject_name' => $q['subject']['name'] ?? $q['subject_name'] ?? 'General',
            ];
        })->values();

        return response()->json([
            'live_exam' => $this->serializeExam($exam, $reg, null),
            'remaining_seconds' => max(1, now()->diffInSeconds($exam->ends_at, false)),
            'questions' => $questions,
        ]);
    }

    public function submit(Request $request, string $slug): JsonResponse
    {
        $exam = LiveExam::query()
            ->published()
            ->where('slug', $slug)
            ->with('modelTest')
            ->firstOrFail();

        if ($exam->phase() === 'upcoming') {
            return response()->json(['message' => 'Exam has not started yet.'], 422);
        }

        // Allow a 2-minute grace window after ends_at for auto-submit at deadline
        if (now()->gt($exam->ends_at->copy()->addMinutes(2))) {
            return response()->json(['message' => 'Submission window has closed.'], 422);
        }

        $user = $request->user('sanctum');
        $token = $request->input('token') ?: $request->header('X-Live-Token');
        $reg = $this->resolveRegistration($exam, $user, $token);

        if (! $reg) {
            return response()->json(['message' => 'Registration not found for this live exam.'], 403);
        }

        $existing = $this->resolveSubmission($exam, $user, $reg);
        if ($existing) {
            return response()->json([
                'already_submitted' => true,
                'submission' => [
                    'score' => (float) $existing->score,
                    'correct' => $existing->correct,
                    'wrong' => $existing->wrong,
                    'unanswered' => $existing->unanswered,
                    'used_seconds' => $existing->used_seconds,
                    'submitted_at' => $existing->submitted_at?->toIso8601String(),
                ],
                'results_at' => $exam->results_at->toIso8601String(),
            ]);
        }

        $test = $exam->modelTest;
        $questions = $test->questions_data ?? [];
        $userAnswers = $request->input('answers', []);
        $usedSeconds = max(0, (int) $request->input('used_seconds', 0));

        $correctCount = 0;
        $wrongCount = 0;
        $skippedCount = 0;
        $neg = (float) $test->negative_marking;

        foreach ($questions as $q) {
            $qId = (string) ($q['id'] ?? $q['ref'] ?? $q['number']);
            $numKey = isset($q['number']) ? (string) $q['number'] : null;
            $chosen = null;

            if (isset($userAnswers[$qId]) && $userAnswers[$qId] !== null && $userAnswers[$qId] !== '') {
                $chosen = (int) $userAnswers[$qId];
            } elseif ($numKey !== null && isset($userAnswers[$numKey]) && $userAnswers[$numKey] !== null && $userAnswers[$numKey] !== '') {
                $chosen = (int) $userAnswers[$numKey];
            }

            $correctAns = (int) ($q['answer'] ?? $q['answer_index'] ?? 0);

            if ($chosen === null) {
                $skippedCount++;
            } elseif ($chosen === $correctAns) {
                $correctCount++;
            } else {
                $wrongCount++;
            }
        }

        $score = round($correctCount - ($wrongCount * $neg), 2);

        $submission = LiveExamSubmission::query()->create([
            'live_exam_id' => $exam->id,
            'registration_id' => $reg->id,
            'user_id' => $user?->id ?? $reg->user_id,
            'name' => $reg->name,
            'email' => $reg->email,
            'answers' => $userAnswers,
            'score' => $score,
            'correct' => $correctCount,
            'wrong' => $wrongCount,
            'unanswered' => $skippedCount,
            'used_seconds' => $usedSeconds,
            'submitted_at' => now(),
        ]);

        return response()->json([
            'already_submitted' => false,
            'submission' => [
                'score' => (float) $submission->score,
                'correct' => $submission->correct,
                'wrong' => $submission->wrong,
                'unanswered' => $submission->unanswered,
                'used_seconds' => $submission->used_seconds,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
            ],
            'results_at' => $exam->results_at->toIso8601String(),
        ], 201);
    }

    public function rank(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $this->linkUserRecords($user);

        $exam = LiveExam::query()
            ->published()
            ->where('slug', $slug)
            ->with('modelTest:id,title,title_bn,slug,exam_slug,duration_minutes,total_marks,negative_marking,total_questions')
            ->withCount(['registrations', 'submissions'])
            ->firstOrFail();

        $resultsPublished = now()->gte($exam->results_at);
        if ($resultsPublished && $exam->submissions()->whereNull('rank')->exists()) {
            $exam->computeRanks();
        }

        $totalParticipants = $exam->submissions()->count();
        $mySub = $exam->submissions()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email)))
            ->first();

        $leaderboard = $resultsPublished
            ? $exam->submissions()
                ->orderByRaw('COALESCE(`rank`, 999999) asc')
                ->orderByDesc('score')
                ->orderBy('used_seconds')
                ->limit(50)
                ->get(['id', 'name', 'score', 'correct', 'wrong', 'used_seconds', 'rank'])
                ->map(fn (LiveExamSubmission $s): array => [
                    'rank' => $s->rank,
                    'name' => $s->name,
                    'score' => (float) $s->score,
                    'correct' => $s->correct,
                    'wrong' => $s->wrong,
                    'used_seconds' => $s->used_seconds,
                    'is_me' => $mySub && $mySub->id === $s->id,
                ])
            : collect();

        $percentile = null;
        if ($resultsPublished && $mySub && $mySub->rank && $totalParticipants > 0) {
            $percentile = round((($totalParticipants - $mySub->rank + 1) / $totalParticipants) * 100, 1);
        }

        return response()->json([
            'live_exam' => $this->serializeExam($exam, null, $mySub),
            'results_published' => $resultsPublished,
            'total_participants' => $totalParticipants,
            'my_submission' => $mySub ? [
                'name' => $mySub->name,
                'email' => $mySub->email,
                'rank' => $resultsPublished ? $mySub->rank : null,
                'score' => (float) $mySub->score,
                'correct' => $mySub->correct,
                'wrong' => $mySub->wrong,
                'unanswered' => $mySub->unanswered,
                'used_seconds' => $mySub->used_seconds,
                'percentile' => $percentile,
                'submitted_at' => $mySub->submitted_at?->toIso8601String(),
            ] : null,
            'leaderboard' => $leaderboard,
        ]);
    }

    public function myHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->linkUserRecords($user);

        $email = mb_strtolower($user->email);

        $exams = LiveExam::query()
            ->published()
            ->with('modelTest:id,title,title_bn,slug,exam_slug,duration_minutes,total_marks,negative_marking,total_questions')
            ->withCount(['registrations', 'submissions'])
            ->orderByDesc('starts_at')
            ->get()
            ->map(function (LiveExam $exam) use ($user, $email): array {
                $reg = $exam->registrations()
                    ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $email))
                    ->first();
                $sub = $exam->submissions()
                    ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $email))
                    ->first();

                if ($sub && now()->gte($exam->results_at) && $sub->rank === null) {
                    $exam->computeRanks();
                    $sub->refresh();
                }

                return $this->serializeExam($exam, $reg, $sub);
            });

        return response()->json(['live_exams' => $exams]);
    }

    private function linkUserRecords(User $user): void
    {
        $email = mb_strtolower($user->email);
        LiveExamRegistration::query()
            ->where('email', $email)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        LiveExamSubmission::query()
            ->where('email', $email)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);
    }

    private function resolveRegistration(LiveExam $exam, ?User $user, ?string $token): ?LiveExamRegistration
    {
        if (filled($token)) {
            $byToken = $exam->registrations()->where('token', $token)->first();
            if ($byToken) {
                return $byToken;
            }
        }

        if ($user) {
            return $exam->registrations()
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email)))
                ->first();
        }

        return null;
    }

    private function resolveSubmission(LiveExam $exam, ?User $user, ?LiveExamRegistration $reg): ?LiveExamSubmission
    {
        if ($reg) {
            $byReg = $exam->submissions()
                ->where(fn ($q) => $q->where('registration_id', $reg->id)->orWhere('email', $reg->email))
                ->first();
            if ($byReg) {
                return $byReg;
            }
        }

        if ($user) {
            return $exam->submissions()
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email)))
                ->first();
        }

        return null;
    }

    private function serializeExam(LiveExam $exam, ?LiveExamRegistration $reg, ?LiveExamSubmission $sub): array
    {
        $test = $exam->modelTest;

        return [
            'id' => $exam->id,
            'slug' => $exam->slug,
            'title' => $exam->title,
            'title_bn' => $exam->title_bn,
            'description' => $exam->description,
            'phase' => $exam->phase(),
            'starts_at' => $exam->starts_at?->toIso8601String(),
            'ends_at' => $exam->ends_at?->toIso8601String(),
            'results_at' => $exam->results_at?->toIso8601String(),
            'registration_open' => (bool) $exam->registration_open,
            'registrations_count' => $exam->registrations_count ?? $exam->registrations()->count(),
            'submissions_count' => $exam->submissions_count ?? $exam->submissions()->count(),
            'model_test' => $test ? [
                'id' => $test->id,
                'slug' => $test->slug,
                'title' => $test->title,
                'title_bn' => $test->title_bn,
                'exam_slug' => $test->exam_slug,
                'duration_minutes' => $test->duration_minutes,
                'total_marks' => (float) $test->total_marks,
                'negative_marking' => (float) $test->negative_marking,
                'total_questions' => $test->total_questions,
            ] : null,
            'my_registration' => $reg ? [
                'name' => $reg->name,
                'email' => $reg->email,
                'token' => $reg->token,
                'registered_at' => $reg->registered_at?->toIso8601String(),
            ] : null,
            'my_submission' => $sub ? [
                'score' => (float) $sub->score,
                'correct' => $sub->correct,
                'wrong' => $sub->wrong,
                'unanswered' => $sub->unanswered,
                'used_seconds' => $sub->used_seconds,
                'rank' => now()->gte($exam->results_at) ? $sub->rank : null,
                'submitted_at' => $sub->submitted_at?->toIso8601String(),
            ] : null,
        ];
    }
}
