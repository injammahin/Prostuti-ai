<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdmissionClusterMember;
use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Notice;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The university admission portal: universities and clusters, their units, and what each unit has to practise.
 */
class AdmissionController extends Controller
{
    /**
     * Every university and cluster with its units.
     */
    public function index(): JsonResponse
    {
        $institutions = AdmissionInstitution::query()
            ->active()
            ->withCount('members')
            ->with('units')
            ->get();
        $counts = $this->questionCounts();

        $institutions = $institutions
            ->map(fn (AdmissionInstitution $institution): array => [
                ...$this->institutionData($institution),
                'members_count' => $institution->members_count,
                'units' => $institution->units->map(fn (AdmissionUnit $unit): array => $this->unitData($unit, $counts))->all(),
            ]);

        return response()->json(['data' => $institutions]);
    }

    /**
     * One university or cluster: its units and, for a cluster, the universities in it.
     */
    public function show(string $code): JsonResponse
    {
        $institution = AdmissionInstitution::query()
            ->active()
            ->where('code', $code)
            ->with(['units', 'members'])
            ->firstOrFail();
        $counts = $this->questionCounts();

        return response()->json(['data' => [
            ...$this->institutionData($institution),
            'note' => $institution->note,
            'application_note' => $institution->application_note,
            'units' => $institution->units->map(fn (AdmissionUnit $unit): array => $this->unitData($unit, $counts))->all(),
            'members' => $institution->members->map(fn (AdmissionClusterMember $member): array => $member->only(['name_en', 'name_bn', 'seats', 'seats_note']))->all(),
        ]]);
    }

