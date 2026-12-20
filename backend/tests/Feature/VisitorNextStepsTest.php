<?php

namespace Tests\Feature;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorNextStepsTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_bangla_and_english_digits_and_skips_filler_words(): void
    {
        $english = Question::factory()->create(['body' => '0.0001 এর বর্গমূল কত?', 'explanation' => 'x']);
        $bangla = Question::factory()->create(['body' => '√০.০০০১ = ?', 'explanation' => 'বর্গমূল নির্ণয়']);
        $other = Question::factory()->create(['body' => '0.01 এর বর্গ কত?', 'explanation' => 'x']);

        $ids = collect($this->getJson('/api/v1/questions/search?q='.urlencode('০.০০০১ এর বর্গমূল'))->assertOk()->json('questions'))->pluck('id');

        $this->assertEqualsCanonicalizing([$english->id, $bangla->id], $ids->all());
        $this->assertNotContains($other->id, $ids);
    }

    public function test_search_terms_cover_digit_spellings_and_symbols(): void
    {
        $this->assertSame([['300', '৩০০']], Question::searchTerms('300'));
        $this->assertSame([['বর্গমূল', '√', 'sqrt']], Question::searchTerms('বর্গমূল কত?'));
    }

    public function test_contact_page_has_a_way_back_to_the_reported_question(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('data-report-back', false)
            ->assertSee('href="/daily"', false)
            ->assertSee('data-report', false);
    }

    public function test_home_page_shows_todays_quiz_and_bcs_links_in_the_hero(): void
    {
        $this->get('/')->assertOk()->assertSeeInOrder(['</h1>', 'href="/daily"', 'href="/bcs"'], false);
    }
}
