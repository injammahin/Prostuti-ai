<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_pro_users_can_review_pro(): void
    {
        $body = ['kind' => 'pro', 'rating' => 5, 'message' => 'Pro model tests helped a lot.'];

        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/feedback', $body)->assertForbidden();

        $pro = User::factory()->create(['pro_until' => now()->addDays(10)]);
        $this->actingAs($pro, 'sanctum')
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0 Mobile Safari/537.36', 'Origin' => config('app.url')])
            ->postJson('/api/v1/feedback', $body)->assertNoContent();
        $this->assertDatabaseHas('feedback', ['kind' => 'pro', 'user_id' => $pro->id, 'featured' => false]);
    }

    public function test_pro_reviews_list_shows_only_approved_pro_reviews_and_real_count(): void
    {
        $pro = User::factory()->create(['pro_until' => now()->addDays(10)]);
        User::factory()->create(['pro_until' => now()->subDay()]);
        Feedback::query()->create(['kind' => 'pro', 'rating' => 5, 'message' => 'Shown review', 'user_id' => $pro->id, 'featured' => true]);
        Feedback::query()->create(['kind' => 'pro', 'rating' => 4, 'message' => 'Not approved yet', 'featured' => false]);
        Feedback::query()->create(['kind' => 'site', 'rating' => 5, 'message' => 'Site review', 'featured' => true]);

        $this->getJson('/api/v1/reviews?kind=pro')
            ->assertOk()
            ->assertJsonCount(1, 'data.reviews')
            ->assertJsonPath('data.reviews.0.message', 'Shown review')
            ->assertJsonPath('data.pro_users', 1)
            ->assertJsonPath('data.count', 2);
    }
}
