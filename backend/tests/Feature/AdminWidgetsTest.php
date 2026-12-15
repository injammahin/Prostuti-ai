<?php

namespace Tests\Feature;

use App\Filament\Widgets\AttemptsByExamChart;
use App\Filament\Widgets\ImproveNext;
use App\Filament\Widgets\LatestActivity;
use App\Filament\Widgets\NewestStudents;
use App\Filament\Widgets\PlatformStats;
use App\Filament\Widgets\SectionTrafficChart;
use App\Filament\Widgets\SystemStatus;
use App\Filament\Widgets\TopPages;
use App\Filament\Widgets\TrafficChart;
use App\Filament\Widgets\VisitorJourney;
use App\Filament\Widgets\WelcomeBanner;
use App\Models\Feedback;
use App\Models\Notice;
use App\Models\PageView;
use App\Models\Question;
use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminWidgetsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string}>
     */
    public static function widgets(): array
    {
        return collect([
            WelcomeBanner::class, PlatformStats::class, TrafficChart::class, SectionTrafficChart::class,
            AttemptsByExamChart::class, VisitorJourney::class, ImproveNext::class, SystemStatus::class, LatestActivity::class,
            NewestStudents::class, TopPages::class,
        ])->mapWithKeys(fn (string $class): array => [class_basename($class) => [$class]])->all();
    }

    #[DataProvider('widgets')]
    public function test_dashboard_widget_renders(string $widget): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->create(['name' => 'Rahim Uddin']);
        Question::factory()->count(3)->create();
        Notice::factory()->create(['apply_until' => now()->addWeek()->toDateString(), 'exam_date' => now()->addMonth()->toDateString()]);

        Livewire::test($widget)->assertOk();
    }

    public function test_the_overview_shows_what_to_improve(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (range(1, 12) as $visitor) {
            PageView::query()->create(['visitor_id' => "v{$visitor}", 'path' => '/blog/leaves', 'created_at' => now()]);
        }
        foreach ([1, 2, 3] as $visitor) {
            PageView::query()->create(['visitor_id' => "v{$visitor}", 'path' => '/study-abroad/en', 'created_at' => now()->subDays(2)]);
        }
        SearchLog::query()->create(['query' => 'Railway circular', 'normalized' => 'railway circular', 'source' => 'site', 'results' => 0]);
        Feedback::query()->create(['kind' => 'page', 'helpful' => false, 'path' => '/notices/old', 'status' => 'new']);

        Livewire::test(ImproveNext::class)
            ->assertSee('/blog/leaves')->assertSee('75%')
            ->assertSee('Railway circular')
            ->assertSee('/notices/old')->assertSee('New feedback to read');

        $steps = collect(Livewire::test(VisitorJourney::class)->viewData('steps'))->mapWithKeys(fn (array $step): array => [$step[0] => $step[1]]);
        $this->assertSame([12, 3, 3], [$steps['Visited the website'], $steps['Opened a second page'], $steps['Came back another day']]);
    }

    public function test_welcome_banner_shows_quick_actions(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Mahin Rahman']));

        Livewire::test(WelcomeBanner::class)
            ->assertSee('Mahin')
            ->assertSee('Add a question')
            ->assertSee('Post a notice');
    }

    public function test_admin_panel_has_its_own_password_login(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Password');
    }
}
