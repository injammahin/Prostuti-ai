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

        return [
            'gsc' => GoogleInsights::searchConsole($this->days),
            'ga' => GoogleInsights::analytics($this->days),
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
}
