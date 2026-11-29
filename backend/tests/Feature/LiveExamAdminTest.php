<?php

namespace Tests\Feature;

use App\Filament\Resources\LiveExams\Pages\CreateLiveExam;
use App\Filament\Resources\LiveExams\Pages\EditLiveExam;
use App\Filament\Resources\LiveExams\Pages\ListLiveExams;
use App\Filament\Resources\LiveExams\Widgets\LiveExamStats;
use App\Models\LiveExam;
use App\Models\ModelTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LiveExamAdminTest extends TestCase
{
    use RefreshDatabase;

    private ModelTest $paper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
        $this->paper = ModelTest::query()->create([
            'title' => 'BCS Full Model Test', 'slug' => 'bcs-full', 'exam_slug' => 'bcs-general', 'status' => 'published',
            'questions_data' => [], 'total_questions' => 200, 'total_marks' => 200, 'duration_minutes' => 120,
        ]);
    }

    private function exam(array $attributes = []): LiveExam
    {
        return LiveExam::query()->create([
            'title' => 'Saturday Live', 'slug' => 'saturday-live', 'model_test_id' => $this->paper->id,
            'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(2), 'results_at' => now()->addDays(2)->addHours(3),
            'is_published' => true, 'registration_open' => true,
            ...$attributes,
        ]);
    }

    public function test_list_shows_exams_and_filters_by_tab(): void
    {
        $upcoming = $this->exam();
        $finished = $this->exam(['slug' => 'old', 'title' => 'Old Live', 'starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3)->addHours(2), 'results_at' => now()->subDays(3)->addHours(3)]);

        Livewire::test(ListLiveExams::class)
            ->assertCanSeeTableRecords([$upcoming, $finished])
            ->set('activeTab', 'upcoming')
            ->assertCanSeeTableRecords([$upcoming])
            ->assertCanNotSeeTableRecords([$finished]);

        Livewire::test(LiveExamStats::class)->assertOk()->assertSee('Next live exam starts in');
    }

    public function test_creating_fills_the_schedule_from_the_paper_and_saves(): void
    {
        Livewire::test(CreateLiveExam::class)
            ->assertSee('Question paper')
            ->fillForm(['title' => 'Weekly BCS Live', 'model_test_id' => $this->paper->id])
            ->assertSchemaStateSet(['slug' => 'weekly-bcs-live'])
            ->call('create')
            ->assertHasNoFormErrors();

        $exam = LiveExam::query()->where('slug', 'weekly-bcs-live')->sole();
        $this->assertSame('21:00', $exam->starts_at->timezone('Asia/Dhaka')->format('H:i'), 'Picking the paper must not shift the default 9 PM start.');
        $this->assertSame(120, (int) $exam->starts_at->diffInMinutes($exam->ends_at));
        $this->assertSame(30, (int) $exam->ends_at->diffInMinutes($exam->results_at));
    }

    public function test_edit_page_renders_the_summary(): void
    {
        Livewire::test(EditLiveExam::class, ['record' => $this->exam()->getRouteKey()])
            ->assertOk()
            ->assertSee('200 questions');
    }
}
