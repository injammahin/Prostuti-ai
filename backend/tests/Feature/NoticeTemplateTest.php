<?php

namespace Tests\Feature;

use App\Filament\Resources\Notices\Pages\EditNotice;
use App\Models\Exam;
use App\Models\Notice;
use App\Models\Post;
use App\Models\User;
use App\Services\PageShell;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class NoticeTemplateTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/template-'.uniqid());
        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/index.html", '<!doctype html><html lang="en"><head><title>Shell</title><meta name="description" content="Shell" /><meta name="robots" content="index, follow" /></head><body><div id="root"></div></body></html>');
        File::put("{$this->folder}/seo-content.json", json_encode(['exams' => [['slug' => 'combined-bank', 'name' => 'Combined Bank Jobs']]]));
        config(['seo.shell' => "{$this->folder}/index.html", 'seo.site' => 'https://bd3schools.com']);
        $this->travelTo(now()->setDate(2026, 11, 26)->setTime(10, 0));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function circular(array $attributes = []): Notice
    {
        return Notice::query()->forceCreate([
            'org' => 'Bangladesh Bank',
            'org_bn' => 'বাংলাদেশ ব্যাংক',
            'title' => 'Assistant Director (General) posts',
            'type' => 'circular',
            'summary' => 'Bangladesh Bank is hiring Assistant Directors.',
            'summary_bn' => 'বাংলাদেশ ব্যাংক সহকারী পরিচালক নিয়োগ দেবে।',
            'posts' => [['name' => 'Assistant Director (General)', 'grade' => '9th', 'vacancies' => '150'], ['name' => 'Officer (Cash)', 'grade' => '10th', 'vacancies' => '50']],
            'apply_from' => '2026-11-20',
            'apply_until' => '2026-12-10',
            'url' => 'https://www.bb.org.bd/career/circular.pdf',
            'apply_url' => 'https://erecruitment.bb.org.bd',
            'published_on' => '2026-11-20',
            'is_published' => true,
            ...$attributes,
        ]);
    }

    public function test_a_circular_gets_its_permanent_slug_bilingual_title_heading_and_description(): void
    {
        $notice = $this->circular();
        $second = $this->circular(['title' => 'Another Bangladesh Bank circular']);

        $this->assertSame('bangladesh-bank-job-circular-2026', $notice->slug);
        $this->assertSame('bangladesh-bank-job-circular-2026-2', $second->slug);
        $this->assertSame('200', $notice->totalVacancies());

        $description = $notice->metaDescription();
        $this->assertLessThanOrEqual(160, mb_strlen($description));
        $this->assertGreaterThan(100, mb_strlen($description));
        $this->assertStringContainsString('Bangladesh Bank Job Circular 2026', $description);
        $this->assertStringStartsWith('বাংলাদেশ ব্যাংক নিয়োগ ২০২৬', $description);
        $this->assertLessThanOrEqual(Notice::DESCRIPTION_LENGTH, mb_strlen($description));

        $html = $this->get('/notices/bangladesh-bank-job-circular-2026')->assertOk()
            ->assertSee('<title>বাংলাদেশ ব্যাংক নিয়োগ বিজ্ঞপ্তি ২০২৬: ২০০টি পদ | bd3schools</title>', false)
            ->assertSee('বাংলাদেশ ব্যাংক নিয়োগ বিজ্ঞপ্তি ২০২৬: ২০০টি পদ | Bangladesh Bank Job Circular 2026: 200 Posts</h1>', false)
            ->assertSee('Officer (Cash)')->assertSee('10th')
            ->assertSee('Total vacancies')->assertSee('200')
            ->assertSee('Apply online')->assertSee('https://erecruitment.bb.org.bd', false)
            ->assertSee('Application open')
            ->assertSee('href="/bank-jobs"', false)->assertDontSee('href="/exams/combined-bank"', false)->assertSee('href="/model-tests"', false)
            ->getContent();

        preg_match('#data-page>(.*?)</script>#s', $html, $ld);
        $graph = json_decode($ld[1], true)['@graph'];
        $this->assertSame(['NewsArticle', 'JobPosting', 'JobPosting', 'BreadcrumbList'], array_column($graph, '@type'));
        $this->assertSame('2026-11-20T00:00:00+06:00', $graph[0]['datePublished']);
        $this->assertSame('NewsArticle', $graph[0]['@type']);
        $this->assertSame('বাংলাদেশ ব্যাংক নিয়োগ বিজ্ঞপ্তি ২০২৬: ২০০টি পদ', $graph[0]['headline']);
        $this->assertSame('https://bd3schools.com/notices/category/bank', $graph[3]['itemListElement'][2]['item']);

        // Job search: the posts, the deadline in Dhaka time, who is hiring and where.
        $job = $graph[1];
        $this->assertSame('Assistant Director (General)', $job['title']);
        $this->assertSame('2026-11-20', $job['datePosted']);
        $this->assertSame('2026-12-10T23:59:59+06:00', $job['validThrough']);
        $this->assertSame(['@type' => 'Organization', 'name' => 'Bangladesh Bank', 'sameAs' => 'https://www.bb.org.bd'], $job['hiringOrganization']);
        $this->assertSame('BD', $job['jobLocation']['address']['addressCountry']);
        $this->assertSame(150, $job['totalJobOpenings']);
        $this->assertStringContainsString('<li>Officer (Cash) – 50 vacancies (Grade 10th)</li>', $job['description']);

        // Two circulars of one organisation never share a title.
        $this->assertSame('বাংলাদেশ ব্যাংক নিয়োগ বিজ্ঞপ্তি ২০২৬: ২০০টি পদ | Bangladesh Bank Job Circular 2026: 200 Posts', $second->circularHeading());
        $this->assertSame('NACTAR নিয়োগ বিজ্ঞপ্তি ২০২৬: ৯টি পদ | NACTAR Job Circular 2026: 9 Posts', $this->circular(['org' => 'NACTAR', 'org_bn' => null, 'vacancies' => '9'])->circularHeading());
    }

    public function test_search_titles_are_short_and_descriptions_are_whole_sentences_or_hand_written(): void
    {
        $long = $this->circular(['org' => 'Postmaster General Central Circle Dhaka', 'org_bn' => 'পোস্টমাস্টার জেনারেল, কেন্দ্রীয় সার্কেল, ঢাকা', 'vacancies' => '490']);
        $html = $this->get("/notices/{$long->slug}")->assertOk()->getContent();
        preg_match('#<title>(.*?)</title>#u', $html, $title);
        $this->assertLessThanOrEqual(70, mb_strlen(html_entity_decode($title[1])));
        $this->assertStringContainsString('পোস্টমাস্টার জেনারেল, কেন্দ্রীয় সার্কেল, ঢাকা নিয়োগ বিজ্ঞপ্তি ২০২৬: ৪৯০টি পদ | Postmaster General Central Circle Dhaka Job Circular 2026: 490 Posts</h1>', $html);

        $sentences = $this->circular(['type' => 'other', 'slug' => 'holidays', 'title' => 'Holidays 2027', 'title_bn' => 'ছুটি ২০২৭', 'summary_bn' => str_repeat('প্রথম বাক্যটি এখানে লেখা আছে। ', 4).'শেষ বাক্যটি অনেক লম্বা, '.str_repeat('এটি জায়গায় ধরবে না ', 10).'।']);
        $this->assertSame(trim(str_repeat('প্রথম বাক্যটি এখানে লেখা আছে। ', 4)).' Holidays 2027', $sentences->metaDescription());

        $sentences->update(['meta_description' => 'হাতে লেখা বিবরণ: ২৯ দিন ছুটি।']);
        $this->get('/notices/holidays')->assertSee('<meta name="description" content="হাতে লেখা বিবরণ: ২৯ দিন ছুটি।" />', false);
    }

    public function test_notices_and_blog_posts_link_to_each_other(): void
    {
        $tax = $this->circular(['org' => 'Taxes Zone-9 Dhaka', 'org_bn' => 'কর অঞ্চল-৯, ঢাকা', 'category' => 'govt', 'posts' => [['name' => 'Office Assistant cum Computer Typist', 'vacancies' => '3']]]);
        $guide = Post::factory()->create(['slug' => 'computer-typing-test-speed-preparation', 'title' => 'টাইপিং টেস্ট গাইড', 'category' => 'guide', 'is_published' => true, 'published_at' => now()->subDay()]);
        Post::factory()->create(['slug' => 'taxes-zone-job-exam-question-syllabus', 'title' => 'কর অঞ্চল প্রশ্ন (খসড়া)', 'is_published' => false, 'published_at' => null]);

        $this->get("/notices/{$tax->slug}")->assertOk()
            ->assertSee('href="/blog/computer-typing-test-speed-preparation"', false)->assertSee('টাইপিং টেস্ট গাইড')
            ->assertDontSee('কর অঞ্চল প্রশ্ন (খসড়া)');

        $this->get("/blog/{$guide->slug}")->assertOk()->assertSee("href=\"/notices/{$tax->slug}\"", false);
    }

    public function test_running_migrations_empties_the_page_cache(): void
    {
        $notice = $this->circular(['title' => 'Before']);
        $this->get("/notices/{$notice->slug}")->assertSee('Before');

        DB::table('notices')->where('id', $notice->id)->update(['title' => 'After']);
        $this->get("/notices/{$notice->slug}")->assertSee('Before');

        event(new MigrationsEnded('up'));
        $this->get("/notices/{$notice->slug}")->assertSee('After');
    }

    public function test_a_published_notice_can_be_taken_off_the_website(): void
    {
        $notice = $this->circular();
        $this->get("/notices/{$notice->slug}")->assertOk();

        $this->artisan('notices:publish', ['slugs' => [$notice->slug], '--unpublish' => true])->assertSuccessful();

        $this->assertFalse($notice->fresh()->is_published);
        $this->get("/notices/{$notice->slug}")->assertNotFound();
        $this->artisan('notices:publish', ['slugs' => ['no-such-notice'], '--unpublish' => true])->assertFailed();
    }

    public function test_job_search_data_is_only_on_open_circulars(): void
    {
        $this->assertSame([], $this->circular(['apply_until' => '2026-11-25'])->jobPostings());
        $this->assertSame([], $this->circular(['apply_until' => null])->jobPostings());
        $this->assertSame([], $this->circular(['type' => 'result', 'slug' => 'some-result'])->jobPostings());

        // One entry per post; a post with a grade is a permanent government job, anything else is left unsaid.
        $jobs = $this->circular(['posts' => [['name' => 'Officer', 'grade' => '9th', 'vacancies' => '12'], ['name' => 'Helper']]])->jobPostings();
        $this->assertSame(['Officer', 'Helper'], array_column($jobs, 'title'));
        $this->assertSame('FULL_TIME', $jobs[0]['employmentType']);
        $this->assertSame(12, $jobs[0]['totalJobOpenings']);
        $this->assertArrayNotHasKey('employmentType', $jobs[1]);
    }

    public function test_admission_notices_have_their_own_section_without_job_preparation(): void
    {
        $admission = $this->circular(['type' => 'schedule', 'slug' => 'gst-admission-2026-27-dates', 'org' => 'GST', 'title' => 'GST admission test dates', 'category' => 'admission', 'apply_until' => null]);

        $this->get('/notices/category/admission')->assertOk()->assertSee('GST admission test dates');
        $this->get("/notices/{$admission->slug}")->assertOk()->assertDontSee('/prepare/', false)->assertDontSee('JobPosting');
    }

    public function test_each_notice_offers_free_preparation_for_its_exam(): void
    {
        $petrobangla = $this->circular(['org' => 'Petrobangla', 'org_bn' => 'পেট্রোবাংলা', 'posts' => [['name' => 'Assistant Manager (Administration)', 'grade' => '9th', 'vacancies' => '97']]]);
        $dcOffice = $this->circular(['org' => 'DC Office Jashore', 'org_bn' => null, 'category' => 'govt', 'posts' => [['name' => 'Office Assistant', 'vacancies' => '5']]]);

        $this->get("/notices/{$petrobangla->slug}")->assertOk()
            ->assertSee('Free Petrobangla Assistant Manager preparation')
            ->assertSee('href="/prepare/petrobangla?from='.$petrobangla->slug.'&amp;post=Assistant+Manager"', false);

        $this->get("/notices/{$dcOffice->slug}")->assertOk()
            ->assertSee('Free govt job exam preparation')
            ->assertSee('href="/prepare/bcs-general?', false);

        // The sign-in page itself is never indexed.
        $this->get('/prepare/petrobangla')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_status_follows_the_deadline(): void
    {
        $this->assertSame('open', $this->circular()->currentStatus());
        $this->assertSame('closing', $this->circular(['apply_until' => '2026-11-28'])->currentStatus());
        $this->assertSame('upcoming', $this->circular(['apply_from' => now()->addDays(5)->toDateString(), 'apply_until' => now()->addDays(30)->toDateString(), 'status' => 'open'])->currentStatus());
        $this->assertSame('closed', $this->circular(['apply_until' => '2026-11-25', 'status' => 'open'])->currentStatus());
        $this->assertSame('result', $this->circular(['apply_until' => '2026-11-25', 'status' => 'result'])->currentStatus());
    }

    public function test_an_expired_circular_leaves_the_lists_but_keeps_its_page(): void
    {
        $this->circular(['title' => 'Still open circular']);
        $expired = $this->circular(['title' => 'Expired circular', 'apply_until' => '2026-11-25']);

        $this->get('/notices')->assertOk()->assertSee('Still open circular')->assertDontSee('Expired circular');
        $this->get('/notices/category/bank')->assertOk()->assertDontSee('Expired circular');
        $this->getJson(route('api.v1.notices'))->assertOk()->assertJsonMissing(['title' => 'Expired circular']);

        $this->get("/notices/{$expired->slug}")->assertOk()->assertSee('Application closed');

        // A result on the same page brings it back to the lists.
        $expired->applyUpdate(['status' => 'result']);
        $this->get('/notices')->assertSee('Expired circular');
    }

    public function test_drafts_are_hidden_but_the_admin_can_preview_them(): void
    {
        $draft = $this->circular(['is_published' => false]);

        $this->get("/notices/{$draft->slug}")->assertNotFound();
        $this->get(route('admin.notice-preview', $draft))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.notice-preview', $draft))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.notice-preview', $draft))
            ->assertOk()->assertSee('Preview')->assertSee('noindex, follow', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_can_duplicate_and_publish(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $notice = $this->circular();

        Livewire::test(EditNotice::class, ['record' => $notice->getRouteKey()])->callAction(TestAction::make('duplicate'));

        $copy = Notice::query()->latest('id')->first();
        $this->assertNotSame($notice->id, $copy->id);
        $this->assertFalse($copy->is_published);
        $this->assertSame('বাংলাদেশ ব্যাংক', $copy->org_bn);
        $this->assertNull($copy->apply_until);
        $this->assertSame('bangladesh-bank-job-circular-2026-2', $copy->slug);

        Livewire::test(EditNotice::class, ['record' => $copy->getRouteKey()])->callAction(TestAction::make('publish'));
        $this->assertFalse($copy->fresh()->is_published, 'A circular needs its application dates before it is published.');

        $copy->update(['apply_from' => now()->toDateString(), 'apply_until' => now()->addDays(20)->toDateString()]);
        Livewire::test(EditNotice::class, ['record' => $copy->getRouteKey()])->callAction(TestAction::make('publish'));
        $this->assertTrue($copy->fresh()->is_published);
    }

    public function test_import_creates_drafts_skips_duplicates_and_updates_the_same_page(): void
    {
        Exam::factory()->create(['slug' => 'combined-bank']);
        $existing = $this->circular();
        $file = "{$this->folder}/notices.json";
        File::put($file, json_encode([
            'create' => [
                ['org' => 'Rajuk', 'org_bn' => 'রাজউক', 'title' => 'Various posts', 'category' => 'autonomous', 'posts' => [['name' => 'Assistant Engineer', 'grade' => '9th', 'vacancies' => '12']], 'apply_until' => '2026-12-20', 'how_to_apply' => ['Open the portal', 'Pay the fee'], 'url' => 'https://rajuk.gov.bd/circular.pdf'],
                ['org' => 'Bangladesh Bank', 'title' => 'Same circular again', 'url' => 'https://www.bb.org.bd/career/circular.pdf'],
            ],
            'update' => [
                ['slug' => $existing->slug, 'status' => 'admit', 'exam_date' => '2027-01-10'],
            ],
        ]));

        $this->artisan('notices:import', ['file' => $file])->assertSuccessful();

        $draft = Notice::query()->firstWhere('slug', 'rajuk-job-circular-2026');
        $this->assertFalse($draft->is_published);
        $this->assertSame("Open the portal\nPay the fee", $draft->how_to_apply);
        $this->assertSame('12', $draft->totalVacancies());
        $this->assertSame(2, Notice::query()->count());

        $existing->refresh();
        $this->assertSame('admit', $existing->status);
        $this->assertSame(['Status', 'Exam date'], array_column($existing->changes, 'field'));

        File::put($file, json_encode([['org' => 'X']]));
        $this->artisan('notices:import', ['file' => $file])->assertFailed();
    }

    public function test_the_15_december_file_imports_every_notice_once_and_links_the_pairs(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(18, 0));
        $file = database_path('seeders/data/notices-2026-12-15.json');
        $data = json_decode((string) file_get_contents($file), true);

        foreach (array_column($data['update'], 'slug') as $slug) {
            $this->circular(['slug' => $slug, 'url' => "https://example.gov.bd/{$slug}", 'apply_url' => "https://{$slug}.teletalk.com.bd"]);
        }

        $exam = $this->circular(['slug' => 'bari-preparer-written-exam-2026', 'org' => 'BARI', 'type' => 'schedule', 'url' => 'https://example.gov.bd/bari', 'apply_url' => null]);
        $before = Notice::query()->count();

        // Several of them name the same home page (bpsc.gov.bd, bari.gov.bd) as their source.
        $this->artisan('notices:import', ['file' => $file])->assertSuccessful();
        $this->artisan('notices:import', ['file' => $file])->assertSuccessful();

        $added = Notice::query()->whereIn('slug', array_column($data['create'], 'slug'));
        $this->assertSame($before + 18, Notice::query()->count());
        $this->assertSame(10, (clone $added)->where('is_published', true)->count());
        $this->assertSame('2026-12-31', Notice::query()->firstWhere('slug', 'acc-job-circular-2026')->apply_until->toDateString());
        $this->get("/notices/{$exam->slug}")->assertOk()->assertSee('/notices/bari-preparer-written-result-2026', false);
        $this->get('/notices/bari-preparer-written-result-2026')->assertOk()->assertSee("/notices/{$exam->slug}", false);
        $this->get('/notices/blri-job-circular-2026')->assertNotFound();
    }

    public function test_import_skips_a_circular_known_only_by_its_portal(): void
    {
        $file = "{$this->folder}/notices.json";
        $nsi = ['org' => 'NSI', 'title' => '746 vacancies in 17 posts', 'apply_from' => '2026-12-03', 'apply_until' => '2026-12-23', 'url' => 'http://ndr.teletalk.com.bd/', 'apply_url' => 'http://ndr.teletalk.com.bd/'];
        File::put($file, json_encode(['create' => [$nsi]]));

        $this->artisan('notices:import', ['file' => $file])->assertSuccessful();
        $this->artisan('notices:import', ['file' => $file])->assertSuccessful();

        // The same portal with another opening date is another circular.
        File::put($file, json_encode(['create' => [['title' => 'A later NSI circular', 'apply_from' => '2027-03-01', 'url' => 'https://ndr.teletalk.com.bd'] + $nsi]]));
        $this->artisan('notices:import', ['file' => $file])->assertSuccessful();

        $this->assertSame(['nsi-job-circular-2026', 'nsi-job-circular-2026-2'], Notice::query()->orderBy('id')->pluck('slug')->all());
    }

    public function test_removed_copies_of_the_nsi_circular_lead_to_the_one_page_kept(): void
    {
        $nsi = ['org' => 'NSI', 'apply_from' => '2026-12-03', 'apply_until' => '2026-12-23', 'url' => 'http://ndr.teletalk.com.bd/', 'apply_url' => 'http://ndr.teletalk.com.bd/'];
        $kept = $this->circular($nsi);
        $this->circular($nsi);
        $this->circular($nsi);
        $other = $this->circular(['apply_from' => '2027-03-01'] + $nsi);
        $this->assertSame('nsi-job-circular-2026-4', $other->slug);

        (require database_path('migrations/2026_12_02_100000_remove_duplicate_nsi_notices.php'))->up();

        $this->assertSame([$kept->slug, $other->slug], Notice::query()->orderBy('id')->pluck('slug')->all());
        $this->get('/notices/nsi-job-circular-2026-2')->assertStatus(301)->assertRedirect('/notices/nsi-job-circular-2026');
        $this->get('/notices/nsi-job-circular-2026-3')->assertStatus(301)->assertRedirect('/notices/nsi-job-circular-2026');
        $this->get('/notices/nsi-job-circular-2026')->assertOk();
    }

    public function test_expired_notices_are_closed_and_the_cache_can_be_cleared(): void
    {
        $open = $this->circular(['apply_until' => '2026-11-25', 'status' => 'open']);
        $result = $this->circular(['apply_until' => '2026-11-25', 'status' => 'result']);

        $this->artisan('notices:close-expired')->assertSuccessful();

        $this->assertSame('closed', $open->fresh()->status);
        $this->assertSame('result', $result->fresh()->status);

        PageShell::remember('probe', fn (): string => 'old');
        $this->artisan('seo:refresh')->assertSuccessful();
        $this->assertSame('new', PageShell::remember('probe', fn (): string => 'new'));
    }
}
