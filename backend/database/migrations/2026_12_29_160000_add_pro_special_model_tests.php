<?php

use App\Models\ModelTest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mark model tests as Pro only, and add the 10 Pro tests for the 52nd special BCS
     * (built from docs/bcs-analysis: the pattern paper and practice sets 2–10).
     */
    public function up(): void
    {
        Schema::table('model_tests', function (Blueprint $table) {
            $table->boolean('is_pro')->default(false)->after('status');
        });

        if (app()->runningUnitTests()) {
            return;
        }

        $tests = json_decode((string) file_get_contents(database_path('seeders/data/model-tests/pro-special-52.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($tests as $index => $test) {
            $questions = array_map(fn (array $question): array => [
                ...$question,
                'exam' => 'bcs-general',
                'difficulty' => 'medium',
                'source' => '52nd Special BCS Pro Model Test',
                'marks' => 1,
                'negative_marks' => 0.5,
                'cancelled' => false,
            ], $test['questions']);

            ModelTest::query()->updateOrCreate(['slug' => $test['slug']], [
                'title' => $test['title'],
                'title_bn' => $test['title_bn'],
                'exam_slug' => 'bcs-general',
                'type' => 'full',
                'duration_minutes' => 120,
                'total_marks' => count($questions),
                'pass_marks' => 100,
                'negative_marking' => 0.5,
                'total_questions' => count($questions),
                'syllabus' => $test['syllabus'],
                'questions_data' => $questions,
                'difficulty' => 'standard',
                'status' => 'published',
                'is_pro' => true,
                'starts_at' => now(),
                // Pro #1 is listed first: newest first, so each later test is a second older.
                'created_at' => now()->subSeconds($index),
            ]);
        }
    }

    /**
     * Remove the Pro tests and the column.
     */
    public function down(): void
    {
        ModelTest::query()->where('slug', 'like', 'pro-52-special-model-test-%')->delete();

        Schema::table('model_tests', function (Blueprint $table) {
            $table->dropColumn('is_pro');
        });
    }
};