    /**
     * One unit: its previous papers (by session) and the subjects it has practice questions for.
     */
    public function unit(AdmissionUnit $unit): JsonResponse
    {
        abort_unless($unit->institution?->is_active, 404);

        $live = Question::query()->live()->where('admission_unit_id', $unit->id);

        $sessions = (clone $live)->whereNotNull('admission_session')
            ->selectRaw('admission_session, count(*) as total')
            ->groupBy('admission_session')
            ->orderByDesc('admission_session')
            ->get()
            ->map(fn ($row): array => ['session' => $row->admission_session, 'total' => (int) $row->total])
            ->all();

        $subjects = (clone $live)
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->selectRaw('subjects.slug, subjects.name, subjects.name_bn, count(*) as total')
            ->groupBy('subjects.slug', 'subjects.name', 'subjects.name_bn')
            ->orderBy('subjects.name')
            ->get()
            ->map(fn ($row): array => ['slug' => $row->slug, 'name' => $row->name, 'name_bn' => $row->name_bn, 'total' => (int) $row->total])
            ->all();

        $chapters = (clone $live)
            ->whereNotNull('chapter')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->selectRaw('subjects.slug as subject_slug, subjects.name as subject_name, subjects.name_bn as subject_name_bn, questions.chapter, count(*) as total')
            ->groupBy('subjects.slug', 'subjects.name', 'subjects.name_bn', 'questions.chapter')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row): array => [
                'subject_slug' => $row->subject_slug,
                'subject_name' => $row->subject_name,
                'subject_name_bn' => $row->subject_name_bn,
                'chapter' => $row->chapter,
                'total' => (int) $row->total,
            ])
            ->all();

        $sets = AdmissionQuestionSet::query()
            ->published()
            ->where('admission_unit_id', $unit->id)
            ->orderByDesc('session')
            ->get()
            ->map(fn (AdmissionQuestionSet $s): array => [
                'session' => $s->session,
                'exam_date' => $s->exam_date?->toDateString(),
                'total_marks' => $s->total_marks,
                'duration_min' => $s->duration_min,
                'negative_mark' => $s->negative_mark,
            ])
            ->all();

        return response()->json(['data' => [
            ...$this->unitData($unit, $this->questionCounts($unit->id)),
            'institution' => $this->institutionData($unit->institution),
            'covers' => $unit->covers,
            'note' => $unit->note,
            'total' => (clone $live)->count(),
            'sessions' => $sessions,
            'subjects' => $subjects,
            'chapters' => $chapters,
            'sets' => $sets,
        ]]);
    }

    /**
     * One previous paper of a unit (any university): its live questions in paper order, with answers.
     */
    public function paper(AdmissionUnit $unit, string $session): JsonResponse
    {
        abort_unless($unit->institution?->is_active, 404);

        $questions = Question::query()
            ->live()
            ->where('admission_unit_id', $unit->id)
            ->where('admission_session', $session)
            ->with('subject:id,slug,name,name_bn')
            ->orderBy('number_in_paper')
            ->orderBy('id')
            ->get();

        abort_if($questions->isEmpty(), 404);

        $set = AdmissionQuestionSet::query()
            ->published()
            ->where('admission_unit_id', $unit->id)
            ->where('session', $session)
            ->first();

        return response()->json(['data' => [
            'unit' => [
                ...$this->unitData($unit, $this->questionCounts($unit->id)),
                'institution' => $this->institutionData($unit->institution),
            ],
            'session' => $session,
            'set' => $set ? [
                'exam_date' => $set->exam_date?->toDateString(),
                'total_marks' => $set->total_marks,
                'duration_min' => $set->duration_min,
                'negative_mark' => $set->negative_mark,
            ] : null,
            'questions' => $questions->reject(fn (Question $question): bool => $question->hasBrokenOptions())->values()->map(fn (Question $question): array => [
                'id' => $question->id,
                'number_in_paper' => $question->number_in_paper,
                'subject' => $question->subject?->only(['slug', 'name', 'name_bn']),
                'chapter' => $question->chapter,
                'body' => $question->body,
                'options' => $question->options,
                'answer_index' => $question->answer_index,
                'explanation' => $question->ownExplanation(),
            ])->all(),
        ]]);
    }

    /**
     * Public Admission Hub: all 13 universities & clusters with published paper counts + latest admission notices.
     */
    public function publicIndex(): JsonResponse
    {
        $institutions = AdmissionInstitution::query()
            ->active()
            ->with('units')
            ->orderBy('sort')
            ->get();

        $counts = $this->questionCounts();
        $notices = Notice::query()
            ->published()
            ->where('category', 'admission')
            ->orderByDesc('published_on')
            ->limit(13)
            ->get(['slug', 'title', 'title_bn', 'org', 'org_bn', 'type', 'published_on', 'exam_date']);

        return response()->json(['data' => [
            'institutions' => $institutions->map(fn (AdmissionInstitution $inst): array => [
                ...$this->institutionData($inst),
                'units_count' => $inst->units->count(),
                'questions_count' => $inst->units->sum(fn (AdmissionUnit $u): int => $counts->get($u->id)?->total ?? 0),
                'units' => $inst->units->map(fn (AdmissionUnit $u): array => $this->unitData($u, $counts))->all(),
            ])->all(),
            'notices' => $notices,
        ]]);
    }

    /**
     * Public DU admission hub (delegates to instOverview).
     */
    public function duOverview(): JsonResponse
    {
        return $this->instOverview('du');
    }

    /**
     * Public university admission hub for any institution code (du, ru, ju, buet, medical, gst, ...).
     */
    public function instOverview(string $code): JsonResponse
    {
        $inst = AdmissionInstitution::query()
            ->active()
            ->where('code', strtolower($code))
            ->with('units')
            ->firstOrFail();

        $counts = $this->questionCounts();
        $publishedSetCounts = AdmissionQuestionSet::query()
            ->where(fn ($q) => $q->where('status', AdmissionQuestionSet::STATUS_PUBLISHED)->orWhere('source', 'template'))
            ->whereIn('admission_unit_id', $inst->units->pluck('id'))
            ->selectRaw('admission_unit_id, count(*) as sets_count')
            ->groupBy('admission_unit_id')
            ->pluck('sets_count', 'admission_unit_id');

        $short = $inst->short_en ?: strtoupper($inst->code);
        $notices = Notice::query()
            ->published()
            ->where('category', 'admission')
            ->where(function ($q) use ($inst, $short) {
                $q->where('org', 'like', "%{$short}%")
                    ->orWhere('org', 'like', "%{$inst->name_en}%")
                    ->orWhere('title', 'like', "%{$short}%")
                    ->orWhere('title_bn', 'like', "%{$inst->name_bn}%");
            })
            ->orderByDesc('published_on')
            ->limit(6)
            ->get(['slug', 'title', 'title_bn', 'org', 'type', 'published_on', 'apply_until', 'exam_date']);

        return response()->json(['data' => [
            'institution' => $this->institutionData($inst),
            'note' => $inst->note,
            'application_note' => $inst->application_note,
            'units' => $inst->units->map(fn (AdmissionUnit $u): array => [
                ...$this->unitData($u, $counts),
                'published_sets_count' => (int) ($publishedSetCounts->get($u->id) ?? 0),
            ])->all(),
            'notices' => $notices,
        ]]);
    }

    /**
     * Public DU unit page (delegates to instUnit).
     */
    public function duUnit(string $unitSlug): JsonResponse
    {
        return $this->instUnit('du', $unitSlug);
    }

    /**
     * Public university unit page: unit info + published sessions.
     */
    public function instUnit(string $code, string $unitSlug): JsonResponse
    {
        $inst = AdmissionInstitution::query()->active()->where('code', strtolower($code))->firstOrFail();
        $unit = AdmissionUnit::query()
            ->where('admission_institution_id', $inst->id)
            ->where(fn ($q) => $q->where('slug', $unitSlug)->orWhere('code', $unitSlug))
            ->firstOrFail();

        $sets = AdmissionQuestionSet::query()
            ->where('admission_unit_id', $unit->id)
            ->where(fn ($q) => $q->where('status', AdmissionQuestionSet::STATUS_PUBLISHED)->orWhere('source', 'template'))
            ->orderByDesc('session')
            ->get();

        $liveCounts = Question::query()
            ->live()
            ->where('admission_unit_id', $unit->id)
            ->whereNotNull('admission_session')
            ->selectRaw('admission_session, count(*) as total')
            ->groupBy('admission_session')
            ->pluck('total', 'admission_session');

        return response()->json(['data' => [
            ...$this->unitData($unit, $this->questionCounts($unit->id)),
            'institution' => $this->institutionData($inst),
            'note' => $unit->note,
            'sessions' => $sets->map(fn (AdmissionQuestionSet $s): array => [
                'session' => $s->session,
                'exam_date' => $s->exam_date?->toDateString(),
                'total_marks' => $s->total_marks,
                'duration_min' => $s->duration_min,
                'negative_mark' => $s->negative_mark,
                'is_template' => $s->source === 'template' && $s->status !== AdmissionQuestionSet::STATUS_PUBLISHED,
                'questions_count' => (int) ($liveCounts->get($s->session) ?? 0),
            ])->all(),
        ]]);
    }

    /**
     * Public DU paper page (delegates to instPaper).
     */
    public function duPaper(string $unitSlug, string $session): JsonResponse
    {
        return $this->instPaper('du', $unitSlug, $session);
    }

    /**
     * Public paper page for any university: ONLY published sets and live questions.
     */
    public function instPaper(string $code, string $unitSlug, string $session): JsonResponse
    {
        $inst = AdmissionInstitution::query()->active()->where('code', strtolower($code))->firstOrFail();
        $unit = AdmissionUnit::query()
            ->where('admission_institution_id', $inst->id)
            ->where(fn ($q) => $q->where('slug', $unitSlug)->orWhere('code', $unitSlug))
            ->firstOrFail();

        $set = AdmissionQuestionSet::query()
            ->where('admission_unit_id', $unit->id)
            ->where('session', $session)
            ->where(fn ($q) => $q->where('status', AdmissionQuestionSet::STATUS_PUBLISHED)->orWhere('source', 'template'))
            ->firstOrFail();

        $isTemplate = $set->source === 'template' && $set->status !== AdmissionQuestionSet::STATUS_PUBLISHED;

        $questions = $isTemplate
            ? []
            : Question::query()
                ->live()
                ->where('admission_unit_id', $unit->id)
                ->where('admission_session', $session)
                ->with('subject:id,slug,name,name_bn')
                ->orderBy('number_in_paper')
                ->orderBy('id')
                ->get()
                ->reject(fn (Question $q): bool => $q->hasBrokenOptions())
                ->values()
                ->map(fn (Question $q): array => [
                    'id' => $q->id,
                    'number_in_paper' => $q->number_in_paper,
                    'question_type' => $q->question_type ?? 'mcq',
                    'subject' => $q->subject?->only(['slug', 'name', 'name_bn']),
                    'paper' => $q->paper,
                    'chapter' => $q->chapter,
                    'topic' => $q->topic,
                    'body' => $q->body,
                    'options' => $q->options,
                    'answer_index' => $q->answer_index,
                    'explanation' => $q->ownExplanation(),
                    'difficulty' => $q->difficulty,
                    'reported_count' => $q->reported_count,
                ])
                ->all();

        $short = $inst->short_en ?: strtoupper($inst->code);
        $notice = Notice::query()
            ->published()
            ->where('category', 'admission')
            ->where(function ($q) use ($inst, $short) {
                $q->where('org', 'like', "%{$short}%")
                    ->orWhere('title', 'like', "%{$short}%")
                    ->orWhere('title_bn', 'like', "%{$inst->name_bn}%");
            })
            ->orderByDesc('published_on')
            ->first(['slug', 'title', 'title_bn', 'exam_date']);

        return response()->json(['data' => [
            'institution' => $this->institutionData($inst),
            'unit' => $this->unitData($unit, $this->questionCounts($unit->id)),
            'set' => [
                'session' => $set->session,
                'exam_date' => $set->exam_date?->toDateString(),
                'total_marks' => $set->total_marks,
                'duration_min' => $set->duration_min,
                'negative_mark' => $set->negative_mark,
                'is_template' => $isTemplate,
                'status' => $set->status,
            ],
            'notice' => $notice,
            'questions' => $questions,
        ]]);
    }

    /**
     * Public chapter view across universities: ONLY live questions.
     */
    public function subjectChapter(Request $request, string $subjectSlug, string $chapter = ''): JsonResponse
    {
        $subject = Subject::query()->where('slug', $subjectSlug)->firstOrFail();
        $rawChapter = (string) $request->query('chapter', $chapter);
        $decodedChapter = urldecode($rawChapter);

        $questions = Question::query()
            ->live()
            ->where('subject_id', $subject->id)
            ->whereNotNull('admission_unit_id')
            ->where('chapter', $decodedChapter)
            ->with('admissionUnit.institution:id,code,name_en,name_bn,short_en,short_bn')
            ->orderByDesc('admission_session')
            ->limit(100)
            ->get()
            ->map(fn (Question $q): array => [
                'id' => $q->id,
                'session' => $q->admission_session,
                'unit' => $q->admissionUnit?->only(['id', 'code', 'slug', 'name_en', 'name_bn']),
                'institution' => $q->admissionUnit?->institution?->only(['code', 'name_en', 'name_bn', 'short_en', 'short_bn']),
                'chapter' => $q->chapter,
                'topic' => $q->topic,
                'body' => $q->body,
                'options' => $q->options,
                'answer_index' => $q->answer_index,
                'explanation' => $q->ownExplanation(),
                'reported_count' => $q->reported_count,
            ])
            ->all();

        return response()->json(['data' => [
            'subject' => $subject->only(['slug', 'name', 'name_bn']),
            'chapter' => $decodedChapter,
            'total' => count($questions),
            'questions' => $questions,
        ]]);
    }

    /**
     * Live admission question counts per subject (for /uni/subjects).
     */
    public function subjects(): JsonResponse
    {
        $counts = Question::query()
            ->live()
            ->whereNotNull('admission_unit_id')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->selectRaw('subjects.slug, subjects.name, subjects.name_bn, count(*) as total')
            ->groupBy('subjects.slug', 'subjects.name', 'subjects.name_bn')
            ->get()
            ->keyBy('slug');

        return response()->json(['data' => $counts]);
    }

    /**
     * Live questions per unit (all, and from previous papers), in one grouped query: a count per unit as a subquery
     * makes the database scan the whole question bank once for every unit.
     *
     * @return Collection<int, object{total: int, previous: int}>
     */
    private function questionCounts(?int $unitId = null): Collection
    {
        return Question::query()
            ->live()
            ->when($unitId, fn ($query) => $query->where('admission_unit_id', $unitId), fn ($query) => $query->whereNotNull('admission_unit_id'))
            ->selectRaw('admission_unit_id, count(*) as total, sum(case when admission_session is null then 0 else 1 end) as previous')
            ->groupBy('admission_unit_id')
            ->get()
            ->keyBy('admission_unit_id')
            ->map(fn ($row): object => (object) ['total' => (int) $row->total, 'previous' => (int) $row->previous]);
    }

    /**
     * @return array<string, mixed>
     */
    private function institutionData(AdmissionInstitution $institution): array
    {
        return [
            ...$institution->only(['code', 'name_en', 'name_bn', 'short_en', 'short_bn', 'admission_type', 'official_url', 'total_seats']),
        ];
    }

    /**
     * @param  Collection<int, object{total: int, previous: int}>  $counts
     * @return array<string, mixed>
     */
    private function unitData(AdmissionUnit $unit, Collection $counts): array
    {
        return [
            'id' => $unit->id,
            ...$unit->only(['code', 'slug', 'short', 'name_en', 'name_bn', 'aliases', 'usual_groups', 'groups_status', 'date_status', 'note']),
            'exam_date' => $unit->exam_date?->toDateString(),
            'questions_count' => $counts->get($unit->id)?->total ?? 0,
            'previous_count' => $counts->get($unit->id)?->previous ?? 0,
        ];
    }
}
