<?php

namespace Tests\Feature;

use App\Services\StudyAbroadEnglish;
use App\Services\StudyAbroadPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyAbroadPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_lists_every_country_guide(): void
    {
        $this->get('/study-abroad')->assertOk()
            ->assertSee('বিদেশে উচ্চশিক্ষা — সম্পূর্ণ গাইড')
            ->assertSee('/study-abroad/canada')
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_country_guide_shows_sourced_figures(): void
    {
        $this->get('/study-abroad/uk')->assertOk()
            ->assertSee('£558')
            ->assertSee('https://www.gov.uk/student-visa/money')
            ->assertSee('"@type":"HowTo"', false);
    }

    public function test_unknown_pages_are_not_found(): void
    {
        $this->get('/study-abroad/mars')->assertNotFound();
        $this->get('/study-abroad/canada/mars')->assertNotFound();
        $this->get('/study-abroad/tools/mars')->assertNotFound();
    }

    public function test_every_listed_page_renders(): void
    {
        foreach (StudyAbroadPages::paths()->keys() as $path) {
            $this->get($path)->assertOk()->assertSee('সর্বশেষ যাচাই');
        }
    }

    public function test_tool_page_passes_official_figures_to_the_calculator(): void
    {
        $this->get('/study-abroad/tools/bank-statement-calculator')->assertOk()
            ->assertSee('data-tool="bank-statement-calculator"', false)
            ->assertSee('23448');
    }

    public function test_every_fact_has_an_official_source(): void
    {
        foreach (StudyAbroadPages::data()['countries'] as $country) {
            foreach ($country['facts'] as $fact) {
                $this->assertStringStartsWith('https://', $fact['source'], "{$country['slug']}: {$fact['label']}");
            }
        }
    }

    public function test_every_english_page_renders_in_the_abroad_website(): void
    {
        $paths = StudyAbroadEnglish::paths()->keys();
        $this->assertCount(17, $paths);

        foreach ($paths as $path) {
            $this->get($path)->assertOk()
                ->assertSee('<html lang="en"', false)
                ->assertSee('rel="canonical" data-server href="https://bd3schools.com'.$path.'"', false)
                ->assertSee('data-helpful', false);
        }

        $this->get('/study-abroad/en/mars')->assertNotFound();
        $this->get('/study-abroad/en/tools/mars')->assertNotFound();
    }

    public function test_english_and_bangla_pages_name_each_other(): void
    {
        foreach (['/study-abroad/en/uk', '/study-abroad/uk'] as $path) {
            $this->get($path)
                ->assertSee('hreflang="en" href="https://bd3schools.com/study-abroad/en/uk"', false)
                ->assertSee('hreflang="bn" href="https://bd3schools.com/study-abroad/uk"', false);
        }

        $this->get('/study-abroad/canada/cost')->assertOk()->assertDontSee('hreflang', false);
    }

    public function test_english_facts_keep_the_official_source_of_the_same_bangla_fact(): void
    {
        $this->get('/study-abroad/en/uk')->assertSee('£776 a year for students')->assertSee('how-much-pay');
        $this->get('/study-abroad/en/usa')->assertSee('USD 350 for an F visa')->assertSee('https://www.ice.gov/sevis/i901');
    }

    public function test_the_section_has_its_own_sitemap(): void
    {
        $this->get('/sitemap-study-abroad.xml')->assertOk()->assertSee('/study-abroad/en/canada')->assertSee('/study-abroad/canada/cost');
        $this->get('/sitemap-pages.xml')->assertOk()->assertDontSee('/study-abroad', false);
    }
}
