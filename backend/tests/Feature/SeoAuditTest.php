<?php

namespace Tests\Feature;

use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\CurrentAffair;
use App\Models\Notice;
use App\Models\PageView;
use App\Models\Post;
use App\Models\Setting;
use App\Services\PageShell;
use App\Services\SearchVisits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * One address per page, no thin pages left in search results, and first HTML that matches what React shows.
 */
class SeoAuditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function movedPages(): array
    {
        return [
            'NTRCA syllabus' => ['/exams/ntrca', '/ntrca'],
            'primary syllabus' => ['/exams/primary-teacher', '/primary-teacher'],
            'bank syllabus' => ['/exams/combined-bank', '/bank-jobs'],
            'weekly copy in the blog' => ['/blog/current-affairs-2026-11-29', '/current-affairs/week/2026-11-29'],
            'report of one question' => ['/contact?question=4312', '/contact#question=4312'],
            'removed post' => ['/blog/petrobangla-job-circular-2026', '/exams/petrobangla'],
        ];
    }

    #[DataProvider('movedPages')]
    public function test_duplicate_and_old_addresses_move_for_good(string $from, string $to): void
    {
        $this->get($from)->assertStatus(301)->assertRedirect($to);
    }

    public function test_the_paper_practice_app_stays_out_of_search_results(): void
    {
        foreach (['/bcs-papers', '/bcs-papers/33'] as $path) {
            $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        }
    }

    public function test_a_replaced_post_wins_over_its_redirect_when_it_is_published_again(): void
    {
        Post::factory()->create(['slug' => 'petrobangla-job-circular-2026', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->get('/blog/petrobangla-job-circular-2026')->assertOk();
    }

    public function test_an_old_unit_letter_leads_to_the_unit_and_made_up_ones_stay_missing(): void
    {
        $unit = AdmissionUnit::query()->whereRelation('institution', 'code', 'ru')->where('code', 'A')->firstOrFail();

        $this->get('/admission/ru/a')->assertStatus(301)->assertRedirect('/admission/ru/'.($unit->slug ?: 'A'));
        $this->get('/admission/RU')->assertStatus(301)->assertRedirect('/admission/ru');
        $this->get('/admission/ru/nothing')->assertNotFound();
        $this->get('/admission/nowhere/A')->assertNotFound();
    }

    public function test_units_without_questions_wait_outside_search_results(): void
    {
        $unit = AdmissionUnit::query()->whereRelation('institution', 'code', 'ru')->where('code', 'A')->firstOrFail();
        $path = '/admission/ru/'.($unit->slug ?: 'A');

        $this->get($path)->assertOk()->assertSee('noindex, follow', false);
        $this->get('/sitemap-admission.xml')->assertOk()->assertDontSee("{$path}<", false);

        AdmissionQuestionSet::query()->forceCreate(['admission_unit_id' => $unit->id, 'session' => '2025-26', 'status' => AdmissionQuestionSet::STATUS_PUBLISHED]);
        PageShell::refresh();

        $this->get('/sitemap-admission.xml')->assertOk()->assertSee("{$path}<", false);
    }

    public function test_a_short_page_keeps_its_place_while_new_or_when_people_find_it_in_a_search_engine(): void
    {
        $this->assertTrue(SearchVisits::worthIndexing('/questions/5', now()->subDays(10)));
        $this->assertFalse(SearchVisits::worthIndexing('/questions/5', now()->subYear()));

        PageView::query()->create(['visitor_id' => 'a', 'path' => '/questions/5-some-words', 'referrer' => 'www.facebook.com', 'device' => 'mobile', 'created_at' => now()]);
        PageShell::refresh();
        $this->assertFalse(SearchVisits::worthIndexing('/questions/5', now()->subYear()));

        PageView::query()->create(['visitor_id' => 'a', 'path' => '/questions/5-some-words', 'referrer' => 'www.google.com', 'device' => 'mobile', 'created_at' => now()]);
        PageShell::refresh();
        $this->assertTrue(SearchVisits::worthIndexing('/questions/5-other-words', now()->subYear()));
        $this->assertFalse(SearchVisits::worthIndexing('/questions/55', now()->subYear()));
    }

    public function test_a_weeks_blog_copy_is_not_in_the_sitemap(): void
    {
        CurrentAffair::query()->create(['slug' => 'some-question', 'week_start' => '2026-11-29', 'scope' => 'national', 'question' => 'প্রশ্ন?', 'answer' => 'উত্তর', 'detail' => 'বিস্তারিত।', 'position' => 1, 'is_published' => true]);

        $this->get('/sitemap-blog.xml')->assertOk()->assertDontSee('current-affairs-2026', false);
        $this->get('/sitemap-current-affairs.xml')->assertOk()->assertSee('/current-affairs/week/2026-11-29', false);
        $this->get('/current-affairs/week/2026-11-29')->assertOk();
    }

    public function test_sign_in_pages_say_noindex_in_the_html_under_their_own_title(): void
    {
        $home = $this->get('/')->getContent();
        preg_match('#<title>(.*?)</title>#', $home, $title);

        foreach (['/login', '/signup'] as $path) {
            $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('<meta name="robots" content="noindex, follow" />', false)
                ->assertDontSee($title[0], false);
        }
    }

    public function test_the_home_page_is_in_bangla_like_the_page_react_shows(): void
    {
        Notice::factory()->create(['published_on' => now()]);

        $this->get('/')->assertOk()->assertSee('<html lang="bn"', false)
            ->assertSee('</span> ও সরকারি চাকরির পরীক্ষার প্রস্তুতি</h1>', false);
    }

    public function test_the_announcement_is_part_of_the_first_html_and_changes_at_once(): void
    {
        $this->get('/notices')->assertOk()->assertDontSee('data-announcement="', false);

        Setting::put(['announcement_enabled' => true, 'announcement_text' => 'নতুন খবর', 'announcement_link' => '/notices']);

        $this->get('/notices')->assertOk()->assertSee('data-announcement="নতুন খবর"', false);
        $this->get('/study-abroad/en')->assertOk()->assertDontSee('data-announcement="', false);
    }

    public function test_the_study_abroad_sitemap_pairs_the_two_languages(): void
    {
        $this->get('/sitemap-study-abroad.xml')->assertOk()
            ->assertSee('<xhtml:link rel="alternate" hreflang="bn" href="https://bd3schools.com/study-abroad/bn"/>', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="en" href="https://bd3schools.com/study-abroad/en"/>', false);
    }
}
