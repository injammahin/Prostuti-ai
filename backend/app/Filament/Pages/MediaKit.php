<?php

namespace App\Filament\Pages;

use App\Models\CurrentAffair;
use App\Models\Exam;
use App\Models\ModelTest;
use App\Models\Notice;
use App\Models\PageView;
use App\Models\Post;
use App\Models\Question;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\GoogleInsights;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * The website's media kit: live Search Console and Analytics numbers, audience, top content,
 * what the website offers and the ad spaces, on one page that can be printed as a PDF.
 */
class MediaKit extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Media kit';

    protected static ?string $title = 'Media kit';

    protected ?string $subheading = 'Live Google Search Console and Analytics numbers, audience, top content and ad spaces, all on one page.';

    protected string $view = 'filament.pages.media-kit';

    public int $days = 28;

    public function setRange(int $days): void
    {
        $this->days = in_array($days, [7, 28, 90], true) ? $days : 28;
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('connect')
                ->label(GoogleInsights::connectedWithOauth() ? 'Reconnect Google' : 'Connect Google')
                ->icon(Heroicon::OutlinedLink)
                ->color(GoogleInsights::connectedWithOauth() ? 'gray' : 'primary')
                ->visible(GoogleInsights::oauthReady())
                ->url(route('filament.admin.google.connect')),
            Action::make('disconnect')
                ->label('Disconnect')
                ->icon(Heroicon::OutlinedXMark)
                ->color('danger')
                ->requiresConfirmation()
                ->visible(GoogleInsights::connectedWithOauth())
                ->action(fn () => GoogleInsights::disconnect()),
            Action::make('refresh')
                ->label('Refresh from Google')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    GoogleInsights::forget();
                    Notification::make()->title('Fresh numbers loaded from Google')->success()->send();
                }),
            Action::make('print')
                ->label('Download PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->alpineClickHandler('window.print()'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $since = now()->subDays($this->days);
        $ownVisitors = User::excludeAnalyticsUser(PageView::query()->where('created_at', '>=', $since));

        $gsc = GoogleInsights::searchConsole($this->days);
        $ga = GoogleInsights::analytics($this->days);

        return [
            'gsc' => $gsc,
            'ga' => $ga,
            'gscChart' => $this->searchChart($gsc),
            'gaChart' => $this->audienceChart($ga),
            'realtime' => GoogleInsights::realtimeUsers(),
            'hasKey' => GoogleInsights::hasKey(),
            'oauthReady' => GoogleInsights::oauthReady(),
            'gscReady' => GoogleInsights::searchConsoleReady(),
            'gaReady' => GoogleInsights::analyticsReady(),
            'own' => [
                'visitors' => (clone $ownVisitors)->distinct()->count('visitor_id'),
                'views' => (clone $ownVisitors)->count(),
            ],
            'inventory' => [
                ['label' => 'Questions with answers', 'value' => Question::query()->live()->count(), 'icon' => '📚'],
                ['label' => 'Registered students', 'value' => User::query()->where('is_admin', false)->count(), 'icon' => '🎓'],
                ['label' => 'Newsletter subscribers', 'value' => Subscriber::query()->count(), 'icon' => '✉️'],
                ['label' => 'Job notices', 'value' => Notice::query()->published()->count(), 'icon' => '📢'],
                ['label' => 'Blog articles', 'value' => Post::query()->published()->count(), 'icon' => '📝'],
                ['label' => 'Current affairs items', 'value' => CurrentAffair::query()->count(), 'icon' => '🌍'],
                ['label' => 'Exams covered', 'value' => Exam::query()->count(), 'icon' => '🏛️'],
                ['label' => 'Model tests', 'value' => ModelTest::query()->count(), 'icon' => '⏱️'],
            ],
            'site' => [
                'name' => (string) config('app.name'),
                'url' => preg_replace('#^https?://#', '', (string) config('app.url')),
            ],
        ];
    }

    /**
     * Search Console totals as switchable chart series, like Google's own report.
     *
     * @param  array<string, mixed>|null  $gsc
     * @return array{dates: list<string>, series: list<array<string, mixed>>}|null
     */
    private function searchChart(?array $gsc): ?array
    {
        if (! is_array($gsc) || isset($gsc['error'])) {
            return null;
        }

        [$now, $before, $daily] = [$gsc['totals'], $gsc['previous'], $gsc['daily']];

        return [
            'dates' => array_column($daily, 'date'),
            'series' => [
                self::series('Total clicks', '#4285f4', array_column($daily, 'clicks'), self::compact($now['clicks']), $now['clicks'], $before['clicks']),
                self::series('Total impressions', '#7c4dff', array_column($daily, 'impressions'), self::compact($now['impressions']), $now['impressions'], $before['impressions']),
                self::series('Average CTR', '#00a884', array_column($daily, 'ctr'), $now['ctr'].'%', $now['ctr'], $before['ctr'], 'pct', on: false),
                self::series('Average position', '#f4511e', array_column($daily, 'position'), (string) $now['position'], $now['position'], $before['position'], 'dec', invert: true, on: false),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $ga
     * @return array{dates: list<string>, series: list<array<string, mixed>>}|null
     */
    private function audienceChart(?array $ga): ?array
    {
        if (! is_array($ga) || isset($ga['error'])) {
            return null;
        }

        [$now, $before, $daily] = [$ga['totals'], $ga['previous'], $ga['daily']];
        $duration = fn (float $seconds): string => floor($seconds / 60).'m '.round(fmod($seconds, 60)).'s';

        return [
            'dates' => array_column($daily, 'date'),
            'series' => [
                self::series('Active users', '#0891b2', array_column($daily, 'users'), self::compact($now['activeUsers']), $now['activeUsers'], $before['activeUsers']),
                self::series('Page views', '#f59e0b', array_column($daily, 'views'), self::compact($now['screenPageViews']), $now['screenPageViews'], $before['screenPageViews']),
                self::series('Sessions', '#6366f1', array_column($daily, 'sessions'), self::compact($now['sessions']), $now['sessions'], $before['sessions'], on: false),
                self::series('Engagement rate', '#10b981', null, round($now['engagementRate'] * 100, 1).'%', $now['engagementRate'], $before['engagementRate']),
                self::series('Avg. session time', '#ec4899', null, $duration($now['averageSessionDuration']), $now['averageSessionDuration'], $before['averageSessionDuration']),
            ],
        ];
    }

    /**
     * One metric card: its total, change against the period before, and (when it has one) its daily line.
     *
     * @param  list<float>|null  $values
     * @return array{label: string, color: string, values: list<float>|null, total: string, delta: float|null, good: bool, format: string, invert: bool, on: bool}
     */
    private static function series(string $label, string $color, ?array $values, string $total, float $now, float $before, string $format = 'int', bool $invert = false, bool $on = true): array
    {
        $delta = $before > 0 ? round(($now - $before) / $before * 100, 1) : null;

        return [
            'label' => $label,
            'color' => $color,
            'values' => $values,
            'total' => $total,
            'delta' => $delta,
            'good' => $delta === null || ($invert ? $delta <= 0 : $delta >= 0),
            'format' => $format,
            'invert' => $invert,
            'on' => $on && $values !== null,
        ];
    }

    private static function compact(float $number): string
    {
        return match (true) {
            $number >= 1_000_000 => round($number / 1_000_000, 1).'M',
            $number >= 1_000 => round($number / 1_000, 1).'K',
            default => number_format($number),
        };
    }
}
