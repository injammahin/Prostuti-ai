<?php

use App\Models\AdmissionInstitution;
use App\Models\AdmissionUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend admission_units and questions for the Dhaka University (DU) previous-question bank,
     * add admission_question_sets (with draft/published workflow and negative marking),
     * and seed unit slugs, aliases, and the abolished Gha unit (archive).
     */
    public function up(): void
    {
        Schema::table('admission_units', function (Blueprint $table) {
            $table->string('slug', 80)->nullable()->after('code');
            $table->json('aliases')->nullable()->after('name_bn');
            $table->index('slug');
        });

        Schema::create('admission_question_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_unit_id')->constrained()->cascadeOnDelete();
            $table->string('session', 20); // e.g. '2025-26', '2026-27'
            $table->date('exam_date')->nullable();
            $table->unsignedSmallInteger('total_marks')->nullable();
            $table->unsignedSmallInteger('duration_min')->nullable();
            $table->decimal('negative_mark', 4, 2)->default(0.25);
            $table->string('source', 120)->nullable(); // paper_photo | news | cross_checked:<site> | template
            $table->json('source_urls')->nullable();
            $table->boolean('verified')->default(false);
            $table->string('status', 20)->default('draft'); // draft | published
            $table->timestamps();

            $table->unique(['admission_unit_id', 'session']);
            $table->index(['status', 'session']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('question_set_id')->nullable()->after('admission_unit_id')->constrained('admission_question_sets')->nullOnDelete();
            $table->unsignedSmallInteger('number_in_paper')->nullable()->after('admission_session');
            $table->string('question_type', 20)->default('mcq')->after('number_in_paper'); // mcq | written
            $table->string('paper', 10)->nullable()->after('subject_id'); // 1st | 2nd | null
            $table->string('chapter', 160)->nullable()->after('paper');
            $table->boolean('verified')->default(false)->after('status');
            $table->unsignedInteger('reported_count')->default(0)->after('verified');
            $table->string('answer_confidence', 40)->nullable()->after('reported_count'); // two_sources_agree | single_source | solved_by_agent | conflict
            $table->text('review_note')->nullable()->after('answer_confidence');

            $table->index(['question_set_id', 'number_in_paper']);
            $table->index(['chapter', 'status']);
        });

        $this->seedDuUnitsAndTemplates();
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['question_set_id', 'number_in_paper']);
            $table->dropIndex(['chapter', 'status']);
            $table->dropConstrainedForeignId('question_set_id');
            $table->dropColumn([
                'number_in_paper',
                'question_type',
                'paper',
                'chapter',
                'verified',
                'reported_count',
                'answer_confidence',
                'review_note',
            ]);
        });

        Schema::dropIfExists('admission_question_sets');

        Schema::table('admission_units', function (Blueprint $table) {
            $table->dropIndex(['slug']);
            $table->dropColumn(['slug', 'aliases']);
        });
    }

    private function seedDuUnitsAndTemplates(): void
    {
        $du = AdmissionInstitution::query()->where('code', 'du')->first();
        if (! $du) {
            return;
        }

        $unitMeta = [
            'SCIENCE' => [
                'slug' => 'science-unit',
                'aliases' => ['ক ইউনিট', 'ক বিভাগ', 'KA unit', 'A unit'],
                'sort' => 1,
            ],
            'ARTS_LAW_SOCSCI' => [
                'slug' => 'arts-law-social-science-unit',
                'aliases' => ['খ ইউনিট', 'খ বিভাগ', 'KHA unit', 'B unit'],
                'sort' => 2,
            ],
            'BUSINESS' => [
                'slug' => 'business-studies-unit',
                'aliases' => ['গ ইউনিট', 'গ বিভাগ', 'GA unit', 'C unit'],
                'sort' => 3,
            ],
            'FINE_ARTS' => [
                'slug' => 'fine-arts-unit',
                'aliases' => ['চ ইউনিট', 'চ বিভাগ'],
                'sort' => 4,
            ],
            'IBA' => [
                'slug' => 'iba-unit',
                'aliases' => ['আইবিএ', 'IBA'],
                'sort' => 5,
            ],
        ];

        foreach ($unitMeta as $code => $meta) {
            AdmissionUnit::query()
                ->where('admission_institution_id', $du->id)
                ->where('code', $code)
                ->update([
                    'slug' => $meta['slug'],
                    'aliases' => json_encode($meta['aliases'], JSON_UNESCAPED_UNICODE),
                    'sort' => $meta['sort'],
                ]);
        }

        // Add abolished Gha unit (archive only) if missing
        AdmissionUnit::query()->updateOrCreate(
            ['admission_institution_id' => $du->id, 'code' => 'GROUP_CHANGE_OLD'],
            [
                'slug' => 'gha-unit-archive',
                'short' => 'D',
                'name_en' => 'Gha unit (abolished from 2022-23)',
                'name_bn' => 'ঘ ইউনিট (বিলুপ্ত)',
                'aliases' => ['ঘ ইউনিট', 'ঘ বিভাগ', 'D unit'],
                'usual_groups' => ['archive only'],
                'groups_status' => 'confirmed',
                'date_status' => 'previous_session',
                'note' => 'Abolished from the 2022-23 session. Kept as an archive for past-paper practice.',
                'sort' => 6,
            ]
        );
    }
};
