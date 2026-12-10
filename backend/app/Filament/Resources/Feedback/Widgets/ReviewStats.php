<?php

namespace App\Filament\Resources\Feedback\Widgets;

use App\Filament\Resources\Feedback\FeedbackResource;
use App\Models\Feedback;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReviewStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $site = Feedback::query()->where('kind', 'site');
        $siteAverage = (float) (clone $site)->avg('rating');
        $exam = Feedback::query()->where('kind', 'exam');
        $examAverage = (float) (clone $exam)->avg('rating');
        $votes = Feedback::query()->where('kind', 'page')->where('created_at', '>=', now()->subDays(30));
        $voteCount = (clone $votes)->count();
        $helpful = (clone $votes)->where('helpful', true)->count();
        $worstPage = Feedback::query()->where('kind', 'page')->where('helpful', false)->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('path, count(*) as times')->groupBy('path')->orderByDesc('times')->first();

        return [
            Stat::make('Site rating', $siteAverage ? number_format($siteAverage, 1).' / 5' : '—')
                ->description(FeedbackResource::stars((int) round($siteAverage)).'  ·  '.number_format((clone $site)->count()).' reviews')
                ->icon(Heroicon::OutlinedStar)
                ->color('warning'),
            Stat::make('Pages found helpful (30 days)', $voteCount ? round($helpful / $voteCount * 100).'%' : '—')
                ->description($worstPage ? "Most 👎: {$worstPage->path} ({$worstPage->times})" : number_format($voteCount).' votes')
                ->icon(Heroicon::OutlinedHandThumbUp)
                ->color('success'),
            Stat::make('Exam rating', $examAverage ? number_format($examAverage, 1).' / 5' : '—')
                ->description(number_format((clone $exam)->count()).' ratings after tests')
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('primary'),
            Stat::make('New messages', number_format(Feedback::query()->where('status', 'new')->whereNotNull('message')->count()))
                ->description('Bugs: '.Feedback::query()->where('category', 'bug')->where('status', '!=', 'done')->count().' · Wrong info: '.Feedback::query()->where('category', 'wrong')->where('status', '!=', 'done')->count())
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->color('danger'),
        ];
    }
}
