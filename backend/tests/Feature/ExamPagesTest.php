<?php

namespace Tests\Feature;

use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Exam;
use App\Models\Notice;
use App\Models\Post;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExamPagesTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/exam-pages-'.uniqid());
        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/index.html", '<!doctype html><html lang="en"><head><title>Shell</title><meta name="description" content="Shell" /><meta name="robots" content="index, follow" /></head><body><div id="root"></div></body></html>');
        File::put("{$this->folder}/seo-content.json", json_encode(['exams' => [], 'legal' => ['updated' => '2026-11-25', 'pages' => []]]));
        config(['seo.shell' => "{$this->folder}/index.html", 'seo.site' => 'https://bd3schools.com']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    /** A 41st BCS with enough questions to be shown in search results. */
    private function paper(): Subject
    {
        $subject = Subject::factory()->create(['slug' => 'bd-affairs', 'name' => 'Bangladesh Affairs', 'name_bn' => 'বাংলাদেশ বিষয়াবলি']);

        foreach (range(1, 20) as $number) {
            Question::factory()->create(['ref' => "bcs41_q{$number}", 'source' => '41st BCS', 'subject_id' => $subject->id, 'status' => 'live', 'lang' => 'bn', 'body' => "প্রশ্ন নম্বর {$number} <b>", 'options' => ['এক', 'দুই', 'তিন', 'চার'], 'answer_index' => 2, 'explanation' => "এই উত্তরটি সঠিক হওয়ার বিস্তারিত ব্যাখ্যা {$number}।"]);
        }

        return $subject;
    }

    public function test_a_paper_page_shows_every_question_with_its_answer(): void
    {
        $this->paper();

        $html = $this->get('/bcs/41st-bcs-question-solution')->assertOk()->assertHeaderMissing('Set-Cookie')->getContent();

        $this->assertStringContainsString('<html lang="bn"', $html);
        $this->assertStringContainsString('<link rel="canonical" data-server href="https://bd3schools.com/bcs/41st-bcs-question-solution" />', $html);
        $this->assertStringContainsString('index, follow', $html);
        $this->assertSame(20, substr_count($html, 'class="qa"'));
        $this->assertStringContainsString('প্রশ্ন নম্বর 1 &lt;b&gt;', $html);
        $this->assertStringContainsString('সঠিক উত্তর: গ) তিন', $html);
        $this->assertStringContainsString('বিস্তারিত ব্যাখ্যা 20।', $html);
        $this->assertStringContainsString('/bcs/subject/bangladesh-affairs', $html);

        $this->get('/bcs')->assertOk()->assertSee('/bcs/41st-bcs-question-solution', false);
        $this->get('/bcs/subject/bangladesh-affairs')->assertOk()->assertSee('প্রশ্ন নম্বর 7', false);
        $this->get('/bcs/40th-bcs-question-solution')->assertNotFound();
        $this->get('/bcs/subject/nothing')->assertNotFound();
    }

    public function test_old_addresses_lead_to_the_new_page(): void
    {
        $this->get('/blog/41th-bcs-question-solution-pdf')->assertStatus(301)->assertRedirect('/bcs/41st-bcs-question-solution');
        $this->get('/bcs/41')->assertStatus(301)->assertRedirect('/bcs/41st-bcs-question-solution');
        $this->get('/bcs/41th-bcs-question-solution')->assertStatus(301)->assertRedirect('/bcs/41st-bcs-question-solution');
        $this->get('/quiz')->assertStatus(301)->assertRedirect('/daily');
        $this->get('/blog/99th-bcs-question-solution-pdf')->assertNotFound();
    }

    public function test_an_explanation_copied_from_another_site_is_never_shown(): void
    {
        $this->paper();
        Question::query()->where('ref', 'bcs41_q3')->firstOrFail()->update(['explanation' => 'বিস্তারিত দেখুন Live MCQ অ্যাপে, সব ব্যাখ্যা সেখানে আছে।']);

        $this->get('/bcs/41st-bcs-question-solution')->assertOk()->assertDontSee('Live MCQ');
        $this->getJson('/api/v1/past-papers/41')->assertOk()->assertDontSee('Live MCQ')->assertJsonPath('questions.2.explanation', null);
    }

    public function test_pages_show_a_changed_question_at_once(): void
    {
        $this->paper();
        $this->get('/bcs/41st-bcs-question-solution')->assertOk();

        Question::query()->where('ref', 'bcs41_q5')->firstOrFail()->update(['body' => 'সংশোধিত প্রশ্ন']);

        $this->get('/bcs/41st-bcs-question-solution')->assertSee('সংশোধিত প্রশ্ন', false);
    }

    public function test_the_model_test_page_exists_even_before_any_test_is_published(): void
    {
        $this->paper();

        $this->get('/model-tests')->assertOk()->assertSee('/bcs/41st-bcs-question-solution', false)->assertDontSee('/app/model-test"', false);
        $this->get('/sitemap-pages.xml')->assertSee('/model-tests</loc>', false);
    }

    public function test_a_notice_names_its_official_source(): void
    {
        Notice::factory()->create(['slug' => 'known', 'org' => 'BPSC', 'url' => 'https://files.example.com/notice.pdf', 'is_published' => true, 'published_on' => now()->subDay()]);
        Notice::factory()->create(['slug' => 'other', 'org' => 'LGED', 'url' => 'https://lged.gov.bd/notice/5', 'is_published' => true, 'published_on' => now()->subDay()]);

        $this->get('/notices/known')->assertOk()->assertSee('href="https://bpsc.gov.bd"', false)->assertSee('https://files.example.com/notice.pdf', false);
        $this->get('/notices/other')->assertOk()->assertSee('href="https://lged.gov.bd"', false);
    }

    public function test_a_hub_with_few_questions_is_kept_out_of_search_and_the_sitemap(): void
    {
        Exam::factory()->create(['slug' => 'ntrca']);

        $this->get('/ntrca')->assertOk()->assertSee('noindex, follow', false);
        $this->get('/sitemap-pages.xml')->assertOk()->assertDontSee('/ntrca</loc>', false);
    }

    public function test_the_sitemap_lists_only_final_addresses_with_their_dates(): void
    {
        $this->paper();
        Post::factory()->create(['slug' => '41th-bcs-question-solution-pdf', 'is_published' => true, 'published_at' => now()->subDay()]);
        Post::factory()->create(['slug' => 'my-guide', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->assertSee('https://bd3schools.com/sitemap-bcs.xml', false);
        $this->get('/sitemap-blog.xml')->assertSee('/blog/my-guide</loc>', false)->assertDontSee('41th-bcs', false);
        $this->get('/sitemap-bcs.xml')->assertSee('/bcs/41st-bcs-question-solution</loc><lastmod>', false);
        $this->get('/sitemap-other.xml')->assertNotFound();
    }

    public function test_the_website_can_load_a_page_without_a_reload(): void
    {
        $this->paper();

        $this->getJson('/api/v1/pages?path=/bcs/41st-bcs-question-solution')->assertOk()
            ->assertJsonPath('path', '/bcs/41st-bcs-question-solution')
            ->assertJsonPath('json_ld.@graph.0.@type', 'Article');
        $this->getJson('/api/v1/pages?path=/bcs/40th-bcs-question-solution')->assertNotFound();
        $this->getJson('/api/v1/pages?path=https://example.com')->assertUnprocessable();
    }

    public function test_reading_an_article_does_not_change_when_it_was_updated(): void
    {
        $post = Post::factory()->create(['slug' => 'my-guide', 'is_published' => true, 'published_at' => now()->subWeek(), 'updated_at' => now()->subDay()]);

        $this->travel(1)->hours();
        $this->getJson('/api/v1/posts/my-guide')->assertOk();

        $this->assertEquals($post->updated_at->timestamp, $post->fresh()->updated_at->timestamp);
    }

    public function test_a_question_has_a_page_only_with_a_long_explanation(): void
    {
        $this->paper();
        $long = Question::query()->where('ref', 'bcs41_q4')->firstOrFail();
        $long->update(['body' => 'বাংলাদেশের রাজধানী কোনটি', 'explanation' => implode(' ', array_fill(0, 15, 'শব্দ'))]);
        $short = Question::query()->where('ref', 'bcs41_q5')->firstOrFail();

        preg_match('#<loc>https://bd3schools\.com(/questions/[^<]+)</loc>#', $this->get('/sitemap-questions.xml')->assertOk()->getContent(), $found);
        $this->assertStringStartsWith("/questions/{$long->id}-", $found[1]);
        $html = $this->get($found[1])->assertOk()->getContent();
        $this->assertStringContainsString('<title>বাংলাদেশের রাজধানী কোনটি – ৪১তম বিসিএস | bd3schools</title>', $html);
        $this->assertStringContainsString('বাংলাদেশের রাজধানী কোনটি — সঠিক উত্তর: তিন।', $html);
        $this->assertStringContainsString('/bcs/41st-bcs-question-solution#q4', $html);
        $this->assertStringContainsString('সাধারণ জিজ্ঞাসা (FAQ)', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('প্রশ্নটি কোন পরীক্ষায় এসেছিল?', $html);
        $this->get('/bcs/41st-bcs-question-solution')->assertSee($found[1], false);

        $this->get("/questions/{$long->id}-another-text")->assertStatus(301)->assertRedirect($found[1]);
        $this->get("/questions/{$short->id}-x")->assertStatus(301)->assertRedirect('/bcs/41st-bcs-question-solution');

        config(['seo.questions_on_hold' => [41]]);
        $this->artisan('cache:clear');
        $this->get($found[1])->assertRedirect('/bcs');
    }

    public function test_questions_from_other_real_exams_and_admission_papers_have_pages_but_practice_questions_do_not(): void
    {
        $explained = implode(' ', array_fill(0, 16, 'ব্যাখ্যা'));
        $exam = Exam::factory()->create(['slug' => 'ntrca', 'name' => 'NTRCA']);
        $ntrca = Question::factory()->create(['exam_id' => $exam->id, 'source' => '17th NTRCA (School)', 'lang' => 'bn', 'body' => 'শিক্ষক নিবন্ধনের একটি প্রশ্ন', 'options' => ['ক', 'খ', 'গ', 'ঘ'], 'answer_index' => 1, 'explanation' => $explained]);
        $practice = Question::factory()->create(['exam_id' => $exam->id, 'source' => null, 'body' => 'অনুশীলনের প্রশ্ন', 'explanation' => $explained]);
        $guess = Question::factory()->create(['exam_id' => $exam->id, 'source' => 'Petrobangla Upcoming Exam Analysis', 'body' => 'সম্ভাব্য প্রশ্ন', 'explanation' => $explained]);
        $unit = AdmissionUnit::query()->whereRelation('institution', 'code', 'ru')->where('code', 'A')->firstOrFail();
        AdmissionQuestionSet::query()->forceCreate(['admission_unit_id' => $unit->id, 'session' => '2025-26', 'status' => AdmissionQuestionSet::STATUS_PUBLISHED]);
        $admission = Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'number_in_paper' => 7, 'lang' => 'bn', 'body' => 'ভর্তি পরীক্ষার একটি প্রশ্ন', 'explanation' => $explained]);
        $unpublished = Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2024-25', 'body' => 'অপ্রকাশিত সেটের প্রশ্ন', 'explanation' => $explained]);

        $sitemap = $this->get('/sitemap-questions.xml')->assertOk()->getContent();
        foreach ([$practice, $guess, $unpublished] as $none) {
            $this->assertStringNotContainsString("/questions/{$none->id}-", $sitemap);
        }

        preg_match("#/questions/{$ntrca->id}-[^<]+#", $sitemap, $found);
        $this->get($found[0])->assertOk()
            ->assertSee('<title>শিক্ষক নিবন্ধনের একটি প্রশ্ন – ১৭তম শিক্ষক নিবন্ধন | bd3schools</title>', false)
            ->assertSee('href="/ntrca"', false)
            ->assertSee('সঠিক উত্তর: খ) খ', false);

        preg_match("#/questions/{$admission->id}-[^<]+#", $sitemap, $found);
        $this->get($found[0])->assertOk()
            ->assertSee('/admission/ru/A/2025-26#q7', false)
            ->assertSee('ভর্তি পরীক্ষার একটি প্রশ্ন');
        $this->get('/admission/ru/A/2025-26')->assertOk()->assertSee($found[0], false);
    }

    public function test_a_subject_page_has_notes_instead_of_the_full_explanations(): void
    {
        $this->paper();
        Question::query()->where('ref', 'bcs41_q4')->firstOrFail()->update(['explanation' => 'প্রথম বাক্যটি এখানে আছে। দ্বিতীয় বাক্যটি শুধু পরীক্ষার পাতায়।']);

        $this->get('/bcs/subject/bangladesh-affairs')->assertOk()
            ->assertSee('প্রথম বাক্যটি এখানে আছে।')
            ->assertDontSee('দ্বিতীয় বাক্যটি')
            ->assertSee('/bcs/41st-bcs-question-solution#q4', false);
    }

    public function test_an_api_request_without_a_sign_in_gets_401(): void
    {
        $this->get('/api/v1/me')->assertUnauthorized();
    }
}
