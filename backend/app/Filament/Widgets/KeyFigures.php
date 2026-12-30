<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\CountsPerDay;
use App\Models\PageView;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\SessionAnswer;
use App\Models\User;
use Filament\Widgets\Widget;

class KeyFigures extends Widget
{
    protected ?string $pollingInterval = null;

    use CountsPerDay;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.key-figures';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $today = $this->startOfToday();
        $lastMonth = now()->subDays(30);
        $liveSince = now()->subMinutes(5);

        $liveVisitors = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $liveSince))->distinct()->count('visitor_id');
        $liveUsers = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $liveSince)->whereNotNull('user_id'))->distinct()->count('user_id');

        $answers = User::excludeAnalyticsUser(SessionAnswer::query()->where('created_at', '>=', $lastMonth));
        $answered = (clone $answers)->count();
        $correct = (clone $answers)->where('is_correct', true)->count();

        return [
            'figures' => [
                'Live now (5m)' => number_format($liveVisitors).($liveUsers ? ' ('.number_format($liveUsers).' users)' : ''),
                'Page views today' => number_format(User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $today))->count()),
                'Active students today' => number_format(User::excludeAnalyticsUser(SessionAnswer::query()->whereNotNull('user_id')->where('created_at', '>=', $today))->distinct()->count('user_id')),
                'Sessions, 30 days' => number_format(User::excludeAnalyticsUser(PracticeSession::query()->where('created_at', '>=', $lastMonth))->count()),
                'Answers, 30 days' => number_format($answered),
                'Correct, 30 days' => ($answered ? round($correct / $answered * 100) : 0).'%',
                'Live questions' => number_format(Question::query()->live()->count()),
            ],
        ];
    }
}
