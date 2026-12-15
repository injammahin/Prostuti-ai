<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSearchPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_exam_page_shows_its_own_title_and_circular(): void
    {
        $folder = sys_get_temp_dir().'/'.uniqid('shell');
        mkdir($folder);
        file_put_contents("{$folder}/index.html", '<html lang="en"><head><title>x</title></head><body><div id="root"></div></body></html>');
        $exam = ['name' => 'NSI', 'nameBn' => 'এনএসআই', 'org' => 'NSI', 'summary' => 'Summary', 'syllabusVersion' => '2026', 'stages' => []];
        file_put_contents("{$folder}/seo-content.json", json_encode(['exams' => [
            [...$exam, 'slug' => 'nsi', 'seo' => ['title' => 'NSI: 746 posts', 'description' => 'Own description', 'heading' => ['Heading', 'শিরোনাম']], 'circular' => ['facts' => [['Vacancies', 'মোট পদ', '746', '৭৪৬টি']], 'links' => [['/notices/nsi', 'Circular', 'বিজ্ঞপ্তি']]]],
            [...$exam, 'slug' => 'plain'],
        ]]));
        config(['seo.shell' => "{$folder}/index.html"]);

        $this->get('/exams/nsi')->assertOk()->assertSee('<title>NSI: 746 posts</title>', false)->assertSee('শিরোনাম')->assertSee('৭৪৬টি')->assertSee('href="/notices/nsi"', false);
        $this->get('/exams/plain')->assertOk()->assertSee('NSI Syllabus &amp; Marks', false)->assertDontSee('এক নজরে বিজ্ঞপ্তি');
    }

    public function test_the_nsi_preparation_post_is_changed_unless_it_was_edited(): void
    {
        $migration = require database_path('migrations/2026_12_15_180000_focus_nsi_preparation_post.php');
        $post = Post::factory()->create([
            'slug' => 'nsi-exam-preparation-guide-2026',
            'title' => 'এনএসআই নিয়োগ পরীক্ষার প্রস্তুতি ২০২৬: ফিল্ড অফিসার, সহকারী পরিচালকসহ সব পদের সিলেবাস ও কৌশল',
            'meta_title' => 'Edited by the admin',
        ]);

        $migration->up();

        $this->assertStringContainsString('৪৫ দিনের পরিকল্পনা', $post->refresh()->title);
        $this->assertSame('Edited by the admin', $post->meta_title);
    }
}
