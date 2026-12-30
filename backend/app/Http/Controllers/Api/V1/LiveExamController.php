<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\LiveExamConfirmationMail;
use App\Models\LiveExam;
use App\Models\LiveExamInterest;
use App\Models\LiveExamRegistration;
use App\Models\LiveExamSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
            ->with('modelTest')
            ->withCount(['registrations', 'submissions'])
            ->firstOrFail();

        $user = $request->user('sanctum');
        $token = $request->query('token') ?: $request->header('X-Live-Token');

        $reg = $this->resolveRegistration($exam, $user, $token);
        $sub = $this->resolveSubmission($exam, $user, $reg);

        $visitorId = $this->visitorId($request);

        return response()->json([
            'live_exam' => [
                ...$this->serializeExam($exam, $reg, $sub),
                'sections' => $exam->sections(),
                'duration_minutes' => (int) ($exam->modelTest?->duration_minutes ?? $exam->starts_at->diffInMinutes($exam->ends_at)),
                'question_count' => count($exam->modelTest?->questions_data ?? []),
                'participants' => $exam->registrations_count,
                'interested_count' => $exam->interests()->count(),
                'is_interested' => $this->interestQuery($exam->id, $user?->id, $visitorId)?->exists() ?? false,
            ],
            'server_now' => now()->toIso8601String(),
            'server_time' => now()->toIso8601String(),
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
            // Off by default (services.live_exam.confirmation_email): only the 1-hour reminder is emailed.
            if (config('services.live_exam.confirmation_email')) {
                Mail::to($registration->email)->send(new LiveExamConfirmationMail($exam, $registration));
                $registration->forceFill(['confirmation_sent_at' => now()])->save();
            }
        } catch (\Throwable $e) {
            Log::warning('Failed sending live exam confirmation email: '.$e->getMessage(), [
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
            'message' => 'Registration confirmed! We will email you a reminder 1 hour before the exam.',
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

        if (! $reg->started_at) {
            $reg->forceFill(['started_at' => now()])->save();
        }

        $test = $exam->modelTest;
        // Answers and explanations are never sent here: they come with the result after the exam ends.
        $questions = collect($test->questions_data ?? [])->map(function (array $q): array {
            return [
                'id' => $q['id'] ?? $q['ref'] ?? $q['number'],
                'number' => $q['number'] ?? null,
                'section' => $q['section'] ?? $q['subject_slug'] ?? $q['subject']['slug'] ?? null,
                'lang' => $q['lang'] ?? null,
                'body' => $q['body'] ?? '',
                'options' => $q['options'] ?? [],
                'subject' => $q['subject'] ?? null,
                'subject_name' => $q['subject']['name'] ?? $q['subject_name'] ?? 'General',
            ];
        })->values();

        return response()->json([
            'live_exam' => $this->serializeExam($exam, $reg, null),
            'remaining_seconds' => max(1, now()->diffInSeconds($exam->ends_at, false)),
            'server_time' => now()->toIso8601String(),
            'sections' => $exam->sections(),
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
        $userAnswers = is_array($userAnswers) ? $userAnswers : [];
        $usedSeconds = max(0, (int) $request->input('used_seconds', 0));
        if ($reg->started_at) {
            // Time taken is measured on the server: from opening the paper to submitting (at most until the end).
            $usedSeconds = max(0, (int) $reg->started_at->diffInSeconds(now()->min($exam->ends_at), false));
        }
        $usedSeconds = min($usedSeconds, max(0, (int) $exam->starts_at->diffInSeconds($exam->ends_at)));

        $correctCount = 0;
        $wrongCount = 0;
        $skippedCount = 0;
        $neg = $exam->negativeMark();
        $sectionScores = [];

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
            $section = (string) ($q['section'] ?? $q['subject_slug'] ?? $q['subject']['slug'] ?? 'general');
            $sectionScores[$section] ??= ['correct' => 0, 'wrong' => 0, 'skipped' => 0, 'total' => 0, 'score' => 0];
            $sectionScores[$section]['total']++;

            if ($chosen === null) {
                $skippedCount++;
                $sectionScores[$section]['skipped']++;
            } elseif ($chosen === $correctAns) {
                $correctCount++;
                $sectionScores[$section]['correct']++;
            } else {
                $wrongCount++;
                $sectionScores[$section]['wrong']++;
            }
        }

        foreach ($sectionScores as $section => $row) {
            $sectionScores[$section]['score'] = round($row['correct'] - $row['wrong'] * $neg, 2);
        }

        $score = round($correctCount - ($wrongCount * $neg), 2);

        try {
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
                'section_scores' => $sectionScores,
                'used_seconds' => $usedSeconds,
                'submitted_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A double tap (or the auto-submit racing the button): the first one counts.
            $existing = $this->resolveSubmission($exam, $user, $reg);

            return response()->json([
                'already_submitted' => true,
                'submission' => $this->submissionSummary($existing),
                'results_at' => $exam->results_at->toIso8601String(),
            ]);
        }

        return response()->json([
            'already_submitted' => false,
            'submission' => $this->submissionSummary($submission),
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
            ->with('modelTest')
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

        $top = $leaderboard->take(10)->map(fn (array $row): array => [
            'rank' => $row['rank'], 'name' => $row['name'], 'score' => $row['score'], 'is_me' => $row['is_me'],
        ])->values();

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
                'section_scores' => $this->sectionBreakdown($exam, $mySub),
                'submitted_at' => $mySub->submitted_at?->toIso8601String(),
            ] : null,
            'sections' => $exam->sections(),
            'negative_mark' => $exam->negativeMark(),
            'top' => $top,
            'leaderboard' => $leaderboard,
            'is_pro' => $user->isPro(),
            // Full solutions (correct answer, explanation, my answer) are Pro, and only after the exam ends.
            'review_locked' => $mySub !== null && now()->gt($exam->ends_at) && ! $user->isPro(),
            'review' => $mySub && now()->gt($exam->ends_at) && $user->isPro() ? $this->review($exam, $mySub) : null,
        ]);
    }

    /**
     * "Interested" click from the blog, dashboard, landing page or popup (guests too). One per user or visitor per exam.
     * Without a slug it counts for the current or next live exam.
     */
    public function interest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:140'],
            'source' => ['nullable', 'string', 'max:40'],
            'visitor_id' => ['nullable', 'string', 'max:64'],
        ]);

        $exam = filled($validated['slug'] ?? null)
            ? LiveExam::query()->published()->where('slug', $validated['slug'])->firstOrFail()
            : $this->nextExam();

        $user = $request->user('sanctum');
        $visitorId = $this->visitorId($request) ?? ($validated['visitor_id'] ?? null);
        $existing = $this->interestQuery($exam?->id, $user?->id, $visitorId);

        if (! $existing || ! $existing->exists()) {
            LiveExamInterest::query()->create([
                'live_exam_id' => $exam?->id,
                'user_id' => $user?->id,
                'visitor_id' => $visitorId,
                'source' => $validated['source'] ?? null,
            ]);
        } elseif ($user) {
            $existing->whereNull('user_id')->update(['user_id' => $user->id]);
        }

        Cache::forget('live-exams:spotlight');

        return response()->json([
            'interested' => true,
            'slug' => $exam?->slug,
            'count' => LiveExamInterest::query()->where('live_exam_id', $exam?->id)->count(),
        ]);
    }

    /**
     * The current or next live exam, and the last one's top 5 for 24 hours after its results: for dashboard and blog banners.
     */
    public function spotlight(): JsonResponse
    {
        $data = Cache::remember('live-exams:spotlight', 60, function (): array {
            $next = $this->nextExam();
            $last = LiveExam::query()->published()
                ->where('results_at', '<=', now())
                ->where('results_at', '>=', now()->subDay())
                ->orderByDesc('results_at')
                ->first();

            if ($last && $last->submissions()->whereNull('rank')->exists()) {
                $last->computeRanks();
            }

            return [
                'next' => $next ? [
                    'slug' => $next->slug,
                    'title' => $next->title,
                    'starts_at' => $next->starts_at->toIso8601String(),
                    'ends_at' => $next->ends_at->toIso8601String(),
                    'duration_minutes' => (int) $next->starts_at->diffInMinutes($next->ends_at),
                    'question_count' => (int) ($next->modelTest?->total_questions ?? 0),
                    'participants' => $next->registrations()->count(),
                    'interested_count' => $next->interests()->count(),
                ] : null,
                'live_now' => $next?->phase() === 'live',
                'last' => $last ? [
                    'slug' => $last->slug,
                    'title' => $last->title,
                    'ended_at' => $last->ends_at->toIso8601String(),
                    'total' => $last->submissions()->count(),
                    'top' => $last->submissions()
                        ->whereNotNull('rank')
                        ->orderBy('rank')
                        ->orderBy('used_seconds')
                        ->limit(5)
                        ->get(['name', 'score', 'rank'])
                        ->map(fn (LiveExamSubmission $s): array => ['rank' => $s->rank, 'name' => $s->name, 'score' => (float) $s->score])
                        ->values()
                        ->all(),
                ] : null,
            ];
        });

        return response()->json([...$data, 'server_time' => now()->toIso8601String()]);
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

    /** The live exam running now, else the next one to start (weekly exams first when two start together). */
    private function nextExam(): ?LiveExam
    {
        return LiveExam::query()->published()
            ->with('modelTest:id,total_questions,duration_minutes')
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->orderByRaw("CASE WHEN slug LIKE 'weekly-%' THEN 0 ELSE 1 END")
            ->first();
    }

    private function visitorId(Request $request): ?string
    {
        $id = $request->header('X-Visitor-Id');

        return is_string($id) && $id !== '' && strlen($id) <= 64 ? $id : null;
    }

    /**
     * @return Builder<LiveExamInterest>|null
     */
    private function interestQuery(?int $examId, ?int $userId, ?string $visitorId)
    {
        if (! $userId && ! $visitorId) {
            return null;
        }

        return LiveExamInterest::query()
            ->where('live_exam_id', $examId)
            ->where(function ($q) use ($userId, $visitorId): void {
                if ($userId) {
                    $q->orWhere('user_id', $userId);
                }
                if ($visitorId) {
                    $q->orWhere('visitor_id', $visitorId);
                }
            });
    }

    /**
     * @return list<array{slug: string, nameBn: string, correct: int, wrong: int, skipped: int, total: int, score: float}>
     */
    private function sectionBreakdown(LiveExam $exam, LiveExamSubmission $sub): array
    {
        $scores = $sub->section_scores ?? [];

        return collect($exam->sections())->map(fn (array $section): array => [
            'slug' => $section['slug'],
            'nameBn' => $section['nameBn'],
            'correct' => (int) ($scores[$section['slug']]['correct'] ?? 0),
            'wrong' => (int) ($scores[$section['slug']]['wrong'] ?? 0),
            'skipped' => (int) ($scores[$section['slug']]['skipped'] ?? $section['count']),
            'total' => (int) ($scores[$section['slug']]['total'] ?? $section['count']),
            'score' => (float) ($scores[$section['slug']]['score'] ?? 0),
        ])->values()->all();
    }

    /**
     * Every question with the correct answer, the explanation and what I chose.
     *
     * @return list<array<string, mixed>>
     */
    private function review(LiveExam $exam, LiveExamSubmission $sub): array
    {
        $answers = $sub->answers ?? [];

        return collect($exam->modelTest?->questions_data ?? [])->map(function (array $q) use ($answers): array {
            $id = (string) ($q['id'] ?? $q['ref'] ?? $q['number']);
            $chosen = $answers[$id] ?? (isset($q['number']) ? ($answers[(string) $q['number']] ?? null) : null);

            return [
                'id' => $id,
                'number' => $q['number'] ?? null,
                'section' => $q['section'] ?? $q['subject_slug'] ?? null,
                'body' => $q['body'] ?? '',
                'options' => $q['options'] ?? [],
                'answer_index' => (int) ($q['answer'] ?? $q['answer_index'] ?? 0),
                'explanation' => $q['explanation'] ?? null,
                'my_answer' => $chosen === null || $chosen === '' ? null : (int) $chosen,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function submissionSummary(?LiveExamSubmission $sub): ?array
    {
        return $sub ? [
            'score' => (float) $sub->score,
            'correct' => $sub->correct,
            'wrong' => $sub->wrong,
            'unanswered' => $sub->unanswered,
            'section_scores' => $sub->section_scores,
            'used_seconds' => $sub->used_seconds,
            'submitted_at' => $sub->submitted_at?->toIso8601String(),
        ] : null;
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
            'negative_mark' => $exam->negativeMark(),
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
                'section_scores' => $sub->section_scores,
                'rank' => now()->gte($exam->results_at) ? $sub->rank : null,
                'submitted_at' => $sub->submitted_at?->toIso8601String(),
            ] : null,
        ];
    }
}
