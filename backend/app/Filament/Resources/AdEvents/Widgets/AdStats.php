<?php

namespace App\Filament\Resources\AdEvents\Widgets;

use App\Models\AdEvent;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getColumns(): int
    {
        return 4;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $since = fn ($from, string $kind) => User::excludeAnalyticsUser(AdEvent::query()->where('kind', $kind)->where('created_at', '>=', $from));
        $today = now(config('app.student_timezone'))->startOfDay()->utc();
        $month = now()->subDays(30);

        $viewsToday = $since($today, 'view')->count();
        $clicksToday = $since($today, 'click')->count();
        $views = $since($month, 'view')->count();
        $clicks = $since($month, 'click')->count();
        $viewers = $since($month, 'view')->distinct()->count('visitor_id');
        $clickers = $since($month, 'click')->distinct()->count('visitor_id');
        $allClicks = User::excludeAnalyticsUser(AdEvent::query()->where('kind', 'click'))->count();

        return [
            Stat::make('Views today', number_format($viewsToday))
                ->description(number_format($views).' in 30 days · '.number_format($viewers).' people')
                ->icon(Heroicon::OutlinedEye)
                ->color('primary'),
            Stat::make('Clicks today', number_format($clicksToday))
                ->description(number_format($clicks).' in 30 days · '.number_format($clickers).' people')
                ->icon(Heroicon::OutlinedCursorArrowRays)
                ->color('success'),
            Stat::make('Click rate (30 days)', $views ? number_format($clicks / $views * 100, 2).'%' : '—')
                ->description('Clicks per banner view')
                ->icon(Heroicon::OutlinedChartBar)
                ->color('info'),
            Stat::make('All-time clicks', number_format($allClicks))
                ->description('Since tracking started')
                ->icon(Heroicon::OutlinedMegaphone)
                ->color('warning'),
        ];
    }
}
