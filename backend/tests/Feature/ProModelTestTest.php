<?php

namespace Tests\Feature;

use App\Models\ModelTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProModelTestTest extends TestCase
{
    use RefreshDatabase;

    private function proTest(): ModelTest
    {
        ModelTest::query()->create(['title' => 'Free', 'slug' => 'free', 'exam_slug' => 'bcs-general', 'status' => 'published', 'questions_data' => [], 'created_at' => now()]);

        return ModelTest::query()->create([
            'title' => 'Pro', 'slug' => 'pro-52-special-model-test-01', 'exam_slug' => 'bcs-general', 'status' => 'published', 'is_pro' => true,
            'questions_data' => [['id' => 'q1', 'number' => 1, 'body' => 'Q', 'options' => ['a', 'b', 'c', 'd'], 'answer' => 0]],
            'created_at' => now()->subDay(),
        ]);
    }

    public function test_pro_tests_are_listed_first_and_locked_for_students_without_pro(): void
    {
        $this->proTest();

        $this->getJson(route('api.v1.model-tests.index'))
            ->assertOk()
            ->assertJsonPath('model_tests.0.slug', 'pro-52-special-model-test-01')
            ->assertJsonPath('model_tests.0.is_pro', true)
            ->assertJsonPath('model_tests.0.locked', true)
            ->assertJsonPath('model_tests.1.locked', false);
    }

    public function test_only_pro_students_can_open_or_submit_a_pro_test(): void
    {
        $test = $this->proTest();

        $this->getJson(route('api.v1.model-tests.show', $test->slug))->assertUnauthorized();
        $this->postJson(route('api.v1.model-tests.submit', $test->slug), ['answers' => []])->assertUnauthorized();

        $student = User::factory()->create();
        $this->actingAs($student)->getJson(route('api.v1.model-tests.show', $test->slug))->assertStatus(402);
        $this->actingAs($student)->postJson(route('api.v1.model-tests.submit', $test->slug), ['answers' => []])->assertStatus(402);

        $student->extendPro(30);
        $this->actingAs($student->fresh())->getJson(route('api.v1.model-tests.show', $test->slug))->assertOk()->assertJsonCount(1, 'questions');
        $this->actingAs($student->fresh())->getJson(route('api.v1.model-tests.index'))->assertJsonPath('model_tests.0.locked', false);
    }
}
