<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WeakTopicMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_paper_questions_carry_their_bcs_target_topic(): void
    {
        config(['bcs_papers.first' => 10, 'bcs_papers.latest' => 50]);

        /** @var array<string, array<string, list<string>>> $topics */
        $topics = File::json(resource_path('data/bcs-target.json'));
        $key = array_key_first($topics);
        $ref = collect($topics[$key])->flatten()->first(fn (string $ref): bool => str_starts_with($ref, 'bcs47_q'));
        $this->assertNotNull($ref, 'bcs-target.json should hold a 47th BCS question');

        $subject = Subject::factory()->create();
        $mapped = Question::factory()->for($subject)->create(['source' => '47th BCS', 'ref' => $ref]);
        $unmapped = Question::factory()->for($subject)->create(['source' => '47th BCS', 'ref' => null]);

        $questions = $this->getJson(route('api.v1.past-papers.show', 47))
            ->assertOk()
            ->collect('questions')
            ->keyBy('id');

        $this->assertSame(explode('/', $key, 2), $questions[$mapped->id]['target']);
        $this->assertNull($questions[$unmapped->id]['target']);
    }
}
