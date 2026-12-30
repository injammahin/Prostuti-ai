<?php

namespace Tests\Feature;

use App\Filament\Resources\LiveExams\Pages\ListLiveExams;
use App\Filament\Resources\LiveExams\Pages\ViewLiveExam;
use App\Filament\Resources\LiveExams\RelationManagers\InterestsRelationManager;
use App\Filament\Resources\LiveExams\RelationManagers\SubmissionsRelationManager;
use App\Models\LiveExam;
use App\Models\LiveExamInterest;
use App\Models\LiveExamRegistration;
use App\Models\LiveExamSubmission;
use App\Models\ModelTest;
use App\Models\Question;
use App\Models\User;
use App\Services\LiveExamSets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class WeeklyLiveExamTest extends TestCase
{
    use RefreshDatabase;

    /** A Tuesday far from any real set file: the next Fridays are 2030-01-04 and 2030-01-11. */
    private const NOW = '2030-01-01 10:00:00';

    private string $setFile;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse(self::NOW, 'Asia/Dhaka'));
        $this->setFile = resource_path('data/live-exam-sets/2030-01-04.json');
    }

    protected function tearDown(): void
    {
        File::delete($this->setFile);
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function writeSet(string $firstBody = 'প্রথম প্রশ্ন?'): void
    {
        File::ensureDirectoryExists(dirname($this->setFile));
        $sections = collect(['bangla' => 'বাংলা', 'english' => 'English', 'math' => 'গণিত'])
            ->map(fn (string $name, string $slug): array => [
                'slug' => $slug,
                'nameBn' => $name,
                'questions' => collect(range(1, 2))->map(fn (int $i): array => [
                    'body' => $slug === 'bangla' && $i === 1 ? $firstBody : "{$slug} question {$i}?",
                    'options' => ['A', 'B', 'C', 'D'],
                    'answer' => 1,
                    'explanation' => "Because {$i}",
                ])->all(),
            ])->values()->all();

        File::put($this->setFile, json_encode(['title' => 'Test set', 'sections' => $sections], JSON_UNESCAPED_UNICODE));
    }

    /** Bank questions for every section, using real refs from bcs-target.json. */
    private function seedBank(int $perSection = 3): void
    {
        $topics = File::json(resource_path('data/bcs-target.json'));
        foreach (array_keys(LiveExamSets::SECTIONS) as $section) {
            $refs = collect($topics)->filter(fn ($g, string $key): bool => str_starts_with($key, "{$section}/"))
                ->flatMap(fn (array $groups): array => collect($groups)->flatten()->all())->unique()->take($perSection);
            foreach ($refs as $i => $ref) {
                Question::factory()->create([
                    'ref' => $ref, 'body' => "{$section} bank question {$ref}?",
                    'options' => ["{$ref} a", "{$ref} b", "{$ref} c", "{$ref} d"], 'answer_index' => 2,
                ]);
            }
        }
    }

    public function test_the_command_creates_the_next_two_fridays_at_8_pm_dhaka_and_is_idempotent(): void
    {
        $this->writeSet();
        $this->seedBank();

        $this->artisan('live-exam:schedule-weekly')->assertSuccessful();
        $this->artisan('live-exam:schedule-weekly')->assertSuccessful();

        $exams = LiveExam::query()->orderBy('starts_at')->get();
        $this->assertSame(['weekly-2030-01-04', 'weekly-2030-01-11'], $exams->pluck('slug')->all());
        $this->assertSame(2, ModelTest::query()->where('status', 'live-exam')->count());

        $first = $exams->first();
        $this->assertSame('2030-01-04 20:00', $first->starts_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'));
        $this->assertSame(90, (int) $first->starts_at->diffInMinutes($first->ends_at));
        $this->assertTrue($first->results_at->equalTo($first->ends_at));
        $this->assertTrue($first->is_published && $first->registration_open);
        $this->assertSame(0.5, $first->negativeMark());
        $this->assertStringContainsString('৪ জানুয়ারি', $first->title);

        // From the set file, in section order.
        $this->assertSame(['bangla', 'english', 'math'], array_column($first->sections(), 'slug'));
        $this->assertSame('প্রথম প্রশ্ন?', $first->modelTest->questions_data[0]['body']);

        // The second Friday has no set file: built from the bank, never repeating the first one's questions.
        $second = $exams->last();
        $this->assertSame('bank', $second->set_hash);
        $this->assertSame(array_keys(LiveExamSets::SECTIONS), array_column($second->sections(), 'slug'));
        $this->assertNotEmpty($second->modelTest->questions_data);

        // A changed set file is imported again before the start.
        $this->writeSet('নতুন প্রশ্ন?');
        $this->artisan('live-exam:schedule-weekly')->assertSuccessful();
        $this->assertSame('নতুন প্রশ্ন?', $first->fresh()->modelTest->questions_data[0]['body']);
        $this->assertSame(2, LiveExam::query()->count());
    }

    public function test_bank_exams_do_not_repeat_questions_from_earlier_live_exams(): void
    {
        $this->seedBank(2);
        $sets = app(LiveExamSets::class);

        $this->assertSame('created', $sets->ensureWeekly(Carbon::parse('2030-01-04 20:00', 'Asia/Dhaka')));
        $this->assertCount(10, LiveExam::query()->sole()->modelTest->questions_data);

        // Every bank question is already used, so the next Friday is not made with repeats.
        $this->assertSame('skipped', $sets->ensureWeekly(Carbon::parse('2030-01-11 20:00', 'Asia/Dhaka')));
        $this->assertSame(1, LiveExam::query()->count());
    }

    private function liveExam(array $attributes = []): LiveExam
    {
        $this->writeSet();
        app(LiveExamSets::class)->ensureWeekly(Carbon::parse('2030-01-04 20:00', 'Asia/Dhaka'));
        $exam = LiveExam::query()->where('slug', 'weekly-2030-01-04')->firstOrFail();
        $exam->update($attributes);

        return $exam;
    }

    public function test_questions_are_hidden_before_the_start_and_come_with_sections_but_no_answers(): void
    {
        $exam = $this->liveExam();
        $user = User::factory()->create();

        $this->actingAs($user)->getJson("/api/v1/live-exams/{$exam->slug}/questions")->assertStatus(422)->assertJsonPath('phase', 'upcoming');

        $this->travelTo($exam->starts_at->copy()->addMinutes(5));
        $response = $this->actingAs($user)->getJson("/api/v1/live-exams/{$exam->slug}/questions")->assertOk();

        $response->assertJsonCount(6, 'questions')
            ->assertJsonPath('questions.0.section', 'bangla')
            ->assertJsonPath('sections.0', ['slug' => 'bangla', 'nameBn' => 'বাংলা', 'count' => 2])
            ->assertJsonPath('remaining_seconds', 85 * 60);
        $this->assertArrayNotHasKey('answer', $response->json('questions.0'));
        $this->assertArrayNotHasKey('answer_index', $response->json('questions.0'));
        $this->assertArrayNotHasKey('explanation', $response->json('questions.0'));
        $this->assertNotNull(LiveExamRegistration::query()->where('user_id', $user->id)->value('started_at'));

        // The paper itself is never served as an ordinary model test.
        $this->getJson("/api/v1/model-tests/{$exam->modelTest->slug}")->assertNotFound();
    }

    public function test_show_reports_sections_duration_and_interest(): void
    {
        $exam = $this->liveExam();
        LiveExamInterest::query()->create(['live_exam_id' => $exam->id, 'visitor_id' => 'v-1', 'source' => 'blog']);

        $this->getJson("/api/v1/live-exams/{$exam->slug}", ['X-Visitor-Id' => 'v-1'])
            ->assertOk()
            ->assertJsonPath('live_exam.duration_minutes', 90)
            ->assertJsonPath('live_exam.question_count', 6)
            ->assertJsonPath('live_exam.interested_count', 1)
            ->assertJsonPath('live_exam.is_interested', true)
            ->assertJsonPath('live_exam.participants', 0)
            ->assertJsonPath('live_exam.negative_mark', 0.5)
            ->assertJsonCount(3, 'live_exam.sections')
            ->assertJsonStructure(['server_time']);
    }

    public function test_submit_scores_with_negative_marks_and_per_section_results_once(): void
    {
        $exam = $this->liveExam();
        $user = User::factory()->create();
        $this->travelTo($exam->starts_at->copy()->addMinute());
        $this->actingAs($user)->getJson("/api/v1/live-exams/{$exam->slug}/questions")->assertOk();
        $this->travel(10)->minutes();

        // Answer 1 is right for every question: bangla 2 right, english 1 right + 1 wrong, math skipped.
        $answers = ["{$exam->slug}-q1" => 1, "{$exam->slug}-q2" => 1, "{$exam->slug}-q3" => 1, "{$exam->slug}-q4" => 0];

        $this->actingAs($user)->postJson("/api/v1/live-exams/{$exam->slug}/submit", ['answers' => $answers, 'used_seconds' => 5])
            ->assertCreated()
            ->assertJsonPath('submission.score', 2.5)
            ->assertJsonPath('submission.correct', 3)
            ->assertJsonPath('submission.wrong', 1)
            ->assertJsonPath('submission.unanswered', 2)
            ->assertJsonPath('submission.section_scores.english', ['correct' => 1, 'wrong' => 1, 'skipped' => 0, 'total' => 2, 'score' => 0.5])
            ->assertJsonPath('submission.section_scores.math.skipped', 2)
            ->assertJsonPath('submission.used_seconds', 600);

        $this->actingAs($user)->postJson("/api/v1/live-exams/{$exam->slug}/submit", ['answers' => []])
            ->assertOk()->assertJsonPath('already_submitted', true)->assertJsonPath('submission.score', 2.5);
        $this->assertSame(1, LiveExamSubmission::query()->count());

        // Auto-submit is accepted for 2 minutes after the end, then closed.
        $other = User::factory()->create();
        $this->actingAs($other)->getJson("/api/v1/live-exams/{$exam->slug}/questions")->assertOk();
        $this->travelTo($exam->ends_at->copy()->addMinutes(3));
        $this->actingAs($other)->postJson("/api/v1/live-exams/{$exam->slug}/submit", ['answers' => []])->assertStatus(422);
    }

    public function test_rank_orders_by_score_then_time_and_shows_my_sections(): void
    {
        $exam = $this->liveExam();
        $me = User::factory()->create(['name' => 'Me']);
        $rows = [['Fast', 4, 300], ['Slow', 4, 900], ['Me', 3, 100]];
        foreach ($rows as [$name, $score, $seconds]) {
            $user = $name === 'Me' ? $me : User::factory()->create(['name' => $name]);
            LiveExamSubmission::query()->create([
                'live_exam_id' => $exam->id, 'user_id' => $user->id, 'name' => $name, 'email' => $user->email,
                'score' => $score, 'correct' => $score, 'used_seconds' => $seconds, 'submitted_at' => $exam->starts_at,
                'section_scores' => ['bangla' => ['correct' => 2, 'wrong' => 0, 'skipped' => 0, 'total' => 2, 'score' => 2]],
            ]);
        }

        $this->travelTo($exam->ends_at->copy()->addMinute());
        $response = $this->actingAs($me)->getJson("/api/v1/live-exams/{$exam->slug}/rank")->assertOk();

        $response->assertJsonPath('total_participants', 3)
            ->assertJsonPath('my_submission.rank', 3)
            ->assertJsonPath('top.0.name', 'Fast')
            ->assertJsonPath('top.1.name', 'Slow')
            ->assertJsonPath('top.2.is_me', true)
            ->assertJsonPath('my_submission.section_scores.0.slug', 'bangla')
            ->assertJsonPath('my_submission.section_scores.0.score', 2)
            ->assertJsonPath('review', null)
            ->assertJsonPath('review_locked', true);
        $this->assertArrayNotHasKey('email', $response->json('top.0'));

        $me->forceFill(['pro_until' => now()->addMonth()])->save();
        $this->actingAs($me)->getJson("/api/v1/live-exams/{$exam->slug}/rank")
            ->assertJsonCount(6, 'review')
            ->assertJsonPath('review.0.answer_index', 1)
            ->assertJsonPath('review_locked', false);
    }

    public function test_interest_is_counted_once_per_visitor_or_user(): void
    {
        $exam = $this->liveExam();

        $this->postJson('/api/v1/live-exams/interest', ['source' => 'blog'], ['X-Visitor-Id' => 'v-1'])
            ->assertOk()->assertJsonPath('count', 1)->assertJsonPath('slug', $exam->slug);
        $this->postJson('/api/v1/live-exams/interest', ['slug' => $exam->slug, 'source' => 'popup'], ['X-Visitor-Id' => 'v-1'])
            ->assertJsonPath('count', 1);
        $this->postJson('/api/v1/live-exams/interest', ['source' => 'landing'], ['X-Visitor-Id' => 'v-2'])
            ->assertJsonPath('count', 2);

        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/live-exams/interest', ['source' => 'dashboard'])->assertJsonPath('count', 3);
        $this->actingAs($user)->postJson('/api/v1/live-exams/interest', ['source' => 'dashboard'])->assertJsonPath('count', 3);

        $this->assertSame(['blog', 'landing', 'dashboard'], LiveExamInterest::query()->orderBy('id')->pluck('source')->all());
    }

    public function test_spotlight_shows_the_next_exam_and_the_last_results_for_a_day(): void
    {
        $exam = $this->liveExam();

        $this->getJson('/api/v1/live-exams/spotlight')
            ->assertOk()
            ->assertJsonPath('next.slug', $exam->slug)
            ->assertJsonPath('next.question_count', 6)
            ->assertJsonPath('next.duration_minutes', 90)
            ->assertJsonPath('live_now', false)
            ->assertJsonPath('last', null);

        $user = User::factory()->create();
        LiveExamSubmission::query()->create([
            'live_exam_id' => $exam->id, 'user_id' => $user->id, 'name' => 'Topper', 'email' => $user->email,
            'score' => 5, 'used_seconds' => 60, 'submitted_at' => $exam->starts_at,
        ]);

        cache()->flush();
        $this->travelTo($exam->ends_at->copy()->addHours(2));
        $this->getJson('/api/v1/live-exams/spotlight')
            ->assertJsonPath('next', null)
            ->assertJsonPath('last.slug', $exam->slug)
            ->assertJsonPath('last.total', 1)
            ->assertJsonPath('last.top.0', ['rank' => 1, 'name' => 'Topper', 'score' => 5]);

        cache()->flush();
        $this->travelTo($exam->ends_at->copy()->addHours(25));
        $this->getJson('/api/v1/live-exams/spotlight')->assertJsonPath('last', null);
    }

    public function test_admin_sees_interest_counts_interests_and_results_with_phone_and_sections(): void
    {
        $exam = $this->liveExam();
        $student = User::factory()->create(['name' => 'Rahim']);
        $interest = LiveExamInterest::query()->create(['live_exam_id' => $exam->id, 'user_id' => $student->id, 'source' => 'blog']);
        $reg = LiveExamRegistration::query()->create([
            'live_exam_id' => $exam->id, 'user_id' => $student->id, 'name' => 'Rahim', 'email' => $student->email,
            'phone' => '01700000000', 'token' => 'tok', 'registered_at' => now(),
        ]);
        $sub = LiveExamSubmission::query()->create([
            'live_exam_id' => $exam->id, 'registration_id' => $reg->id, 'user_id' => $student->id, 'name' => 'Rahim', 'email' => $student->email,
            'score' => 3.5, 'submitted_at' => now(),
            'section_scores' => ['bangla' => ['correct' => 2, 'wrong' => 1, 'skipped' => 0, 'total' => 3, 'score' => 1.5]],
        ]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListLiveExams::class)->assertCanSeeTableRecords([$exam])->assertSee('Interested');
        Livewire::test(InterestsRelationManager::class, ['ownerRecord' => $exam, 'pageClass' => ViewLiveExam::class])
            ->assertCanSeeTableRecords([$interest])->assertSee('Rahim')->assertSee('blog');
        Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $exam, 'pageClass' => ViewLiveExam::class])
            ->assertCanSeeTableRecords([$sub])->assertSee('01700000000')->assertSee('bangla 1.5');
    }
}
