<?php

namespace Tests\Feature;

use App\Models\CurrentAffair;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentAffairsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_question_has_its_own_searchable_page_with_faq_data(): void
    {
        $item = CurrentAffair::factory()->create(['slug' => 'booker-prize-2026-winner', 'week_start' => '2026-11-08', 'question' => '২০২৬ সালের বুকার পুরস্কার পান কে?', 'answer' => 'এম. জন হ্যারিসন']);

        $this->get('/current-affairs/booker-prize-2026-winner')
            ->assertOk()
            ->assertSee('<title>২০২৬ সালের বুকার পুরস্কার পান কে?', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('এম. জন হ্যারিসন')
            ->assertSee(CurrentAffair::weekPath($item->week_start), false);

        $this->get('/current-affairs/week/2026-11-08')->assertOk()->assertSee($item->question);
        $this->get('/current-affairs')->assertOk()->assertSee($item->question);
        $this->get('/current-affairs/no-such-question')->assertNotFound();
        $this->get('/sitemap-current-affairs.xml')->assertOk()->assertSee('/current-affairs/booker-prize-2026-winner');
    }

    public function test_each_week_gets_a_blog_post_that_links_to_its_questions(): void
    {
        $item = CurrentAffair::factory()->create(['week_start' => '2026-11-29']);

        $post = Post::query()->firstWhere('slug', 'current-affairs-2026-11-29');
        $this->assertTrue($post->is_published);
        $this->assertStringContainsString($item->path(), $post->body);

        $item->update(['is_published' => false]);
        $this->assertFalse($post->fresh()->is_published);
    }

    public function test_the_portals_get_the_weeks_and_the_chosen_weeks_questions(): void
    {
        CurrentAffair::factory()->create(['week_start' => '2026-11-22', 'scope' => 'national']);
        CurrentAffair::factory()->create(['week_start' => '2026-11-29', 'scope' => 'international']);

        $this->getJson('/api/v1/current-affairs')
            ->assertOk()
            ->assertJsonPath('week', '2026-11-29')
            ->assertJsonCount(2, 'weeks')
            ->assertJsonCount(1, 'items.international');

        $this->getJson('/api/v1/current-affairs?week=2026-11-22')->assertJsonCount(1, 'items.national');
    }

    public function test_the_import_adds_questions_and_can_be_run_again(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ca');
        file_put_contents($file, json_encode(['weeks' => [['week' => '2026-12-02', 'items' => [
            ['slug' => 'kenya-oil-2026', 'scope' => 'international', 'question' => 'প্রশ্ন?', 'answer' => 'কেনিয়া', 'detail' => 'ব্যাখ্যা'],
        ]]]]));

        $this->artisan('current-affairs:import', ['file' => $file])->assertSuccessful();
        $this->artisan('current-affairs:import', ['file' => $file])->assertSuccessful();

        $this->assertSame(1, CurrentAffair::query()->count());
        $this->assertSame('2026-11-29', CurrentAffair::query()->first()->week_start->toDateString());
    }
}
