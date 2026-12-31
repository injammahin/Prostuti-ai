<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReferencePagesTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/seo-'.uniqid());
        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/index.html", '<!doctype html><html lang="en"><head><title>Shell</title><meta name="description" content="Shell" /><meta name="robots" content="index, follow" /><meta property="og:title" content="Shell" /></head><body><div id="root"></div><script type="module" src="/assets/app.js"></script></body></html>');
        File::put("{$this->folder}/seo-content.json", json_encode(['faqs' => [], 'features' => [], 'steps' => [], 'exams' => [], 'legal' => ['updated' => '2026-11-25', 'pages' => []]]));
        config(['seo.shell' => "{$this->folder}/index.html", 'seo.site' => 'https://bd3schools.com']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_the_holiday_list_shows_all_twenty_nine_holidays_of_2027_with_faq_data(): void
    {
        $this->get('/holidays-2027')
            ->assertOk()
            ->assertSee('<title>সরকারি ছুটির তালিকা ২০২৭', false)
            ->assertSee('<link rel="canonical" data-server href="https://bd3schools.com/holidays-2027" />', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('ঈদুল ফিতর')
            ->assertSee('২৯');
    }

    public function test_todays_date_page_shows_the_bangla_and_hijri_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00', 'Asia/Dhaka'));

        $this->get('/ajker-tarikh')
            ->assertOk()
            ->assertSee('১৬ ডিসেম্বর ২০২৬')
            ->assertSee('১ পৌষ ১৪৩৩');
    }

    public function test_each_district_has_its_own_page_with_its_upazilas(): void
    {
        $this->get('/districts/coxs-bazar')
            ->assertOk()
            ->assertSee('কক্সবাজার জেলা')
            ->assertSee('টেকনাফ')
            ->assertSee('<link rel="canonical" data-server href="https://bd3schools.com/districts/coxs-bazar" />', false)
            ->assertSee('"@type":["Place","AdministrativeArea"]', false)
            ->assertSee('"@type":"TouristAttraction"', false);

        $this->get('/districts')->assertOk()->assertSee('/districts/chapainawabganj', false);
        $this->get('/districts/nope')->assertNotFound()->assertSee('পাতাটি খুঁজে পাওয়া যায়নি');
    }

    public function test_any_missing_address_gets_the_websites_own_404_page_but_the_api_gets_json(): void
    {
        $this->get('/0123456789abcdef0123456789abcdef.txt')
            ->assertNotFound()
            ->assertSee('পাতাটি খুঁজে পাওয়া যায়নি')
            ->assertSee('/holidays-2027', false)
            ->assertSee('noindex', false);

        $this->getJson('/api/v1/nothing-here')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_the_calendar_and_pdf_library_render_and_every_reference_page_is_in_the_sitemap(): void
    {
        $this->get('/calendar-2027')->assertOk()->assertSee('২০২৭ সালের ক্যালেন্ডার');
        $this->get('/pdf-library')->assertOk()->assertSee('PDF লাইব্রেরি')->assertDontSee('ফ্রি PDF লাইব্রেরি');

        $this->get('/sitemap-pages.xml')
            ->assertOk()
            ->assertSee('https://bd3schools.com/holidays-2027', false)
            ->assertSee('https://bd3schools.com/ajker-tarikh', false)
            ->assertSee('https://bd3schools.com/districts/dhaka', false);
    }
}
