<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogProBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pro_box_keeps_its_frame_and_its_inside_is_still_cleaned(): void
    {
        $post = Post::factory()->create([
            'body' => '<h2>A</h2><p>Text</p><div class="pro-box"><h3>Get Pro</h3><p>Hook<script>alert(1)</script></p><div class="pro-cta"><a href="/app/pro">Pro নিন</a><a href="/app/bcs-target">Free</a></div></div><h2>B</h2>',
        ]);

        $html = $post->renderedBody();

        $this->assertStringContainsString('<div class="pro-box"><h3>Get Pro</h3>', $html);
        $this->assertStringContainsString('<div class="pro-cta"><a href="/app/pro">Pro নিন</a><a href="/app/bcs-target">Free</a></div></div>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('PRO-BOX', $html);
    }
}
