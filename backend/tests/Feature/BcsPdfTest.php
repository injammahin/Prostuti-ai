<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BcsPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_pdfs_download_only_for_pro_students(): void
    {
        $this->getJson('/api/v1/bcs-pdfs/48')->assertForbidden();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/bcs-pdfs/48')->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['pro_until' => now()->addMonth()]));
        $this->get('/api/v1/bcs-pdfs/48')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/api/v1/bcs-pdfs/9')->assertNotFound();
    }

    public function test_old_posts_link_to_the_pro_download_and_stop_calling_it_free(): void
    {
        $post = Post::factory()->create([
            'body' => '<p>PDF ফাইলটি বিনামূল্যে সংগ্রহ করুন।</p><a href="/downloads/bcs-pdfs/48th-bcs-question-solution-pdf.pdf" download style="x">PDF</a>',
            'meta_description' => '48th BCS question paper with full answers, explanation and free PDF download.',
        ]);

        (require database_path('migrations/2026_12_31_140000_make_bcs_question_pdfs_pro_in_posts.php'))->up();

        $post->refresh();
        $this->assertStringContainsString('<a href="/app/bcs-pdf/48" style="x">', $post->body);
        $this->assertStringContainsString('Pro সদস্যরা ডাউনলোড', $post->body);
        $this->assertStringNotContainsString('বিনামূল্যে', $post->body);
        $this->assertStringContainsString('PDF download (Pro)', $post->meta_description);
    }

    public function test_the_sample_paper_is_free_for_everyone(): void
    {
        $this->get('/api/v1/bcs-pdfs/'.config('bcs_papers.free_pdf'))->assertOk();
    }
}
