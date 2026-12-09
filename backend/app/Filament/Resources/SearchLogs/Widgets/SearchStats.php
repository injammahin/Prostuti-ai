<?php

namespace App\Filament\Resources\SearchLogs\Widgets;

use App\Models\SearchLog;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SearchStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int
    {
        return 3;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $month = SearchLog::query()->where('created_at', '>=', now()->subDays(30));
        $total = (clone $month)->count();
        $missing = (clone $month)->where('results', 0);
        $top = fn ($query) => $query->selectRaw('normalized, count(*) as times')->groupBy('normalized')->orderByDesc('times')->limit(5)->get()
            ->map(fn ($row): string => "{$row->normalized} ({$row->times})")->implode(' · ');

        return [
            Stat::make('Searches (30 days)', number_format($total))
                ->description(number_format(SearchLog::query()->where('created_at', '>=', now(config('app.student_timezone'))->startOfDay()->utc())->count()).' today')
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->color('primary'),
            Stat::make('Found nothing', $total ? round((clone $missing)->count() / $total * 100).'%' : '—')
                ->description('Top: '.($top(clone $missing) ?: '—'))
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger'),
            Stat::make('Most searched', '')
                ->description($top(clone $month) ?: '—')
                ->icon(Heroicon::OutlinedFire)
                ->color('success'),
        ];
    }
}
