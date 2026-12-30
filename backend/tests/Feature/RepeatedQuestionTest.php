<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\RepeatedQuestionController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RepeatedQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_gets_the_first_questions_of_each_subject_and_the_locked_counts(): void
    {
        $file = collect(File::json(resource_path('data/repeated-questions.json'))['subjects']);
        $free = RepeatedQuestionController::FREE_PER_SUBJECT;

        $response = $this->getJson(route('api.v1.repeated-questions'))
            ->assertOk()
            ->assertJsonPath('locked', true)
            ->assertJsonPath('total', $file->sum(fn (array $subject): int => count($subject['items'])))
            ->assertJsonStructure(['subjects' => [['slug', 'nameBn', 'count', 'locked_count', 'items' => [['id', 'question', 'options', 'answer', 'explanation', 'exams', 'times', 'topic']]]]]);

        foreach ($response->json('subjects') as $i => $subject) {
            $all = count($file[$i]['items']);
            $this->assertCount(min($free, $all), $subject['items']);
            $this->assertSame($all, $subject['count']);
            $this->assertSame(max(0, $all - $free), $subject['locked_count']);
        }
    }

    public function test_a_pro_user_gets_every_question(): void
    {
        $file = collect(File::json(resource_path('data/repeated-questions.json'))['subjects']);

        $response = $this->actingAs(User::factory()->create(['pro_until' => now()->addMonth()]), 'sanctum')
            ->getJson(route('api.v1.repeated-questions'))
            ->assertOk()
            ->assertJsonPath('locked', false);

        foreach ($response->json('subjects') as $i => $subject) {
            $this->assertCount(count($file[$i]['items']), $subject['items']);
            $this->assertSame(0, $subject['locked_count']);
        }
    }

    public function test_every_question_was_asked_in_two_or_more_exams_and_has_a_valid_answer(): void
    {
        foreach (File::json(resource_path('data/repeated-questions.json'))['subjects'] as $subject) {
            foreach ($subject['items'] as $item) {
                $this->assertGreaterThanOrEqual(2, count(array_unique($item['exams'])), $item['id']);
                $this->assertSame(count($item['exams']), $item['times'], $item['id']);
                $this->assertArrayHasKey($item['answer'], $item['options'], $item['id']);
            }
        }
    }
}
