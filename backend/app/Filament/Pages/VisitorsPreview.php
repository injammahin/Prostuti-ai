<?php

namespace App\Filament\Pages;

use App\Models\PageView;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Visual visitor analytics: most visited pages, entry & drop-off pages, peak hours, devices, and real visitor journeys.
 */
class VisitorsPreview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Visitors preview';

    protected static ?string $title = 'Visitors preview';

    protected ?string $subheading = 'See where visitors land, which pages they visit most, where they drop off, and peak hours.';

    protected string $view = 'filament.pages.visitors-preview';

    public int $days = 7;

    public function setRange(int $days): void
    {
        $this->days = in_array($days, [1, 7, 30], true) ? $days : 7;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tz = (string) config('app.student_timezone', 'Asia/Dhaka');
        $since = $this->days === 1
            ? now($tz)->startOfDay()->utc()
            : now($tz)->subDays($this->days - 1)->startOfDay()->utc();

        $base = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $since));

        $totalViews = (clone $base)->count();
        $uniqueVisitors = (clone $base)->distinct()->count('visitor_id');
        $signedInVisitors = (clone $base)->whereNotNull('user_id')->distinct()->count('visitor_id');

        $liveSince = now()->subMinutes(5);
        $liveVisitors = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $liveSince))->distinct()->count('visitor_id');
        $liveUsers = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $liveSince)->whereNotNull('user_id'))->distinct()->count('user_id');

        // Per-visitor summary (first id, last id, page count) for entry/exit/bounce metrics
        $visitorStats = (clone $base)
            ->select('visitor_id', DB::raw('MIN(id) as first_id'), DB::raw('MAX(id) as last_id'), DB::raw('COUNT(*) as pages_count'))
            ->groupBy('visitor_id')
            ->get();

        $bouncedVisitors = $visitorStats->where('pages_count', 1)->count();
        $bounceRate = $uniqueVisitors > 0 ? round($bouncedVisitors / $uniqueVisitors * 100) : 0;
        $signedInRate = $uniqueVisitors > 0 ? round($signedInVisitors / $uniqueVisitors * 100) : 0;
        $pagesPerVisitor = $uniqueVisitors > 0 ? number_format($totalViews / $uniqueVisitors, 1) : '0';

        // Entry pages (first page opened by each visitor)
        $firstIds = $visitorStats->pluck('first_id')->all();
        $entryPages = $firstIds !== []
            ? PageView::query()
                ->whereIn('id', $firstIds)
                ->select('path', DB::raw('COUNT(*) as visitors'))
                ->groupBy('path')
                ->orderByDesc('visitors')
                ->limit(8)
                ->get()
            : collect();

        // Drop-off / exit pages (last page visited by each visitor)
        $lastIds = $visitorStats->pluck('last_id')->all();
        $dropOffPages = $lastIds !== []
            ? PageView::query()
                ->whereIn('id', $lastIds)
                ->select('path', DB::raw('COUNT(*) as visitors'))
                ->groupBy('path')
                ->orderByDesc('visitors')
                ->limit(8)
                ->get()
            : collect();

        // Most visited pages
        $topPages = (clone $base)
            ->select('path', DB::raw('COUNT(*) as views'), DB::raw('COUNT(DISTINCT visitor_id) as visitors'))
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        // Traffic sources
        $sources = (clone $base)
            ->selectRaw("COALESCE(NULLIF(referrer, ''), 'Direct') as source_name, COUNT(DISTINCT visitor_id) as visitors")
            ->groupBy('source_name')
            ->orderByDesc('visitors')
            ->limit(6)
            ->get();

        // Devices & Browsers
        $devices = (clone $base)
            ->select('device', DB::raw('COUNT(DISTINCT visitor_id) as visitors'))
            ->groupBy('device')
            ->pluck('visitors', 'device');

        $browsers = (clone $base)
            ->selectRaw("COALESCE(NULLIF(browser, ''), 'Other') as browser_name, COUNT(DISTINCT visitor_id) as visitors")
            ->groupBy('browser_name')
            ->orderByDesc('visitors')
            ->limit(5)
            ->get();

        // Daily trend (last N days in student timezone)
        $trendDays = $this->days === 1 ? 7 : $this->days;
        $trendSince = now($tz)->subDays($trendDays - 1)->startOfDay()->utc();
        $rawViews = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $trendSince))
            ->select('visitor_id', 'created_at')
            ->get();

        $dailyBuckets = [];
        for ($i = $trendDays - 1; $i >= 0; $i--) {
            $d = CarbonImmutable::now($tz)->subDays($i)->format('Y-m-d');
            $dailyBuckets[$d] = ['label' => CarbonImmutable::parse($d)->format('j M'), 'views' => 0, 'visitors' => []];
        }
        foreach ($rawViews as $row) {
            $d = $row->created_at->timezone($tz)->format('Y-m-d');
            if (isset($dailyBuckets[$d])) {
                $dailyBuckets[$d]['views']++;
                $dailyBuckets[$d]['visitors'][$row->visitor_id] = true;
            }
        }
        $dailyTrend = collect($dailyBuckets)->map(fn (array $b): array => [
            'label' => $b['label'],
            'views' => $b['views'],
            'visitors' => count($b['visitors']),
        ])->values();

        // Peak hours (0..23 in student timezone)
        $hours = array_fill(0, 24, 0);
        $hourRows = (clone $base)->select('created_at')->get();
        foreach ($hourRows as $r) {
            $h = (int) $r->created_at->timezone($tz)->format('G');
            $hours[$h]++;
        }
        $maxHourViews = max(1, max($hours));

        // Recent visitor journeys (last 10 distinct visitors)
        $recentVisitorIds = (clone $base)
            ->select('visitor_id', DB::raw('MAX(id) as latest_id'))
            ->groupBy('visitor_id')
            ->orderByDesc('latest_id')
            ->limit(10)
            ->pluck('visitor_id')
            ->all();

        $journeys = collect();
        if ($recentVisitorIds !== []) {
            $journeyRows = (clone $base)
                ->with('user:id,name,email')
                ->whereIn('visitor_id', $recentVisitorIds)
                ->orderBy('id')
                ->get()
                ->groupBy('visitor_id');

            foreach ($recentVisitorIds as $vid) {
                $steps = $journeyRows->get($vid);
                if (! $steps || $steps->isEmpty()) {
                    continue;
                }
                $first = $steps->first();
                $last = $steps->last();
                $signedUser = $steps->firstWhere('user_id', '!=', null)?->user;
                $paths = $steps->pluck('path')->values();
                $journeys->push([
                    'who' => $signedUser ? $signedUser->name : 'Guest',
                    'signed_in' => (bool) $signedUser,
                    'device' => ucfirst((string) ($last->device ?: 'unknown')),
                    'browser' => $last->browser ?: 'Browser',
                    'source' => $first->referrer ?: 'Direct',
                    'pages_count' => $steps->count(),
                    'paths' => $paths->take(6)->all(),
                    'extra_steps' => max(0, $paths->count() - 6),
                    'dropped_at' => $last->path,
                    'last_seen' => $last->created_at->diffForHumans(),
                ]);
            }
        }

        return [
            'days' => $this->days,
            'kpis' => [
                'Live now (5m)' => number_format($liveVisitors).($liveUsers ? " ({$liveUsers} users)" : ''),
                'Unique visitors' => number_format($uniqueVisitors),
                'Total page views' => number_format($totalViews),
                'Pages / visitor' => $pagesPerVisitor,
                'Bounce rate' => "{$bounceRate}%",
                'Signed-in rate' => "{$signedInRate}%",
            ],
            'dailyTrend' => $dailyTrend,
            'maxTrendViews' => max(1, (int) $dailyTrend->max('views')),
            'hours' => $hours,
            'maxHourViews' => $maxHourViews,
            'topPages' => $topPages,
            'maxTopViews' => max(1, (int) $topPages->max('views')),
            'entryPages' => $entryPages,
            'maxEntry' => max(1, (int) $entryPages->max('visitors')),
            'dropOffPages' => $dropOffPages,
            'maxDrop' => max(1, (int) $dropOffPages->max('visitors')),
            'sources' => $sources,
            'maxSource' => max(1, (int) $sources->max('visitors')),
            'devices' => $devices,
            'deviceTotal' => max(1, (int) $devices->sum()),
            'browsers' => $browsers,
            'browserTotal' => max(1, (int) $browsers->sum('visitors')),
            'journeys' => $journeys,
        ];
    }
}
