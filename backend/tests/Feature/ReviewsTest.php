<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_reviews_chosen_by_the_admin_are_shown_with_the_average_of_all_ratings(): void
    {
        $student = User::factory()->create(['name' => 'Zisha']);

        Feedback::query()->create(['kind' => 'site', 'rating' => 5, 'message' => 'Very helpful', 'user_id' => $student->id, 'featured' => true]);
        Feedback::query()->create(['kind' => 'exam', 'rating' => 4, 'message' => 'Good guest review', 'featured' => true]);
        Feedback::query()->create(['kind' => 'site', 'rating' => 3, 'message' => 'Not chosen']);
        Feedback::query()->create(['kind' => 'feedback', 'category' => 'praise', 'message' => 'No stars', 'featured' => true]);

        $response = $this->getJson('/api/v1/reviews')->assertOk();

        $response->assertJsonPath('data.average', 4)
            ->assertJsonPath('data.count', 3)
            ->assertJsonCount(2, 'data.reviews')
            ->assertJsonFragment(['name' => 'Zisha', 'rating' => 5, 'message' => 'Very helpful'])
            ->assertJsonFragment(['name' => null, 'rating' => 4])
            ->assertJsonMissing(['message' => 'Not chosen'])
            ->assertJsonMissing(['message' => 'No stars']);

        $this->assertStringNotContainsString('@', $response->getContent());
    }
}
