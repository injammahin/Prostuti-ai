<?php

namespace App\Console\Commands;

use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Question;
use App\Models\Subject;
use App\Services\MathText;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportDuQuestions extends Command
{
    protected $signature = 'du:import-questions {--file= : Import a single JSON file instead of all DU datasets} {--publish : Also publish all imported non-template sets immediately}';

    protected $description = 'Idempotently import Dhaka University (DU) question sets and draft questions for human review';

    private const SUBJECT_MAP = [
        'Physics' => ['slug' => 'physics', 'name' => 'Physics', 'name_bn' => 'পদার্থবিজ্ঞান'],
        'Chemistry' => ['slug' => 'chemistry', 'name' => 'Chemistry', 'name_bn' => 'রসায়ন'],
        'Mathematics' => ['slug' => 'mathematics', 'name' => 'Mathematics', 'name_bn' => 'উচ্চতর গণিত'],
        'Biology' => ['slug' => 'biology', 'name' => 'Biology', 'name_bn' => 'জীববিজ্ঞান'],
        'Bangla' => ['slug' => 'bangla', 'name' => 'Bangla', 'name_bn' => 'বাংলা'],
        'English' => ['slug' => 'english', 'name' => 'English', 'name_bn' => 'ইংরেজি'],
        'Accounting' => ['slug' => 'accounting', 'name' => 'Accounting', 'name_bn' => 'হিসাববিজ্ঞান'],
        'Management' => ['slug' => 'management', 'name' => 'Management', 'name_bn' => 'ব্যবসায় সংগঠন ও ব্যবস্থাপনা'],
        'Finance' => ['slug' => 'finance', 'name' => 'Finance & Banking', 'name_bn' => 'ফিন্যান্স, ব্যাংকিং ও বিমা'],
        'Marketing' => ['slug' => 'marketing', 'name' => 'Marketing', 'name_bn' => 'উৎপাদন ব্যবস্থাপনা ও বিপণন'],
        'Economics' => ['slug' => 'economics', 'name' => 'Economics', 'name_bn' => 'অর্থনীতি'],
        'ICT' => ['slug' => 'ict', 'name' => 'ICT', 'name_bn' => 'তথ্য ও যোগাযোগ প্রযুক্তি'],
        'History' => ['slug' => 'history', 'name' => 'History & Culture', 'name_bn' => 'ইতিহাস ও সংস্কৃতি'],
        'Geography' => ['slug' => 'geography', 'name' => 'Geography', 'name_bn' => 'ভূগোল'],
        'Analytical Ability' => ['slug' => 'analytical-ability', 'name' => 'Analytical Ability', 'name_bn' => 'অ্যানালিটিক্যাল অ্যাবিলিটি'],
        'GK' => ['slug' => 'general-knowledge', 'name' => 'General Knowledge', 'name_bn' => 'সাধারণ জ্ঞান'],
        'General' => ['slug' => 'general', 'name' => 'General', 'name_bn' => 'সাধারণ'],
    ];

    public function handle(): int
    {
        $du = AdmissionInstitution::query()->where('code', 'du')->first();
        if (! $du) {
            $this->error('DU institution (code: du) not found.');

            return self::FAILURE;
        }

        $dir = database_path('seeders/data/du');
        $single = $this->option('file');
        $files = $single ? [$single] : glob($dir.'/*.json');

        if (! $files) {
            $this->warn("No DU JSON files found in {$dir}");

            return self::SUCCESS;
        }

        $totalSets = 0;
        $createdQ = 0;
        $updatedQ = 0;

        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (! is_array($data) || empty($data['unit_code']) || empty($data['session'])) {
                $this->warn("Skipping invalid file: {$file}");

                continue;
            }

            $unit = AdmissionUnit::query()
                ->where('admission_institution_id', $du->id)
                ->where('code', $data['unit_code'])
                ->first();

            if (! $unit) {
                $this->warn("Unit {$data['unit_code']} not found for DU.");

                continue;
            }

            $set = AdmissionQuestionSet::query()->firstOrNew([
                'admission_unit_id' => $unit->id,
                'session' => $data['session'],
            ]);

            $isTemplate = ($data['source'] ?? '') === 'template' || empty($data['questions']);
            $shouldPublish = (bool) $this->option('publish') && ! $isTemplate;

            $set->fill([
                'exam_date' => $data['exam_date'] ?? null,
                'total_marks' => $data['total_marks'] ?? 100,
                'duration_min' => $data['duration_min'] ?? 90,
                'negative_mark' => $data['negative_mark'] ?? 0.25,
                'source' => $data['source'] ?? null,
                'source_urls' => $data['source_urls'] ?? [],
                'verified' => $shouldPublish ? true : ($set->exists ? $set->verified : (bool) ($data['verified'] ?? false)),
                'status' => $shouldPublish ? AdmissionQuestionSet::STATUS_PUBLISHED : ($set->exists ? $set->status : ($data['status'] ?? AdmissionQuestionSet::STATUS_DRAFT)),
            ])->save();

            $totalSets++;

            $existingMap = Question::query()
                ->where('admission_unit_id', $unit->id)
                ->where('admission_session', $data['session'])
                ->get(['id', 'body', 'status', 'verified'])
                ->keyBy(fn (Question $q): string => $this->normalizeStem($q->body));

            foreach ($data['questions'] ?? [] as $idx => $item) {
                $stem = trim(MathText::plain((string) ($item['question_bn'] ?? '')));
                $optsObj = $item['options'] ?? [];
                $options = [
                    trim(MathText::plain((string) ($optsObj['a'] ?? ''))),
                    trim(MathText::plain((string) ($optsObj['b'] ?? ''))),
                    trim(MathText::plain((string) ($optsObj['c'] ?? ''))),
                    trim(MathText::plain((string) ($optsObj['d'] ?? ''))),
                ];

                if ($stem === '' || in_array('', $options, true)) {
                    continue;
                }

                $ansMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3];
                $ansKey = strtolower(trim((string) ($item['correct_answer'] ?? 'a')));
                $ansIndex = $ansMap[$ansKey] ?? 0;

                $subjName = $item['subject'] ?? 'General';
                $subjMeta = self::SUBJECT_MAP[$subjName] ?? [
                    'slug' => Str::slug($subjName),
                    'name' => $subjName,
                    'name_bn' => $subjName,
                ];
                $subject = Subject::query()->firstOrCreate(
                    ['slug' => $subjMeta['slug']],
                    ['name' => $subjMeta['name'], 'name_bn' => $subjMeta['name_bn']]
                );

                $norm = $this->normalizeStem($stem);
                $existing = $existingMap->get($norm);

                $payload = [
                    'ref' => sprintf('DU-%s-%s-%03d', $unit->code, $data['session'], $item['number_in_paper'] ?? ($idx + 1)),
                    'subject_id' => $subject->id,
                    'admission_unit_id' => $unit->id,
                    'question_set_id' => $set->id,
                    'admission_session' => $data['session'],
                    'number_in_paper' => $item['number_in_paper'] ?? ($idx + 1),
                    'question_type' => $item['question_type'] ?? 'mcq',
                    'paper' => $item['paper'] ?? null,
                    'chapter' => $item['chapter'] ?? null,
                    'topic' => $item['topic'] ?? null,
                    'difficulty' => $item['difficulty'] ?? 'medium',
                    'source' => $data['source'] ?? 'cross_checked',
                    'lang' => 'bn',
                    'body' => $stem,
                    'options' => $options,
                    'answer_index' => $ansIndex,
                    'explanation' => filled($item['explanation_bn'] ?? null) ? MathText::plain($item['explanation_bn']) : null,
                    'answer_confidence' => $item['answer_confidence'] ?? 'single_source',
                    'review_note' => $item['review_note'] ?? null,
                    'verified' => $shouldPublish ? true : ($existing ? $existing->verified : false),
                    'status' => $shouldPublish ? Question::STATUS_LIVE : ($existing ? $existing->status : Question::STATUS_DRAFT),
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updatedQ++;
                } else {
                    $created = Question::query()->create([...$payload, 'reported_count' => 0]);
                    $existingMap->put($norm, $created);
                    $createdQ++;
                }
            }
        }

        $this->info("Imported {$totalSets} DU question sets ({$createdQ} created, {$updatedQ} updated as draft).");

        return self::SUCCESS;
    }

    private function normalizeStem(string $text): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim(MathText::plain($text))));
    }
}
