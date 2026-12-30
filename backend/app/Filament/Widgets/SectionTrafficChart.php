<?php

namespace App\Filament\Widgets;

use App\Models\PageView;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

/** Visitors of each part of the website, beside the same number of days before: which parts grow and which shrink. */
class SectionTrafficChart extends ChartWidget
{
    protected ?string $pollingInterval = null;

    /** @var array<string, list<string>> section => what its addresses look like; the first match counts */
    public const SECTIONS = [
        'Study abroad' => ['/study-abroad%'],
        'BCS papers' => ['/bcs%'],
        'Question pages' => ['/questions/%'],
        'Job notices' => ['/notices%'],
        'Blog' => ['/blog%'],
        'Current affairs' => ['/current-affairs%'],
        'University admission' => ['/admission%', '/uni%'],
        'Practice & tests' => ['/app%', '/daily%', '/model-tests%', '/live-exam%', '/prepare%'],
        'Home page' => ['/'],
        'Other pages' => ['%'],
    ];

    protected static ?int $sort = 5;

    protected ?string $heading = 'Which parts grow';

    protected ?string $description = 'Visitors per section: blue = this period, grey = the period before';

    protected ?string $maxHeight = '430px';

    public ?string $filter = '7';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = in_array($this->filter, ['7', '30', '90'], true) ? (int) $this->filter : 7;

        [$current, $previous] = Cache::remember("admin:sections:{$days}", now()->addMinutes(10), fn (): array => [
            self::visitors(now()->subDays($days), now()),
            self::visitors(now()->subDays($days * 2), now()->subDays($days)),
        ]);

        $sections = collect(array_keys(self::SECTIONS))->sortByDesc(fn (string $section): int => $current[$section] ?? 0)->values();

        return [
            'datasets' => [
                ['label' => 'This period', 'data' => $sections->map(fn (string $section): int => $current[$section] ?? 0)->all(), 'backgroundColor' => '#1b63a8', 'borderRadius' => 4],
                ['label' => 'Period before', 'data' => $sections->map(fn (string $section): int => $previous[$section] ?? 0)->all(), 'backgroundColor' => '#cbd5e1', 'borderRadius' => 4],
            ],
            'labels' => $sections->all(),
        ];
    }

    /**
     * @return array<string, int> section => visitors
     */
    private static function visitors(CarbonInterface $from, CarbonInterface $to): array
    {
        $cases = [];
        $bindings = [];

        foreach (self::SECTIONS as $section => $patterns) {
            $cases[] = 'when '.implode(' or ', array_fill(0, count($patterns), 'path like ?')).' then ?';
            array_push($bindings, ...$patterns, ...[$section]);
        }

        return User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $from)->where('created_at', '<', $to))
            ->selectRaw('case '.implode(' ', $cases).' end as section, count(distinct visitor_id) as visitors', $bindings)
            ->groupBy('section')
            ->pluck('visitors', 'section')
            ->map(fn (mixed $visitors): int => (int) $visitors)
            ->all();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'aspectRatio' => 0.75,
            'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['usePointStyle' => true, 'boxWidth' => 8]]],
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0, 'maxTicksLimit' => 5], 'grid' => ['color' => 'rgba(148,163,184,0.15)']],
                'y' => ['grid' => ['display' => false], 'ticks' => ['autoSkip' => false]],
            ],
        ];
    }
}
