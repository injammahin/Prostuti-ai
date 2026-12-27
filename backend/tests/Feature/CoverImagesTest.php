<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\CoverImages;
use App\Services\CurrentAffairPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoverImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_stored_cover_is_served_from_the_database_at_its_usual_address(): void
    {
        Post::factory()->create(['cover_image' => CurrentAffairPages::COVER]);

        $this->assertSame(1, CoverImages::storeFromRepository());

        $response = $this->get(CurrentAffairPages::COVER)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->assertSame(file_get_contents(base_path('../frontend/public'.CurrentAffairPages::COVER)), $response->getContent());
    }

    public function test_an_unknown_cover_is_not_found(): void
    {
        $this->get('/covers/blog/no-such-cover.jpg')->assertNotFound();
    }
}
