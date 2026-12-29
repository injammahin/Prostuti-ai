<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyllabusUpdateMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_52nd_syllabus_post_opens_with_the_special_bcs_marks(): void
    {
        $data = json_decode((string) file_get_contents(database_path('seeders/data/syllabus-update-2026-12-29.json')), true);
        $post = Post::factory()->create([
            'slug' => '52nd-bcs-syllabus',
            'body' => '<blockquote><strong>নতুন খবর:</strong> note</blockquote>'.$data['old_summary'].'<h2>প্রিলিমিনারি পরীক্ষার মানবণ্টন (২০০ নম্বর)</h2>',
        ]);

        $migration = require database_path('migrations/2026_12_29_220000_update_52nd_bcs_syllabus_posts.php');
        $migration->up();
        $migration->up();

        $post->refresh();
        $this->assertSame($data['posts']['52nd-bcs-syllabus']['title'], $post->title);
        $this->assertStringNotContainsString($data['old_summary'], $post->body);
        $this->assertSame(1, substr_count($post->body, '৫২তম বিশেষ বিসিএসের নম্বর বণ্টন (আপডেট)'));
        $this->assertStringContainsString('<table>', $post->renderedBody());
    }
}
