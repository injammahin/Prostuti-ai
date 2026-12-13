<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function sendFeedback(array $body): TestResponse
    {
        return $this->withHeaders(['Origin' => config('app.url'), 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0 Safari/537.36'])->postJson('/api/v1/feedback', $body);
    }

    public function test_a_guest_can_send_a_site_review(): void
    {
        $this->sendFeedback(['kind' => 'site', 'rating' => 5, 'message' => 'খুব ভালো', 'device' => 'mobile', 'path' => '/notices'])->assertNoContent();

        $this->assertDatabaseHas('feedback', ['kind' => 'site', 'rating' => 5, 'message' => 'খুব ভালো', 'user_id' => null, 'status' => 'new']);
    }

    public function test_each_kind_needs_its_own_answer(): void
    {
        $this->sendFeedback(['kind' => 'site'])->assertJsonValidationErrors('rating');
        $this->sendFeedback(['kind' => 'site', 'rating' => 4])->assertJsonValidationErrors('message');
        $this->sendFeedback(['kind' => 'exam', 'rating' => 2, 'message' => 'ok'])->assertJsonValidationErrors('message');
        $this->sendFeedback(['kind' => 'page'])->assertJsonValidationErrors('helpful');
        $this->sendFeedback(['kind' => 'feedback'])->assertJsonValidationErrors(['category', 'message']);
        $this->sendFeedback(['kind' => 'exam', 'rating' => 6])->assertJsonValidationErrors('rating');
    }

    public function test_bots_filling_the_hidden_field_are_refused(): void
    {
        $this->sendFeedback(['kind' => 'page', 'helpful' => true, 'website' => 'spam'])->assertJsonValidationErrors('website');

        $this->assertSame(0, Feedback::query()->count());
    }

    public function test_the_popup_is_announced_only_while_the_admin_asks_for_reviews(): void
    {
        $this->getJson('/api/v1/settings')->assertJsonPath('review_prompt', null);

        Setting::put(['review_prompt_enabled' => true, 'review_prompt_round' => 3]);

        $this->getJson('/api/v1/settings')->assertJsonPath('review_prompt', 3);
    }
}
