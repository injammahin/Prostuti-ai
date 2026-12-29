<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BcsTargetExamTest extends TestCase
{
    use RefreshDatabase;

    private function seedQuestions(): void
    {
        $subject = Subject::factory()->create();
        $topics = collect(File::json(resource_path('data/bcs-target.json')));
        foreach (['bangla', 'english'] as $slug) {
            $topics->filter(fn (array $groups, string $key): bool => str_starts_with($key, "{$slug}/"))
                ->flatMap(fn (array $groups): array => collect($groups)->flatten()->unique()->take(4)->all())
                ->unique()
                ->each(fn (string $ref) => Question::factory()->for($subject)->create([
                    'ref' => $ref, 'source' => (int) substr($ref, 3).'th BCS', 'body' => "{$slug} question {$ref}",
                ]));
        }
    }

    private function pro(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['pro_until' => now()->addMonth()])->save();

        return $user;
    }

    public function test_guests_and_free_users_cannot_take_the_exam(): void
    {
        $this->getJson(route('api.v1.bcs-target.exam', 'bangla'))->assertUnauthorized();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson(route('api.v1.bcs-target.exam', 'bangla'))
            ->assertStatus(402);
    }

    public function test_a_pro_user_gets_the_asked_number_of_questions_from_that_subject_only(): void
    {
        $this->seedQuestions();

        $response = $this->actingAs($this->pro(), 'sanctum')
            ->getJson(route('api.v1.bcs-target.exam', ['bangla', 'count' => 20]))
            ->assertOk()
            ->assertJsonCount(20, 'questions')
            ->assertJsonStructure(['questions' => [['id', 'body', 'options', 'answer_index', 'explanation', 'topic', 'paper' => ['number', 'name_bn'], 'also_in', 'papers']]]);

        $questions = collect($response->json('questions'));
        $this->assertTrue($questions->every(fn (array $q): bool => str_starts_with($q['body'], 'bangla ')));
        $this->assertSame(20, $questions->pluck('id')->unique()->count());
        $this->assertGreaterThan(5, $questions->pluck('topic')->unique()->count());
    }

    public function test_the_default_exam_has_thirty_questions(): void
    {
        $this->seedQuestions();

        $this->actingAs($this->pro(), 'sanctum')
            ->getJson(route('api.v1.bcs-target.exam', 'bangla'))
            ->assertOk()
            ->assertJsonCount(30, 'questions');
    }

    public function test_an_unknown_subject_is_not_found(): void
    {
        $this->actingAs($this->pro(), 'sanctum')
            ->getJson(route('api.v1.bcs-target.exam', 'nothing'))
            ->assertNotFound();
    }
}
