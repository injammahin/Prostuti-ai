<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Notice;
use App\Models\Post;
use App\Services\PublicPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/seo-'.uniqid());
        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/index.html", '<!doctype html><html lang="en"><head><title>Shell</title><meta name="description" content="Shell" /><meta name="robots" content="index, follow" /><meta property="og:title" content="Shell" /></head><body><div id="root"></div><script type="module" src="/assets/app.js"></script></body></html>');
        File::put("{$this->folder}/seo-content.json", json_encode([
            'faqs' => [['What is bd3schools?', 'A free website.', 'bd3schools কী?', 'একটি ফ্রি ওয়েবসাইট।']], 'features' => [], 'steps' => [],
            'exams' => [['slug' => 'ntrca', 'name' => 'NTRCA', 'nameBn' => 'এনটিআরসিএ', 'orgShort' => 'NTRCA', 'org' => 'NTRCA', 'summary' => 'Teacher exam.', 'syllabusVersion' => '2025', 'stages' => [['type' => 'MCQ', 'marks' => 100, 'duration' => '1 hour', 'negative' => '0.25', 'pass' => '40%', 'subjects' => [['Bangla', 'বাংলা', 25]]]]]],
            'tools' => ['photoResizer' => ['path' => '/photo-signature-resizer', 'title' => 'ছবি রিসাইজার | bd3schools', 'description' => 'ছবি ৩০০×৩০০।', 'h1' => 'ছবি ও স্বাক্ষর রিসাইজার', 'h1En' => 'Photo & Signature Resizer', 'intro' => 'ভূমিকা।', 'sections' => [['heading' => 'মাপ', 'list' => ['ছবি ৩০০ × ৩০০ পিক্সেল']]], 'faq' => [['ছবির সাইজ কত?', '৩০০ × ৩০০।']]]],
            'legal' => ['updated' => '2026-11-25', 'pages' => ['about' => ['title' => ['About bd3schools', 'সম্পর্কে'], 'seo' => 'About Us | সম্পর্কে | bd3schools', 'description' => 'About us.', 'sections' => [['Who', 'কে', [['We are independent.', 'স্বাধীন']]]]]]],
        ]));
        config(['seo.shell' => "{$this->folder}/index.html", 'seo.site' => 'https://bd3schools.com']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_the_about_page_says_who_we_are_with_contact_and_faq_data(): void
    {
        $built = json_decode((string) File::get(base_path('../frontend/dist/seo-content.json')), true);
        File::put("{$this->folder}/seo-content.json", json_encode([...$built, 'contact' => ['email' => 'hello@bd3schools.test', 'facebook' => 'https://www.facebook.com/bd3schools']]));

        $html = $this->get('/about')->assertOk()->getContent();

        $this->assertStringContainsString('"@type":"Organization"', $html);
        $this->assertStringContainsString('"sameAs":["https://www.facebook.com/bd3schools"]', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('Is bd3schools safe and legitimate?', $html);
        $this->assertStringContainsString('free university admission preparation', $html);
        $this->assertStringContainsString(PublicPage::emailLink('hello@bd3schools.test', 'font-semibold text-primary'), $html);
        $this->assertStringNotContainsString('hello@bd3schools.test', $html);
        $this->assertStringContainsString('"founder":{"@id":"https://bd3schools.com/about#founder"}', $html);
        $this->assertStringContainsString('"@type":"Person"', $html);
        $this->assertStringContainsString('linkedin.com/in/in-jam-ifta-khar-nur-89063820a', $html);
        $this->assertStringContainsString('/team/mahin-nur.jpg', $html);
        $this->assertStringContainsString('href="/advertise"', $html);
        $this->assertStringContainsString('href="/advertise"', $this->get('/contact')->assertOk()->getContent());
    }

    public function test_the_advertise_page_shows_audience_numbers_and_how_to_reach_us(): void
    {
        $built = json_decode((string) File::get(base_path('../frontend/dist/seo-content.json')), true);
        File::put("{$this->folder}/seo-content.json", json_encode([...$built, 'contact' => ['email' => 'ads@bd3schools.test', 'phone' => '+880 1978-675507']]));

        $html = $this->get('/advertise')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" data-server href="https://bd3schools.com/advertise"', $html);
        $this->assertStringContainsString('2K+', $html);
        $this->assertStringContainsString('tel:+8801978675507', $html);
        $this->assertStringContainsString(PublicPage::emailLink('ads@bd3schools.test', 'text-primary'), $html);
        $this->assertStringContainsString('"contactType":"advertising"', $html);
        $this->assertStringContainsString('https://bd3schools.com/advertise', $this->get('/sitemap-pages.xml')->getContent());
    }

    public function test_an_article_is_complete_in_the_html(): void
    {
        $post = Post::factory()->create(['slug' => 'my-guide', 'title' => 'My <b>guide</b>', 'meta_title' => 'My guide title', 'body' => '<p>The full article text.</p>', 'lang' => 'bn', 'is_published' => true, 'published_at' => now()->subDay()]);

        $html = $this->get('/blog/my-guide')->assertOk()->assertHeaderMissing('Set-Cookie')->getContent();

        $this->assertStringContainsString('<html lang="bn"', $html);
        $this->assertStringContainsString('<title>My guide title | bd3schools</title>', $html);
        $this->assertStringContainsString('<link rel="canonical" data-server href="https://bd3schools.com/blog/my-guide" />', $html);
        $this->assertStringContainsString('The full article text.', $html);
        $this->assertStringContainsString('My &lt;b&gt;guide&lt;/b&gt;</h1>', $html);
        $this->assertStringContainsString('src="/assets/app.js"', $html);
        $this->assertStringNotContainsString('>Shell<', $html);

        preg_match('#<script type="application/ld\+json" data-page>(.*?)</script>#s', $html, $ld);
        $this->assertSame(['Article', 'BreadcrumbList'], array_column(json_decode($ld[1], true)['@graph'], '@type'));
        preg_match('#id="server-data">(.*?)</script>#s', $html, $data);
        $this->assertSame($post->slug, json_decode($data[1], true)['data']['blog-my-guide']['data']['slug']);
    }

    public function test_an_article_with_an_faq_section_gets_faq_data_and_shows_when_it_was_updated(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 2)->setTime(10, 0));
        Post::factory()->create([
            'slug' => 'faq-guide',
            'body' => '<p>Intro.</p><h2>সাধারণ জিজ্ঞাসা (FAQ)</h2><h3>প্রশ্ন এক?</h3><p>উত্তর <strong>এক</strong>।</p><h3>প্রশ্ন দুই?</h3><p>উত্তর দুই।</p><p>আরও।</p><h2>শেষ কথা</h2><h3>Not a question</h3><p>Not an answer.</p>',
            'is_published' => true,
            'published_at' => now()->subDays(5),
            'updated_at' => now(),
        ]);

        $html = $this->get('/blog/faq-guide')->assertOk()->assertSee('Updated <time datetime=', false)->getContent();

        preg_match('#<script type="application/ld\+json" data-page>(.*?)</script>#s', $html, $ld);
        $graph = json_decode($ld[1], true)['@graph'];
        $this->assertSame(['Article', 'FAQPage', 'BreadcrumbList'], array_column($graph, '@type'));
        $this->assertSame([
            ['@type' => 'Question', 'name' => 'প্রশ্ন এক?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'উত্তর এক।']],
            ['@type' => 'Question', 'name' => 'প্রশ্ন দুই?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'উত্তর দুই।আরও।']],
        ], $graph[1]['mainEntity']);

        // Published and not changed since: no "Updated" line.
        Post::factory()->create(['slug' => 'fresh', 'is_published' => true, 'published_at' => now()->subHour(), 'updated_at' => now()]);
        $this->get('/blog/fresh')->assertOk()->assertDontSee('Updated <time', false);
    }

    public function test_pages_show_changes_made_in_the_admin_panel_at_once(): void
    {
        $post = Post::factory()->create(['slug' => 'a', 'body' => '<p>Old text</p>', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->get('/blog/a')->assertSee('Old text');
        $post->update(['body' => '<p>New text</p>']);
        $this->get('/blog/a')->assertSee('New text')->assertDontSee('Old text');
        $post->update(['is_published' => false]);
        $this->get('/blog/a')->assertNotFound();
    }

    public function test_a_notice_has_both_languages_and_its_official_link(): void
    {
        Exam::factory()->create(['slug' => 'ntrca']);
        $notice = Notice::factory()->create(['type' => 'schedule', 'title' => 'Exam on 11 December', 'title_bn' => 'পরীক্ষা ১১ ডিসেম্বর', 'summary_bn' => 'বাংলা সারাংশ', 'url' => 'https://bpsc.gov.bd/x']);

        // Bangla first, as most readers search in Bangla; the section is shown as a label.
        $this->get("/notices/{$notice->slug}")->assertOk()
            ->assertSee('<title>পরীক্ষা ১১ ডিসেম্বর | bd3schools</title>', false)
            ->assertSee('পরীক্ষা ১১ ডিসেম্বর | Exam on 11 December</h1>', false)
            ->assertSee('href="/notices/category/'.$notice->section().'"', false)
            ->assertSee('বাংলা সারাংশ')
            ->assertSee('https://bpsc.gov.bd/x');
        $this->get('/notices')->assertOk()->assertSee('পরীক্ষা ১১ ডিসেম্বর | Exam on 11 December')
            ->assertSee('<title>Govt Job Circular 2026 | সরকারি চাকরির নিয়োগ বিজ্ঞপ্তি | bd3schools</title>', false);
    }

    public function test_a_notice_has_a_place_where_the_website_asks_guests_to_sign_in_for_its_exam(): void
    {
        $notice = Notice::factory()->create(['title' => 'NSI Assistant Director circular']);

        $html = $this->get("/notices/{$notice->slug}")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<div data-signin="[^"]*NSI Assistant Director circular[^"]*" class="no-print mt-6 empty:hidden"></div>#', $html);
    }

    public function test_every_public_page_has_its_own_title_h1_and_canonical(): void
    {
        $titles = [];

        foreach (['/', '/blog', '/notices', '/calendar', '/exams', '/ntrca', '/daily', '/about', '/contact'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#', $html, $title);
            $titles[] = $title[1];
            $this->assertSame(1, substr_count($html, '<h1'), $path);
            $this->assertSame($path !== '/ntrca', str_contains($html, '<link rel="canonical" data-server href="https://bd3schools.com'.$path.'" />'), $path);
        }

        $this->assertSame($titles, array_unique($titles));
    }

    public function test_unknown_pages_are_a_real_404_without_indexing(): void
    {
        foreach (['/nope', '/blog/nope', '/notices/nope', '/exams/nope', '/terms-old'] as $path) {
            $this->get($path)->assertNotFound()->assertSee('noindex', false)->assertDontSee('rel="canonical"', false);
        }
    }

    public function test_the_api_admin_and_app_are_left_alone(): void
    {
        $this->getJson('/api/v1/notices')->assertOk()->assertJsonStructure(['data']);
        $this->getJson('/api/v1/nope')->assertNotFound()->assertHeader('Content-Type', 'application/json');
        $this->get('/admin')->assertRedirect();
        $this->get('/admin/nope')->assertNotFound()->assertDontSee('id="root"', false);
        $this->get('/up')->assertOk();
        $this->get('/app/progress')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->assertSee('<div id="root"></div>', false);

        foreach (['/go/some-share-link', '/search', '/questions', '/admission/subject/physics'] as $path) {
            $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        }

        $this->get('/questions/999999-gone')->assertRedirect('/bcs');
        $this->get('/login')->assertOk()->assertSee('<div id="root"></div>', false);

        // The university admission portal opens like the job portal, also on a direct visit, and stays out of search.
        $this->get('/uni')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->assertSee('<div id="root"></div>', false);
        $this->get('/uni/notices/some-notice')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_the_thin_pages_audit_counts_words_on_sitemap_pages(): void
    {
        $this->artisan('seo:thin-pages', ['--section' => ['pages'], '--min' => 100000])
            ->expectsOutputToContain('pages under 100000 words')
            ->assertSuccessful();

        $this->assertStringContainsString('/about', (string) file_get_contents(storage_path('app/thin-pages.csv')));
    }

    public function test_the_photo_resizer_page_is_sent_with_its_guide_and_faq(): void
    {
        $this->get('/photo-signature-resizer')->assertOk()
            ->assertSee('ছবি ও স্বাক্ষর রিসাইজার')
            ->assertSee('ছবি ৩০০ × ৩০০ পিক্সেল')
            ->assertSee('FAQPage', false);

        $this->get('/sitemap-pages.xml')->assertSee('/photo-signature-resizer', false);
    }
}
