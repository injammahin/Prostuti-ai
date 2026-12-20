<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBcsModelTests;
use App\Models\ModelTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImportBcsModelTestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_written_model_tests_are_valid(): void
    {
        $this->artisan('model-tests:import-bcs --dry-run')->assertSuccessful();
    }

    public function test_a_model_test_is_saved_as_a_draft_with_the_right_answers(): void
    {
        $folder = 'storage/framework/testing/model-tests';
        File::ensureDirectoryExists(base_path($folder));
        File::copy(base_path('database/seeders/data/model-tests/bcs-52-standard-01.txt'), base_path($folder.'/bcs-52-standard-07.txt'));

        $this->artisan('model-tests:import-bcs', ['--dir' => $folder])->assertSuccessful();
        File::deleteDirectory(base_path($folder));

        $test = ModelTest::query()->where('slug', 'bcs-52-standard-model-test-07')->firstOrFail();
        $first = $test->questions_data[0];

        $this->assertSame('draft', $test->status);
        $this->assertSame(200, $test->total_questions);
        $this->assertSame('৫২তম বিসিএস স্ট্যান্ডার্ড প্রিলিমিনারি মডেল টেস্ট #৭', $test->title_bn);
        $this->assertSame('হরপ্রসাদ শাস্ত্রী', $first['options'][$first['answer']]);
        $this->assertSame('bangla', $first['subject_slug']);
    }

    public function test_a_wrong_subject_count_is_rejected(): void
    {
        [, $errors] = ImportBcsModelTests::parse("# bangla\nপ্রশ্ন? | ক | খ | গ | ঘ | ব্যাখ্যা");

        $this->assertContains('bangla: 1 questions, needs 35', $errors);
    }
}
