<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Feedback\FeedbackResource;
use App\Filament\Resources\Notices\NoticeResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\SearchLogs\SearchLogResource;
use App\Models\Feedback;
use App\Models\Notice;
use App\Models\PageView;
use App\Models\Post;
use App\Models\Report;
use App\Models\SearchLog;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

/** What visitors tell the admin to fix: pages they leave, pages they call unhelpful, searches that find nothing. */
class ImproveNext extends Widget
{
    protected ?string $pollingInterval = null;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.improve-next';

    /** A page needs this many visitors in 30 days before its share of leavers says anything. */
    private const ENOUGH_VISITORS = 10;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            ...Cache::remember('admin:improve', now()->addMinutes(10), fn (): array => [
                'leaving' => $this->leaving(),
                'unhelpful' => $this->unhelpful(),
                'searches' => $this->searches(),
            ]),
            'tasks' => array_values(array_filter([
                ['Reported mistakes to check', Report::query()->whereNull('resolved_at')->count(), ReportResource::getUrl('index')],
                ['New feedback to read', Feedback::query()->where('status', 'new')->count(), FeedbackResource::getUrl('index')],
                ['Notice drafts to publish', Notice::query()->where('is_published', false)->count(), NoticeResource::getUrl('index')],
                ['Blog drafts to finish', Post::query()->where('is_published', false)->count(), PostResource::getUrl('index')],
            ], fn (array $task): bool => $task[1] > 0)),
            'searchUrl' => SearchLogResource::getUrl('index'),
            'feedbackUrl' => FeedbackResource::getUrl('index'),
        ];
    }

    /**
     * Pages whose visitors most often see nothing else on the website.
     *
     * @return list<array{path: string, visitors: int, share: int}>
     */
    private function leaving(): array
    {
        $since = now()->subDays(30);
        $single = PageView::query()->where('created_at', '>=', $since)->select('visitor_id')->groupBy('visitor_id')->havingRaw('count(*) = 1');

        return User::excludeAnalyticsUser(PageView::query()->where('page_views.created_at', '>=', $since))
            ->leftJoinSub($single, 'single', 'single.visitor_id', '=', 'page_views.visitor_id')
            ->selectRaw('path, count(distinct page_views.visitor_id) as visitors, count(distinct single.visitor_id) as leavers')
            ->groupBy('path')
            ->havingRaw('count(distinct page_views.visitor_id) >= ?', [self::ENOUGH_VISITORS])
            ->orderByRaw('count(distinct single.visitor_id) desc')
            ->limit(6)
            ->get()
            ->map(fn (PageView $page): array => ['path' => $page->path, 'visitors' => (int) $page->visitors, 'share' => (int) round($page->leavers / max(1, $page->visitors) * 100)])
            ->all();
    }

    /**
     * @return list<array{path: string, no: int, share: int}>
     */
    private function unhelpful(): array
    {
        return Feedback::query()->where('kind', 'page')->whereNotNull('path')->whereNotNull('helpful')->where('created_at', '>=', now()->subDays(90))
            ->selectRaw('path, sum(case when helpful then 0 else 1 end) as no_votes, count(*) as votes')
            ->groupBy('path')
            ->havingRaw('sum(case when helpful then 0 else 1 end) > 0')
            ->orderByRaw('sum(case when helpful then 0 else 1 end) desc')
            ->limit(6)
            ->get()
            ->map(fn (Feedback $row): array => ['path' => $row->path, 'no' => (int) $row->no_votes, 'share' => (int) round($row->no_votes / max(1, $row->votes) * 100)])
            ->all();
    }

    /**
     * Searches that found nothing: content people want and the website does not have.
     *
     * @return list<array{query: string, times: int}>
     */
    private function searches(): array
    {
        return SearchLog::query()->where('results', 0)->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('normalized, max(query) as example, count(*) as times')
            ->groupBy('normalized')
            ->orderByRaw('count(*) desc')
            ->limit(6)
            ->get()
            ->map(fn (SearchLog $row): array => ['query' => (string) $row->example, 'times' => (int) $row->times])
            ->all();
    }
}
