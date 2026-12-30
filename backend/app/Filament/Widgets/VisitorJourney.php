<?php

namespace App\Filament\Widgets;

use App\Models\PageView;
use App\Models\SessionAnswer;
use App\Models\Subscriber;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** How far visitors of the last 30 days get: the biggest drop is the first thing to improve. */
class VisitorJourney extends Widget
{
    protected ?string $pollingInterval = null;

    protected static ?int $sort = 6;

    protected string $view = 'filament.widgets.visitor-journey';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return Cache::remember('admin:journey', now()->addMinutes(10), function (): array {
            $since = now()->subDays(30);

            $perVisitor = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $since))
                ->selectRaw('visitor_id, count(*) as views, count(distinct date(created_at)) as days')
                ->groupBy('visitor_id');
            $visits = DB::query()->fromSub($perVisitor, 'visitors')
                ->selectRaw('count(*) as visitors, sum(case when views > 1 then 1 else 0 end) as readers, sum(case when days > 1 then 1 else 0 end) as returned')
                ->first();

            $visitors = (int) $visits->visitors;
            $steps = [
                ['Visited the website', $visitors, 'Everyone who opened a page'],
                ['Opened a second page', (int) $visits->readers, 'Low? Add related links near the top of popular pages'],
                ['Came back another day', (int) $visits->returned, 'Low? Push the daily quiz, notices and email alerts'],
                ['Signed up', User::visibleInAnalytics()->where('created_at', '>=', $since)->count(), 'Low? Ask after a quiz result, not before'],
                ['Answered a question', User::excludeAnalyticsUser(SessionAnswer::query()->whereNotNull('user_id')->where('created_at', '>=', $since))->distinct()->count('user_id'), 'Signed-in students who practised'],
            ];

            return [
                'steps' => array_map(fn (array $step): array => [...$step, $visitors ? min(100, round($step[1] / $visitors * 100, 1)) : 0], $steps),
                'subscribers' => Subscriber::query()->where('created_at', '>=', $since)->count(),
            ];
        });
    }
}
