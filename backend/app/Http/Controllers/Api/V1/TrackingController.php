<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdEvent;
use App\Models\DailyQuizAttempt;
use App\Models\Feedback;
use App\Models\PageView;
use App\Models\SearchLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class TrackingController extends Controller
{
    /**
     * Record a page opened on the website.
     */
    public function pageView(Request $request): Response
    {
        $validated = $request->validate([
            'visitor_id' => ['required', 'string', 'max:36'],
            'path' => ['required', 'string', 'max:255'],
            'referrer' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user('sanctum') ?? $request->user('web');
        if ($user?->isHiddenFromAnalytics() || $this->isAutomated($request)) {
            return response()->noContent();
        }

        $userAgent = $request->userAgent();

        PageView::query()->create([
            'visitor_id' => $validated['visitor_id'],
            'user_id' => $user?->id,
            'path' => $validated['path'],
            'referrer' => $this->externalReferrer($validated['referrer'] ?? null, $request),
            'device' => PageView::deviceFrom($userAgent),
            'browser' => PageView::browserFrom($userAgent),
        ]);

        return response()->noContent();
    }

    /**
     * Record a house banner being seen on screen or clicked.
     */
    public function adEvent(Request $request): Response
    {
        $validated = $request->validate([
            'kind' => ['required', Rule::in(array_keys(AdEvent::KINDS))],
            'campaign' => ['required', Rule::in(array_keys(AdEvent::CAMPAIGNS))],
            'visitor_id' => ['required', 'string', 'max:36'],
            'path' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user('sanctum') ?? $request->user('web');
        if ($user?->isHiddenFromAnalytics() || $this->isAutomated($request)) {
            return response()->noContent();
        }

        $userAgent = $request->userAgent();

        AdEvent::query()->create([
            ...$validated,
            'user_id' => $user?->id,
            'device' => PageView::deviceFrom($userAgent),
            'browser' => PageView::browserFrom($userAgent),
        ]);

        return response()->noContent();
    }

    /**
     * Record what a visitor searched for and how many results they got.
     */
    public function search(Request $request): Response
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:120'],
            'source' => ['required', 'string', Rule::in(array_keys(SearchLog::SOURCES))],
            'results' => ['nullable', 'integer', 'min:0'],
            'visitor_id' => ['nullable', 'string', 'max:36'],
            'path' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user('sanctum') ?? $request->user('web');
        if ($user?->isHiddenFromAnalytics() || $this->isAutomated($request)) {
            return response()->noContent();
        }

        SearchLog::query()->create([
            ...$validated,
            'normalized' => SearchLog::normalize($validated['query']),
            'user_id' => $user?->id,
        ]);

        return response()->noContent();
    }

    /**
     * A review or feedback from a visitor or student (see Feedback::KINDS). "website" is a hidden field only bots fill.
     */
    public function feedback(Request $request): Response
    {
        $validated = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Feedback::KINDS))],
            'rating' => ['nullable', 'integer', 'between:1,5', Rule::requiredIf(in_array($request->input('kind'), ['site', 'exam', 'pro'], true))],
            'helpful' => ['nullable', 'boolean', Rule::requiredIf($request->input('kind') === 'page')],
            'category' => ['nullable', Rule::in(array_keys(Feedback::CATEGORIES)), Rule::requiredIf($request->input('kind') === 'feedback')],
            'message' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('kind') === 'feedback' || $request->filled('rating')), Rule::when($request->filled('rating'), ['min:5'])],
            'email' => ['nullable', 'email', 'max:255'],
            'context' => ['nullable', 'string', 'max:160'],
            'display_name' => ['nullable', 'string', 'max:60'],
            'path' => ['nullable', 'string', 'max:255'],
            'device' => ['nullable', Rule::in(['mobile', 'tablet', 'desktop'])],
            'visitor_id' => ['nullable', 'string', 'max:36'],
            'website' => ['prohibited'],
        ]);

        $user = $request->user('sanctum') ?? $request->user('web');
        // Only someone who really has Pro can review it.
        abort_if($validated['kind'] === 'pro' && ! ($user?->isPro() ?? false), 403, 'Only Pro users can review Pro.');
        if ($this->isAutomated($request)) {
            return response()->noContent();
        }

        Feedback::query()->create([
            ...$validated,
            'message' => filled($validated['message'] ?? null) ? trim($validated['message']) : null,
            'email' => $validated['email'] ?? $user?->email,
            'user_id' => $user?->id,
        ]);
        // A review written is a review asked: the popups never ask this account again.
        if ($user !== null && in_array($validated['kind'], ['site', 'pro'], true)) {
            $user->forceFill([
                'site_review_asked_at' => $user->site_review_asked_at ?? now(),
                ...($validated['kind'] === 'pro' ? ['pro_review_asked_at' => $user->pro_review_asked_at ?? now()] : []),
            ])->save();
        }

        return response()->noContent();
    }

    /**
     * Record a finished daily quiz (guests included).
     */
    public function dailyQuizCompleted(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:50'],
            'total' => ['required', 'integer', 'min:1', 'max:50'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'slot' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}-\d{2}-(am|pm)$/'],
            'source' => ['nullable', 'string', 'max:30'],
            'referrer' => ['nullable', 'string', 'max:255'],
        ]);
        $score = min($validated['score'], $validated['total']);

        $user = $request->user('sanctum');
        if ($user?->isHiddenFromAnalytics()) {
            return response()->json(['ok' => true]);
        }

        $who = $user?->name ?? 'A guest';
        $userAgent = $request->userAgent();
        $visitorId = $request->header('X-Visitor-Id');
        $referrerHost = $this->externalReferrer($validated['referrer'] ?? null, $request);

        DailyQuizAttempt::query()->create([
            'user_id' => $user?->id,
            'visitor_id' => is_string($visitorId) && strlen($visitorId) <= 36 ? $visitorId : null,
            'slot' => $validated['slot'] ?? DailyQuizAttempt::slotFor(),
            'score' => $score,
            'total' => $validated['total'],
            'seconds' => $validated['seconds'] ?? null,
            'source' => DailyQuizAttempt::sourceFrom($validated['source'] ?? null, $referrerHost, $userAgent),
            'referrer' => $referrerHost,
            'device' => PageView::deviceFrom($userAgent),
            'browser' => PageView::browserFrom($userAgent),
            'ip' => $request->ip(),
        ]);

        ActivityLog::record(
            'daily_quiz.completed',
            "{$who} scored {$score}/{$validated['total']} on the daily quiz",
            $user,
            ['score' => $score, 'total' => $validated['total'], 'seconds' => $validated['seconds'] ?? null],
            $request,
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Bots are answered as usual but not counted, so the dashboard shows real people only:
     * a bot's user agent, or a call that did not come from our own pages
     * (browsers always send the page's origin with a POST; spam scripts calling the address directly do not).
     */
    private function isAutomated(Request $request): bool
    {
        if (PageView::isBot($request->userAgent())) {
            return true;
        }

        $from = $request->headers->get('Origin') ?: $request->headers->get('Referer');

        return ! $from || ! in_array(parse_url($from, PHP_URL_HOST), $this->ownHosts($request), true);
    }

    /**
     * @return list<string>
     */
    private function ownHosts(Request $request): array
    {
        return array_values(array_filter([
            parse_url((string) config('app.frontend_url'), PHP_URL_HOST),
            parse_url((string) config('seo.site'), PHP_URL_HOST),
            $request->getHost(),
        ]));
    }

    /**
     * Keep only referrers from other websites (where visitors came from).
     */
    private function externalReferrer(?string $referrer, Request $request): ?string
    {
        if (! $referrer) {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        return $host && ! in_array($host, $this->ownHosts($request), true) ? $host : null;
    }
}
