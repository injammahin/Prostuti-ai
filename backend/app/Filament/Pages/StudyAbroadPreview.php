<?php

namespace App\Filament\Pages;

use App\Models\PageView;
use App\Models\User;
use App\Services\GoogleInsights;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Everything about the study-abroad site in one place: visitors, what they open, where they come from,
 * how many go on to log in or sign up, how Google shows the pages, and what to improve next.
 */
class StudyAbroadPreview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAsiaAustralia;

    protected static string|UnitEnum|null $navigationGroup = 'Students & activity';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Study abroad preview';

    protected static ?string $title = 'Study abroad preview';

    protected ?string $subheading = 'Who visits the study-abroad site, what they read, where they leave, and how many go on to sign up.';

    protected string $view = 'filament.pages.study-abroad-preview';

    private const SECTIONS = ['scholarships' => 'Scholarships', 'tests' => 'English tests', 'compare' => 'Compare', 'tools' => 'Tools', 'guides' => 'Guides', 'resources' => 'Official links'];

    private const AUTH_PATHS = ['/login', '/signup', '/onboarding'];

    public int $days = 28;

    public function setRange(int $days): void
    {
        $this->days = in_array($days, [7, 28, 90], true) ? $days : 28;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tz = (string) config('app.student_timezone', 'Asia/Dhaka');
        $since = now($tz)->subDays($this->days - 1)->startOfDay()->utc();
        $before = now($tz)->subDays($this->days * 2 - 1)->startOfDay()->utc();

        $views = $this->abroad()->where('created_at', '>=', $since)->orderBy('id')
            ->get(['id', 'visitor_id', 'user_id', 'path', 'referrer', 'device', 'created_at'])->toBase();
        $previousVisitors = $this->abroad()->whereBetween('created_at', [$before, $since])->distinct()->count('visitor_id');

        $byVisitor = $views->groupBy('visitor_id');
        $visitors = $byVisitor->count();
        $ids = $byVisitor->keys()->all();

        $later = $ids === [] ? collect() : User::excludeAnalyticsUser(PageView::query())
            ->whereIn('visitor_id', $ids)->where('created_at', '>=', $since)
            ->whereIn('path', self::AUTH_PATHS)->get(['visitor_id', 'path', 'created_at'])->toBase();
        $firstSeen = $byVisitor->map(fn (Collection $rows) => $rows->first()->created_at);
        $wentToAuth = $later->filter(fn (PageView $view): bool => $view->created_at >= $firstSeen[$view->visitor_id])->groupBy('visitor_id');

        $multi = $byVisitor->filter(fn (Collection $rows): bool => $rows->count() > 1)->count();
        $signedIn = $byVisitor->filter(fn (Collection $rows): bool => $rows->whereNotNull('user_id')->isNotEmpty())->count();

        $daily = collect(range($this->days - 1, 0))->mapWithKeys(fn (int $ago): array => [now($tz)->subDays($ago)->toDateString() => ['visitors' => 0, 'views' => 0]])->all();
        foreach ($views->groupBy(fn (PageView $view): string => $view->created_at->setTimezone($tz)->toDateString()) as $date => $rows) {
            if (isset($daily[$date])) {
                $daily[$date] = ['visitors' => $rows->unique('visitor_id')->count(), 'views' => $rows->count()];
            }
        }

        $count = fn (Collection $groups): Collection => $groups->map(fn (Collection $rows): int => $rows->unique('visitor_id')->count())->sortDesc();

        $gsc = GoogleInsights::searchConsole(in_array($this->days, [7, 28, 90], true) ? $this->days : 28, '/study-abroad');

        $data = [
            'totals' => [
                'visitors' => $visitors,
                'previous' => $previousVisitors,
                'views' => $views->count(),
                'perVisitor' => $visitors ? round($views->count() / $visitors, 1) : 0,
                'bounce' => $visitors ? round(($visitors - $multi) / $visitors * 100) : 0,
                'live' => $this->abroad()->where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor_id'),
            ],
            'funnel' => [
                ['Visited study abroad', $visitors, 'Everyone who opened a study-abroad page'],
                ['Opened a second page', $multi, 'Low? Add links to guides, tools and scholarships on every page'],
                ['Went to log in or sign up', $wentToAuth->count(), 'Clicked through to /login, /signup or onboarding after visiting'],
                ['Signed in while reading', $signedIn, 'Visitors who were signed in on a study-abroad page'],
            ],
            'daily' => $daily,
            'pages' => $views->groupBy('path')->map(fn (Collection $rows, string $path): array => ['path' => $path, 'views' => $rows->count(), 'visitors' => $rows->unique('visitor_id')->count()])->sortByDesc('views')->take(12)->values(),
            'sections' => $count($views->groupBy(fn (PageView $view): string => $this->section($view->path))),
            'countries' => $count($views->groupBy(fn (PageView $view): string => $this->country($view->path))->except([''])),
            'languages' => $count($views->groupBy(fn (PageView $view): string => str_starts_with($view->path, '/study-abroad/en') ? 'English' : 'বাংলা')),
            'entries' => $count($byVisitor->map(fn (Collection $rows) => $rows->first())->groupBy('path')->map(fn (Collection $rows) => $rows))->take(6),
            'exits' => $count($byVisitor->map(fn (Collection $rows) => $rows->last())->groupBy('path')->map(fn (Collection $rows) => $rows))->take(6),
            'sources' => $count($byVisitor->map(fn (Collection $rows) => $rows->first())->groupBy(fn (PageView $view): string => $view->referrer ?: 'Direct / app'))->take(6),
            'devices' => $count($views->groupBy(fn (PageView $view): string => $view->device ?: 'unknown')),
            'journeys' => $byVisitor->sortByDesc(fn (Collection $rows) => $rows->last()->id)->take(8)->map(fn (Collection $rows, string $visitor): array => [
                'steps' => $rows->pluck('path')->map(fn (string $path): string => preg_replace('#^/study-abroad#', '', $path) ?: '/')->take(8)->all(),
                'when' => $rows->last()->created_at->diffForHumans(),
                'device' => $rows->first()->device,
                'auth' => $wentToAuth->has($visitor),
                'user' => $rows->whereNotNull('user_id')->isNotEmpty(),
            ])->values(),
            'gsc' => $gsc,
            'gscReady' => GoogleInsights::searchConsoleReady(),
        ];

        return [...$data, 'tips' => $this->tips($data)];
    }

    /** Page views of the study-abroad site, without the admin's own visits. */
    private function abroad(): Builder
    {
        return User::excludeAnalyticsUser(PageView::query()->where('path', 'like', '/study-abroad%'));
    }

    private function section(string $path): string
    {
        $segment = $this->segment($path);

        return match (true) {
            $segment === '' => 'Home',
            isset(self::SECTIONS[$segment]) => self::SECTIONS[$segment],
            default => 'Country pages',
        };
    }

    private function country(string $path): string
    {
        $segment = $this->segment($path);

        return $segment === '' || isset(self::SECTIONS[$segment]) ? '' : ucwords(str_replace('-', ' ', $segment));
    }

    /** The first part of the address after /study-abroad (and /en). */
    private function segment(string $path): string
    {
        $parts = array_values(array_filter(explode('/', (string) preg_replace('#^/study-abroad(/en)?#', '', $path))));

        return $parts[0] ?? '';
    }

    /**
     * Plain advice from the numbers, most important first.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function tips(array $data): array
    {
        $tips = [];
        $totals = $data['totals'];
        $gsc = is_array($data['gsc']) && ! isset($data['gsc']['error']) ? $data['gsc'] : null;

        if ($gsc && $gsc['totals']['impressions'] < 1000) {
            $tips[] = ['🔎', 'Google barely shows these pages yet', 'Only '.number_format($gsc['totals']['impressions']).' impressions. In Search Console, submit the study-abroad sitemap, use "Request indexing" on the 10 main pages, and link to study abroad from the home page and popular blog posts.'];
        }
        if ($gsc && $gsc['totals']['impressions'] >= 1000 && $gsc['totals']['ctr'] < 2) {
            $tips[] = ['✍️', 'People see the pages on Google but do not click', 'CTR is '.$gsc['totals']['ctr'].'%. Rewrite titles and descriptions of the top pages below with the year, country and "for Bangladeshi students".'];
        }
        if ($totals['visitors'] < 100) {
            $tips[] = ['📣', 'Very few visitors', 'Share one guide a day in Facebook groups for study abroad, add a "Study abroad" card on the main site home page and in the app menu, and send one push message about scholarships.'];
        }
        if ($totals['visitors'] > 0 && $totals['bounce'] > 60) {
            $tips[] = ['🚪', $totals['bounce'].'% leave after one page', 'Put "Next step" links (a related guide, the cost calculator, scholarships of that country) near the top of the pages people leave from.'];
        }
        if ($totals['visitors'] > 0 && $data['funnel'][2][1] / max(1, $totals['visitors']) < 0.03) {
            $tips[] = ['🎯', 'Almost nobody signs up', 'Offer a reason to sign up: save a shortlist of universities, a free document checklist PDF, or deadline reminders for scholarships.'];
        }

        return $tips ?: [['✅', 'Looking healthy', 'Keep adding guides and watch which countries grow.']];
    }
}
