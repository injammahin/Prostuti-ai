<?php

namespace App\Console\Commands;

use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Question;
use Illuminate\Console\Command;

class PublishDuQuestionSet extends Command
{
    protected $signature = 'du:publish-set {unit_code : e.g. SCIENCE, ARTS_LAW_SOCSCI} {session : e.g. 2025-26}';

    protected $description = 'Approve and publish a reviewed DU question set and its questions';

    public function handle(): int
    {
        $du = AdmissionInstitution::query()->where('code', 'du')->first();
        $unit = $du
            ? AdmissionUnit::query()->where('admission_institution_id', $du->id)->where('code', $this->argument('unit_code'))->first()
            : null;

        if (! $unit) {
            $this->error('DU unit not found.');

            return self::FAILURE;
        }

        $set = AdmissionQuestionSet::query()
            ->where('admission_unit_id', $unit->id)
            ->where('session', $this->argument('session'))
            ->first();

        if (! $set) {
            $this->error('Question set not found.');

            return self::FAILURE;
        }

        $set->update([
            'status' => AdmissionQuestionSet::STATUS_PUBLISHED,
            'verified' => true,
        ]);

        $count = Question::query()
            ->where('question_set_id', $set->id)
            ->update([
                'status' => Question::STATUS_LIVE,
                'verified' => true,
            ]);

        $this->info("Published DU {$unit->code} ({$set->session}) and marked {$count} questions live.");

        return self::SUCCESS;
    }
}
