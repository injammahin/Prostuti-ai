<?php

namespace Tests\Feature;

use App\Filament\Resources\Notices\Pages\ListNotices;
use App\Models\Notice;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TeletalkSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(4, 0)); // 10:00 in Dhaka
    }

    /**
     * @return array<string, mixed>
     */
    private function job(int $id, string $title, string $vacancy, string $short, string $site, string $deadline): array
    {
        return [
            'id' => $id, 'job_title' => $title, 'vacancy' => $vacancy, 'vacancy_not_specific' => false,
            'application_site' => $site, 'published_date' => '2026-11-24T04:00:00.000Z', 'deadline_date' => $deadline,
            'job_utilities_govtorganization' => ['name' => "Some Organisation ({$short})", 'short_name' => $short, 'website' => null],
        ];
    }

    private string $deadline = '2026-12-24T11:00:00.000Z';

    private function fakeTeletalk(): void
    {
        // The feed reads the deadline each time, so a test can change it between runs.
        Http::fake([
            'alljobs.teletalk.com.bd/*' => fn () => Http::response(['count' => 3, 'govtJobs' => [
                $this->job(1, 'Security Guard', '200', 'BEPZA', 'https://bepza.teletalk.com.bd/', $this->deadline),
                $this->job(2, 'Office Assistant', '129', 'BEPZA', 'https://bepza.teletalk.com.bd/', $this->deadline),
                $this->job(3, 'Driver', '02', 'NEWORG', 'https://neworg.teletalk.com.bd/', '2026-11-29T10:00:00.000Z'),
            ]]),
            'bepza.teletalk.com.bd/bepza202611/' => Http::response('<p>Circular Ref: 03.06.2616.307.11.011.26.2558, Dated: 19 November 2026</p><a href="docs/20261119.pdf">Download</a>'),
            'bepza.teletalk.com.bd/' => Http::response('<p>Ongoing Circular</p><a target="_blank" href="bepza202611/" style="color:blue">Circular</a>'),
            '*' => Http::response(''),
        ]);
    }

    public function test_new_circulars_become_drafts_and_a_changed_deadline_updates_the_same_page(): void
    {
        $this->fakeTeletalk();

        $this->artisan('notices:sync-teletalk')->assertSuccessful();

        $notice = Notice::query()->sole();
        $this->assertSame('bepza-job-circular-2026', $notice->slug);
        $this->assertFalse($notice->is_published);
        $this->assertSame('বেপজা', $notice->org_bn);
        $this->assertSame('autonomous', $notice->category);
        $this->assertSame('329', $notice->totalVacancies());
        $this->assertSame([['name' => 'Security Guard', 'vacancies' => '200'], ['name' => 'Office Assistant', 'vacancies' => '129']], $notice->posts);
        $this->assertSame('https://bepza.teletalk.com.bd/bepza202611/docs/20261119.pdf', $notice->url);
        $this->assertSame('https://bepza.teletalk.com.bd/', $notice->apply_url);
        $this->assertSame('2026-11-24', $notice->apply_from->toDateString());
        $this->assertSame('2026-12-24', $notice->apply_until->toDateString());
        $this->assertStringContainsString('03.06.2616.307.11.011.26.2558', $notice->summary);

        // Running again changes nothing.
        $this->artisan('notices:sync-teletalk')->assertSuccessful();
        $this->assertSame(1, Notice::query()->count());

        // The deadline is extended: same page, change recorded.
        $this->deadline = '2026-12-31T11:00:00.000Z';
        $this->artisan('notices:sync-teletalk')->assertSuccessful();
        $notice->refresh();
        $this->assertSame(1, Notice::query()->count());
        $this->assertSame('2026-12-31', $notice->apply_until->toDateString());
        $this->assertSame('Application deadline', $notice->changes[0]['field']);
    }

    public function test_dry_run_saves_nothing_and_publish_goes_live(): void
    {
        $this->fakeTeletalk();

        $this->artisan('notices:sync-teletalk', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Notice::query()->count());

        $this->artisan('notices:sync-teletalk', ['--publish' => true])->assertSuccessful();
        $this->assertTrue(Notice::query()->sole()->is_published);
    }

    public function test_admin_can_publish_several_drafts_at_once(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $drafts = Notice::factory()->count(3)->create(['is_published' => false]);

        Livewire::test(ListNotices::class)
            ->selectTableRecords($drafts->modelKeys())
            ->callAction(TestAction::make('publishSelected')->table()->bulk());

        $this->assertSame(3, Notice::query()->where('is_published', true)->count());
    }
}
