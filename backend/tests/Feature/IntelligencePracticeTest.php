<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IntelligencePracticeTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const TOPICS = ['series', 'analogy', 'odd-one', 'coding', 'blood-relation', 'direction', 'ranking', 'calendar-clock', 'logic', 'puzzles'];

    public function test_the_free_series_topic_gives_its_practice_questions_to_guests(): void
    {
        $practice = $this->getJson(route('api.v1.bcs-target.show', ['intelligence', 'series']))->assertOk()->json('practice');

        $this->assertNotEmpty($practice);
        $this->assertTrue($practice[0]['practice']);
        $this->assertCount(4, $practice[0]['options']);
        $this->assertArrayHasKey('answer_index', $practice[0]);
    }

    public function test_the_other_intelligence_topics_need_pro(): void
    {
        $this->getJson(route('api.v1.bcs-target.show', ['intelligence', 'coding']))->assertPaymentRequired();

        $this->actingAs(User::factory()->create(['pro_until' => now()->addMonth()]), 'sanctum')
            ->getJson(route('api.v1.bcs-target.show', ['intelligence', 'coding']))
            ->assertOk()
            ->assertJsonPath('practice.0.practice', true);
    }

    public function test_every_practice_question_is_well_formed(): void
    {
        $notes = File::json(resource_path('data/bcs-target.json'));

        foreach (self::TOPICS as $topic) {
            $groups = array_keys($notes["intelligence/{$topic}"]);
            $questions = File::json(resource_path("data/target-practice/intelligence-{$topic}.json"));
            $this->assertGreaterThanOrEqual(30, count($questions), $topic);

            foreach ($questions as $i => $question) {
                $where = "{$topic} #".($i + 1);
                $this->assertCount(4, $question['options'], $where);
                $this->assertCount(4, array_unique($question['options']), $where);
                $this->assertContains($question['answer_index'], [0, 1, 2, 3], $where);
                $this->assertNotEmpty($question['body'], $where);
                $this->assertNotEmpty($question['explanation'], $where);
                $this->assertIsString($question['group'], $where);
            }
            $this->assertNotEmpty($groups, $topic);
        }
    }
}
