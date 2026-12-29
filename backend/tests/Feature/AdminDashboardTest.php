<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Models\ActivityLog;
use App\Models\DailyQuizAttempt;
use App\Models\PageView;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_page_loads_with_data(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        Question::factory()->count(5)->create();
        $session = PracticeSession::start($student, 'drill', null, null, 5);
        $session->recordAnswer(Question::query()->find($session->question_ids[0]), 0, 1200);
        PageView::query()->create(['visitor_id' => 'visitor-1', 'path' => '/daily', 'device' => 'mobile']);
        ActivityLog::query()->create(['action' => 'auth.registered', 'description' => 'Someone signed up']);

        foreach (['/admin', '/admin/activity-logs', '/admin/practice-sessions', '/admin/page-views', '/admin/site-settings', '/admin/users', '/admin/questions'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_page_views_are_recorded(): void
    {
        $this->postJson(route('api.v1.track'), ['visitor_id' => 'abc-123', 'path' => '/daily', 'referrer' => 'https://www.facebook.com/groups/x'], ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Mobile Chrome/120.0', 'Origin' => 'https://bd3schools.com'])
            ->assertNoContent();

        $view = PageView::query()->sole();
        $this->assertSame('/daily', $view->path);
        $this->assertSame('mobile', $view->device);
        $this->assertSame('www.facebook.com', $view->referrer);
    }

    public function test_bots_and_scripts_are_not_counted_as_visitors(): void
    {
        config(['seo.site' => 'https://bd3schools.com']);
        $chrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
        $visit = fn (array $headers, int $status = 204) => $this->postJson(route('api.v1.track'), ['visitor_id' => 'v-'.uniqid(), 'path' => '/contact'], $headers)->assertStatus($status);

        $visit(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'Origin' => 'https://bd3schools.com']);
        $visit(['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36', 'Origin' => 'https://bd3schools.com'], 403);
        $visit(['User-Agent' => 'python-requests/2.32.3', 'Origin' => 'https://bd3schools.com'], 403);
        $visit(['User-Agent' => $chrome]);
        $visit(['User-Agent' => $chrome, 'Origin' => 'https://spam.example']);
        $this->assertSame(0, PageView::query()->count());

        $visit(['User-Agent' => $chrome, 'Origin' => 'https://bd3schools.com']);
        $visit(['User-Agent' => 'Mozilla/5.0 (Linux; Android 10; CUBOT X20) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36', 'Referer' => 'https://bd3schools.com/contact']);
        $this->assertSame(2, PageView::query()->count());
    }

    public function test_actions_are_logged(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'secret123'], ['X-Visitor-Id' => 'visitor-9'])->assertOk();
        $this->postJson(route('api.v1.daily-quiz.complete'), ['score' => 7, 'total' => 10])->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $user->id, 'visitor_id' => 'visitor-9']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'daily_quiz.completed', 'user_id' => null]);
    }

    public function test_guest_daily_quiz_attendance_is_recorded_with_the_platform(): void
    {
        $this->postJson(
            route('api.v1.daily-quiz.complete'),
            ['score' => 8, 'total' => 10, 'seconds' => 95, 'slot' => '2026-11-26-am', 'referrer' => 'https://m.facebook.com/'],
            ['X-Visitor-Id' => 'guest-visitor-1', 'User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Mobile Chrome/120.0'],
        )->assertOk();

        $this->postJson(
            route('api.v1.daily-quiz.complete'),
            ['score' => 4, 'total' => 10, 'source' => 'wa'],
            ['X-Visitor-Id' => 'guest-visitor-2'],
        )->assertOk();

        $first = DailyQuizAttempt::query()->where('visitor_id', 'guest-visitor-1')->sole();
        $this->assertNull($first->user_id);
        $this->assertSame(8, $first->score);
        $this->assertSame('facebook', $first->source);
        $this->assertSame('mobile', $first->device);
        $this->assertSame('2026-11-26-am', $first->slot);

        $this->assertSame('whatsapp', DailyQuizAttempt::query()->where('visitor_id', 'guest-visitor-2')->value('source'));
    }

    public function test_quiz_platform_is_read_from_social_app_browsers(): void
    {
        $this->assertSame('facebook', DailyQuizAttempt::sourceFrom(null, null, 'Mozilla/5.0 [FBAN/FB4A;FBAV/450.0]'));
        $this->assertSame('messenger', DailyQuizAttempt::sourceFrom(null, null, 'Mozilla/5.0 [FB_IAB/MESSENGER;FBAV/450.0]'));
        $this->assertSame('telegram', DailyQuizAttempt::sourceFrom(null, 't.me', null));
        $this->assertSame('direct', DailyQuizAttempt::sourceFrom(null, null, 'Mozilla/5.0 Chrome/120.0'));
    }

    public function test_admin_sees_daily_quiz_attendance(): void
    {
        DailyQuizAttempt::query()->create(['visitor_id' => 'abcdef1234567890', 'slot' => DailyQuizAttempt::slotFor(), 'score' => 9, 'total' => 10, 'seconds' => 70, 'source' => 'facebook']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/daily-quiz-attendance')
            ->assertOk()
            ->assertSee('Daily quiz attendance')
            ->assertSee('9/10')
            ->assertSee('Visitor abcdef12')
            ->assertSee('Facebook');
    }

    public function test_settings_are_public_and_drive_the_daily_goal(): void
    {
        Setting::put(['announcement_enabled' => true, 'announcement_text' => '47th BCS date announced', 'daily_goal' => 30]);

        $this->getJson(route('api.v1.settings'))
            ->assertOk()
            ->assertJsonPath('announcement.text', '47th BCS date announced')
            ->assertJsonPath('daily_goal', 30);

        $this->actingAs(User::factory()->create())->getJson(route('api.v1.me.stats'))->assertJsonPath('today.goal', 30);
    }

    public function test_the_admin_can_change_and_stop_the_feature_popup(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $first = $this->getJson(route('api.v1.settings'))->assertJsonPath('feature_popup.link', Setting::SPECIAL_BCS_POPUP['feature_popup_link'])->json('feature_popup');

        // A small correction keeps the id (nobody sees it again); a new title is a new popup.
        Livewire::test(SiteSettings::class)->fillForm(['feature_popup_text' => 'Corrected'])->call('save')->assertHasNoFormErrors();
        $this->getJson(route('api.v1.settings'))
            ->assertJsonPath('feature_popup.id', $first['id'])
            ->assertJsonPath('feature_popup.text', 'Corrected')
            ->assertJsonPath('feature_popup.points', $first['points']);

        Livewire::test(SiteSettings::class)->fillForm(['feature_popup_title' => 'Another feature'])->call('save')->assertHasNoFormErrors();
        $this->assertNotSame($first['id'], $this->getJson(route('api.v1.settings'))->json('feature_popup.id'));

        Livewire::test(SiteSettings::class)->fillForm(['feature_popup_link' => 'javascript:alert(1)'])->call('save')->assertHasFormErrors(['feature_popup_link']);

        Livewire::test(SiteSettings::class)->fillForm(['feature_popup_enabled' => false])->call('save')->assertHasNoFormErrors();
        $this->getJson(route('api.v1.settings'))->assertJsonPath('feature_popup', null);
    }

    public function test_settings_cached_by_an_older_release_still_get_new_defaults(): void
    {
        Cache::forever('site-settings', ['daily_goal' => 25]);

        $this->getJson(route('api.v1.settings'))->assertOk()->assertJsonPath('daily_goal', 25)->assertJsonPath('feature_popup.link', Setting::SPECIAL_BCS_POPUP['feature_popup_link']);
    }
}
