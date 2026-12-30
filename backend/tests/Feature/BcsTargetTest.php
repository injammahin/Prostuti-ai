<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BcsTargetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_topic_gives_its_questions_once_newest_first_with_their_parts_and_papers(): void
    {
        $topic = File::json(resource_path('data/bcs-target.json'))['bangla/samas'];
        $refs = collect($topic)->flatMap(fn (array $refs, string $group) => collect($refs)->map(fn (string $ref): array => [$ref, $group]))->unique(0)->values();
        [$first, $second, $draft] = $refs->take(3)->all();
        $subject = Subject::factory()->create();
        $make = fn (array $item, string $body, string $status = Question::STATUS_LIVE) => Question::factory()->for($subject)->create([
            'ref' => $item[0], 'source' => (int) substr($item[0], 3).'th BCS', 'body' => $body, 'status' => $status,
        ]);
        $make($first, 'First question');
        $make($second, 'Second question');
        $make($draft, 'Draft question', Question::STATUS_DRAFT);
        Question::factory()->for($subject)->create(['ref' => 'bcs50_q999', 'source' => '50th BCS']);

        $response = $this->actingAs(User::factory()->create(['pro_until' => now()->addMonth()]), 'sanctum')->getJson(route('api.v1.bcs-target.show', ['bangla', 'samas']))
            ->assertOk()
            ->assertJsonCount(2, 'questions')
            ->assertJsonStructure(['questions' => [['id', 'body', 'options', 'answer_index', 'explanation', 'groups', 'paper' => ['name', 'name_bn'], 'also_in', 'papers']]]);

        $papers = collect($response->json('questions'))->pluck('paper.number');
        $this->assertSame($papers->sortDesc()->values()->all(), $papers->all());
        $this->assertContains($first[1], collect($response->json('questions'))->firstWhere('body', 'First question')['groups']);
    }

    public function test_the_same_question_is_given_once_but_not_when_the_options_differ(): void
    {
        $refs = collect(File::json(resource_path('data/bcs-target.json'))['bangla/modern-writers'])->flatten();
        $older = $refs->first(fn (string $ref): bool => str_starts_with($ref, 'bcs35_'));
        $newer = $refs->first(fn (string $ref): bool => str_starts_with($ref, 'bcs45_'));
        $subject = Subject::factory()->create();
        Question::factory()->for($subject)->create(['ref' => $older, 'source' => '35th BCS', 'body' => 'Same question?', 'options' => ['A', 'B', 'C', 'D']]);
        Question::factory()->for($subject)->create(['ref' => $newer, 'source' => '45th BCS', 'body' => 'Same question', 'options' => ['D', 'B', 'C', 'A']]);
        $other = Question::factory()->for($subject)->create(['ref' => $refs->first(fn (string $ref): bool => str_starts_with($ref, 'bcs44_')), 'source' => '44th BCS', 'body' => 'Same question', 'options' => ['E', 'F', 'G', 'H']]);

        $this->getJson(route('api.v1.bcs-target.show', ['bangla', 'modern-writers']))
            ->assertOk()
            ->assertJsonCount(2, 'questions')
            ->assertJsonPath('questions.0.paper.number', 45)
            ->assertJsonPath('questions.0.also_in.0.number', 35)
            ->assertJsonPath('questions.0.papers', [35, 45])
            ->assertJsonPath('questions.1.id', $other->id);
    }

    public function test_only_the_first_topic_of_a_subject_is_open_to_guests(): void
    {
        $this->getJson(route('api.v1.bcs-target.show', ['bangla', 'modern-writers']))->assertOk();

        foreach (['medieval', 'spelling'] as $topic) {
            $this->getJson(route('api.v1.bcs-target.show', ['bangla', $topic]))->assertPaymentRequired();
        }
    }

    public function test_the_other_topics_need_pro(): void
    {
        $this->getJson(route('api.v1.bcs-target.show', ['bangla', 'magazines-war']))->assertPaymentRequired();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson(route('api.v1.bcs-target.show', ['bangla', 'metre-voice']))
            ->assertPaymentRequired();
    }

    public function test_a_pro_user_opens_every_topic(): void
    {
        $this->actingAs(User::factory()->create(['pro_until' => now()->addMonth()]), 'sanctum')
            ->getJson(route('api.v1.bcs-target.show', ['bangla', 'metre-voice']))
            ->assertOk();
    }

    public function test_an_unknown_topic_is_not_found(): void
    {
        $this->getJson(route('api.v1.bcs-target.show', ['bangla', 'nothing']))->assertNotFound();
    }
}
