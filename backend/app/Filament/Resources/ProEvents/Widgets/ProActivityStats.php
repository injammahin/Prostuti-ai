<?php

namespace App\Filament\Resources\ProEvents\Widgets;

use App\Models\ProEvent;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProActivityStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getColumns(): int
    {
        return 4;
    }

    /**
     * The Pro funnel over the last 7 days: saw an offer, clicked it, opened the payment page, sent a TrxID.
     *
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $week = ProEvent::query()->where('created_at', '>=', now()->subDays(7));
        $people = fn (array $events): int => (clone $week)->whereIn('event', $events)->distinct()->count('visitor_id');

        $saw = $people(['popup_shown', 'nudge_view', 'locked_view']);
        $clicked = $people(['popup_click', 'nudge_click', 'locked_click', 'blog_pro_click', 'model_test_pro_click', 'ai_pro_click']);
        $opened = $people(['pro_page_view']);
        $sent = $people(['pro_submit']);
        $rate = fn (int $part, int $whole): string => $whole > 0 ? round($part / $whole * 100).'%' : '—';

        return [
            Stat::make('Saw a Pro offer', number_format($saw))
                ->description('People, last 7 days')
                ->icon(Heroicon::OutlinedEye),
            Stat::make('Clicked "Get Pro"', number_format($clicked))
                ->description($rate($clicked, $saw).' of those who saw it')
                ->icon(Heroicon::OutlinedCursorArrowRipple)
                ->color('info'),
            Stat::make('Opened the Pro page', number_format($opened))
                ->description(number_format((clone $week)->where('event', 'pro_copy_number')->distinct()->count('visitor_id')).' copied the bKash number')
                ->icon(Heroicon::OutlinedCreditCard)
                ->color('warning'),
            Stat::make('Sent a TrxID', number_format($sent))
                ->description($rate($sent, $opened).' of those who opened the Pro page')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
        ];
    }
}
