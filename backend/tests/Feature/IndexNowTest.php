<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndexNowTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = '0123456789abcdef0123456789abcdef';

    /** @var array{int, string|null} IndexNow's answer: status and body */
    private array $answer = [202, null];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.indexnow.key' => self::KEY, 'seo.site' => 'https://bd3schools.com']);
        Http::fake(['api.indexnow.org/*' => fn () => Http::response($this->answer[1], $this->answer[0])]);
    }

    /**
     * @return list<string> the addresses in the last request to IndexNow
     */
    private function sent(): array
    {
        return Http::recorded()->last()[0]['urlList'];
    }

    public function test_a_published_notice_is_sent_when_the_request_ends_but_a_draft_is_not(): void
    {
        Notice::factory()->create(['slug' => 'nsi-job-circular-2026']);
        Notice::factory()->create(['slug' => 'waiting-for-approval', 'is_published' => false]);
        Post::factory()->draft()->create(['slug' => 'draft-post']);

        Http::assertNothingSent();
        $this->app->terminate();

        $this->assertSame(['https://bd3schools.com/notices/nsi-job-circular-2026'], $this->sent());
        Http::assertSent(fn (Request $request): bool => $request['host'] === 'bd3schools.com'
            && $request['key'] === self::KEY
            && $request['keyLocation'] === 'https://bd3schools.com/'.self::KEY.'.txt');
    }

    public function test_unpublishing_or_deleting_a_page_tells_search_engines_it_is_gone(): void
    {
        $notice = Notice::factory()->create(['slug' => 'old-circular']);
        $post = Post::factory()->create(['slug' => 'old-post']);
        $this->app->terminate();

        $notice->update(['is_published' => false]);
        $post->delete();
        $this->app->terminate();

        $this->assertEqualsCanonicalizing(['https://bd3schools.com/notices/old-circular', 'https://bd3schools.com/blog/old-post'], $this->sent());
    }

    public function test_nothing_is_sent_without_a_key(): void
    {
        config(['services.indexnow.key' => null]);

        Notice::factory()->create();
        $this->app->terminate();

        Http::assertNothingSent();
        $this->get('/'.self::KEY.'.txt')->assertNotFound();
    }

    public function test_the_key_file_proves_the_site_is_ours(): void
    {
        $this->get('/'.self::KEY.'.txt')->assertOk()->assertContent(self::KEY);
        $this->get('/ffffffffffffffffffffffffffffffff.txt')->assertNotFound();
    }

    public function test_the_command_says_why_indexnow_refused_the_pages(): void
    {
        $this->answer = [403, 'Key not valid'];

        $this->artisan('indexnow:sitemap')
            ->expectsOutputToContain('403 key not valid')
            ->assertFailed();
    }

    public function test_the_daily_command_sends_only_recently_changed_sitemap_pages(): void
    {
        $this->travelTo('2027-03-01 10:00');
        Notice::factory()->create(['slug' => 'fresh-circular']);
        Notice::factory()->create(['slug' => 'old-circular'])->forceFill(['updated_at' => now()->subWeek()])->saveQuietly();

        $this->artisan('indexnow:sitemap', ['--days' => 2])->assertSuccessful();

        $sent = $this->sent();
        $this->assertContains('https://bd3schools.com/notices/fresh-circular', $sent);
        $this->assertNotContains('https://bd3schools.com/notices/old-circular', $sent);
        $this->assertNotContains('https://bd3schools.com/districts/dhaka', $sent);
    }
}
