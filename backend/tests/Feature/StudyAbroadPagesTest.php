<?php

namespace Tests\Feature;

use App\Services\StudyAbroadPages;
use Tests\TestCase;

class StudyAbroadPagesTest extends TestCase
{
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
}
