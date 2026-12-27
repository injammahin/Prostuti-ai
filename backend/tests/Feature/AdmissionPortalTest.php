<?php

namespace Tests\Feature;

use App\Filament\Resources\AdmissionInstitutions\Pages\EditAdmissionInstitution;
use App\Filament\Resources\AdmissionInstitutions\Pages\ListAdmissionInstitutions;
use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdmissionPortalTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $institution, string $code): AdmissionUnit
    {
        return AdmissionUnit::query()->whereRelation('institution', 'code', $institution)->where('code', $code)->firstOrFail();
    }

    public function test_search_engines_get_every_admission_page_as_html_not_a_404(): void
    {
        $unit = $this->unit('ru', 'A');
        AdmissionQuestionSet::query()->forceCreate(['admission_unit_id' => $unit->id, 'session' => '2025-26', 'status' => AdmissionQuestionSet::STATUS_PUBLISHED]);
        $question = Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'number_in_paper' => 1]);

        $this->get('/admission')->assertOk()->assertSee('/admission/ru', false);
        $this->get('/admission/ru')->assertOk()->assertSee('/admission/ru/A', false)->assertSee('FAQPage', false)->assertSee('সাধারণ জিজ্ঞাসা');
        $this->get('/admission/ru/A')->assertOk()->assertSee('/admission/ru/A/2025-26', false)->assertSee('FAQPage', false);
        $this->get('/admission/ru/A/2025-26')->assertOk()->assertSee(strip_tags($question->body))->assertDontSee('noindex');

        $this->get('/admission/nowhere')->assertNotFound();
        $this->get('/admission/ru/no-unit')->assertNotFound();
        $this->get('/admission/ru/A/1999-00')->assertNotFound();
    }

    public function test_the_2026_27_universities_clusters_and_units_are_loaded(): void
    {
        $this->getJson(route('api.v1.admission.institutions'))
            ->assertOk()
            ->assertJsonCount(13, 'data')
            ->assertJsonPath('data.0.code', 'du')
            ->assertJsonPath('data.0.units.0.name_bn', 'বিজ্ঞান ইউনিট')
            ->assertJsonPath('data.0.units.0.exam_date', '2026-12-12')
            ->assertJsonPath('data.0.units.0.date_status', 'confirmed');

        $this->getJson(route('api.v1.admission.institutions.show', 'gst'))
            ->assertOk()
            ->assertJsonPath('data.admission_type', 'cluster')
            ->assertJsonPath('data.total_seats', 16093)
            ->assertJsonCount(4, 'data.units')
            ->assertJsonCount(20, 'data.members')
            ->assertJsonPath('data.members.0.name_bn', 'ইসলামী বিশ্ববিদ্যালয়');

        // A link marked "verify" in the list is not shown; RU's dates were moved to February.
        $this->getJson(route('api.v1.admission.institutions.show', 'cu'))->assertJsonPath('data.official_url', null);
        $this->assertSame('2027-02-13', $this->unit('ru', 'C')->exam_date->toDateString());

        // Loading the file again never overwrites what the admin has changed.
        AdmissionInstitution::query()->where('code', 'du')->update(['name_en' => 'Dhaka University (edited)']);
        $this->assertSame(0, AdmissionInstitution::importFromFile(database_path('seeders/data/admission.json')));
        $this->assertSame('Dhaka University (edited)', AdmissionInstitution::query()->firstWhere('code', 'du')->name_en);

        AdmissionInstitution::query()->where('code', 'medical')->update(['is_active' => false]);
        $this->getJson(route('api.v1.admission.institutions.show', 'medical'))->assertNotFound();
        $this->getJson(route('api.v1.admission.institutions'))->assertJsonCount(12, 'data');
    }

    public function test_a_unit_lists_its_previous_papers_and_practice_subjects(): void
    {
        $unit = $this->unit('du', 'SCIENCE');
        $physics = Subject::factory()->create(['slug' => 'physics', 'name' => 'Physics', 'name_bn' => 'পদার্থবিজ্ঞান']);
        Question::factory()->count(3)->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'subject_id' => $physics->id]);
        Question::factory()->count(2)->create(['admission_unit_id' => $unit->id, 'admission_session' => '2024-25', 'subject_id' => $physics->id]);
        Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => null, 'subject_id' => $physics->id]);
        Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'status' => Question::STATUS_DRAFT]);
        Question::factory()->create(['admission_unit_id' => $this->unit('ru', 'C')->id]);

        $this->getJson(route('api.v1.admission.units.show', $unit))
            ->assertOk()
            ->assertJsonPath('data.institution.code', 'du')
            ->assertJsonPath('data.total', 6)
            ->assertJsonPath('data.sessions', [['session' => '2025-26', 'total' => 3], ['session' => '2024-25', 'total' => 2]])
            ->assertJsonPath('data.subjects', [['slug' => 'physics', 'name' => 'Physics', 'name_bn' => 'পদার্থবিজ্ঞান', 'total' => 6]]);

        $this->getJson(route('api.v1.admission.institutions'))->assertJsonPath('data.0.units.0.questions_count', 6)->assertJsonPath('data.0.units.0.previous_count', 5);
    }

    public function test_a_previous_paper_shows_only_that_sessions_live_questions_in_order(): void
    {
        $unit = $this->unit('du', 'SCIENCE');
        $second = Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'number_in_paper' => 2]);
        $first = Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'number_in_paper' => 1]);
        Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26', 'status' => Question::STATUS_DRAFT]);
        Question::factory()->create(['admission_unit_id' => $unit->id, 'admission_session' => '2024-25']);

        $this->getJson(route('api.v1.admission.units.paper', [$unit, '2025-26']))
            ->assertOk()
            ->assertJsonPath('data.session', '2025-26')
            ->assertJsonPath('data.questions.*.id', [$first->id, $second->id]);

        $this->getJson(route('api.v1.admission.units.paper', [$unit, '2019-20']))->assertNotFound();
    }

    public function test_previous_questions_and_practice_come_only_from_the_chosen_unit(): void
    {
        $unit = $this->unit('gst', 'A');
        $paper = Question::factory()->count(4)->create(['admission_unit_id' => $unit->id, 'admission_session' => '2025-26']);
        $practice = Question::factory()->count(3)->create(['admission_unit_id' => $unit->id, 'admission_session' => null]);
        Question::factory()->count(5)->create(['admission_unit_id' => $this->unit('gst', 'B')->id]);
        Question::factory()->count(5)->create(); // a job-exam question

        // Previous paper of one session, in order.
        $this->postJson(route('api.v1.practice.store'), ['mode' => 'past', 'unit' => $unit->id, 'paper' => '2025-26', 'count' => 50])
            ->assertCreated()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('questions.0.id', $paper->first()->id);

        // Practice: everything of this unit, nothing else.
        $ids = collect($this->postJson(route('api.v1.practice.store'), ['mode' => 'drill', 'unit' => $unit->id, 'count' => 50])->assertCreated()->json('questions'))->pluck('id')->sort()->values()->all();
        $this->assertSame($paper->concat($practice)->pluck('id')->sort()->values()->all(), $ids);

        $this->postJson(route('api.v1.practice.store'), ['mode' => 'drill', 'unit' => 999999])->assertUnprocessable();
    }

    public function test_students_save_universities_by_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson(route('api.v1.me.update'), ['admission' => ['group' => 'science', 'targets' => ['du', 'gst', 'kuet']]])
            ->assertOk()->assertJsonPath('data.admission.targets', ['du', 'gst', 'kuet']);
        $this->actingAs($user)->patchJson(route('api.v1.me.update'), ['admission' => ['group' => 'science', 'targets' => ['oxford']]])->assertUnprocessable();
    }

    public function test_admin_can_list_and_edit_universities_and_units(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $gst = AdmissionInstitution::query()->firstWhere('code', 'gst');

        Livewire::test(ListAdmissionInstitutions::class)->assertOk()->searchTable('gst')->assertCanSeeTableRecords([$gst]);
        Livewire::test(EditAdmissionInstitution::class, ['record' => $gst->getRouteKey()])
            ->assertOk()
            ->fillForm(['official_url' => 'https://gstadmission.ac.bd/'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://gstadmission.ac.bd/', $gst->fresh()->official_url);
        $this->assertSame(4, $gst->units()->count());
        $this->assertSame(20, $gst->members()->count());
    }
}
