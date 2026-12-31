<?php

namespace App\Services;

use App\Http\Controllers\Api\V1\StatsController;
use App\Models\SessionAnswer;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The weekly progress report of a Pro student: the last 7 days against the week before, weak topics,
 * the estimated preliminary score and a plan for the next week. Null when they did not practise for two weeks.
 */
class WeeklyReports
{
    /**
     * @return array<string, mixed>|null
     */
    public static function for(User $user): ?array
    {
        $since = now()->subDays(7);
        $week = SessionAnswer::query()->where('user_id', $user->id)->where('created_at', '>=', $since);
        $answered = (clone $week)->count();
        $before = SessionAnswer::query()->where('user_id', $user->id)->whereBetween('created_at', [now()->subDays(14), $since])->count();
        if ($answered === 0 && $before === 0) {
            return null;
        }
        $correct = (clone $week)->where('is_correct', true)->count();
        $days = (clone $week)->get(['created_at'])->map(fn ($answer) => $answer->created_at->timezone('Asia/Dhaka')->toDateString())->unique()->count();

        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);
        $stats = app(StatsController::class)->show($request)->getData(true);

        $weak = collect($stats['weak_topics'] ?? [])->take(3)->map(fn (array $topic): array => [
            'name' => $topic['topic'],
            'subject' => $topic['subject']['name_bn'] ?? $topic['subject']['name'] ?? '',
            'accuracy' => $topic['accuracy'],
            'url' => '/app/practice/session?mode=drill&subject='.($topic['subject']['slug'] ?? '').'&exam=bcs-general',
        ])->all();

        $prelim = Setting::get('exam_prelim_date');
        $daysToPrelim = $prelim ? (int) now('Asia/Dhaka')->startOfDay()->diffInDays(Carbon::parse((string) $prelim, 'Asia/Dhaka'), false) : null;

        return [
            'answered' => $answered,
            'before' => $before,
            'accuracy' => $answered > 0 ? (int) round($correct / $answered * 100) : null,
            'days' => $days,
            'streak' => $stats['streak']['current'] ?? null,
            'score' => $stats['expected_score'] ?? null,
            'weak' => $weak,
            'goal' => (int) (Setting::get('daily_goal') ?: 20),
            'days_to_prelim' => $daysToPrelim !== null && $daysToPrelim > 0 ? $daysToPrelim : null,
        ];
    }
}
