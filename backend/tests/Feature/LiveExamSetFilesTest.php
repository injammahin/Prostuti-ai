<?php

namespace Tests\Feature;

use App\Services\LiveExamSets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LiveExamSetFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_shipped_set_file_imports_as_a_full_150_question_paper_in_exam_order(): void
    {
        $files = File::glob(resource_path('data/live-exam-sets/*.json'));
        $this->assertNotEmpty($files);

        foreach ($files as $path) {
            $set = File::json($path);
            $paper = app(LiveExamSets::class)->fromFile($path, 'weekly-'.basename($path, '.json'));

            $this->assertCount(150, $paper['questions'], basename($path));
            $this->assertSame(['bangla', 'english', 'bd-affairs', 'intl-affairs', 'math'], array_column($paper['syllabus'], 'slug'));
            $this->assertSame($set['sections'][0]['questions'][0]['body'], $paper['questions'][0]['body'], 'the file text wins over the bank');
            foreach ($paper['questions'] as $question) {
                $this->assertCount(4, array_unique($question['options']));
                $this->assertContains($question['answer'], [0, 1, 2, 3]);
            }
        }
    }
}
