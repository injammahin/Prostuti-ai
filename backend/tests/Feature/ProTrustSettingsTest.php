<?php

namespace Tests\Feature;

use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Models\Feedback;
use App\Models\ProPayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProTrustSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_settings_give_the_exam_dates_and_the_pro_count_threshold(): void
    {
        Setting::put(['exam_apply_until' => '2027-01-31', 'exam_prelim_date' => '2027-03-26', 'pro_users_min' => 5]);

        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('exam.apply_until', '2027-01-31')
            ->assertJsonPath('exam.prelim', '2027-03-26')
            ->assertJsonPath('exam.approx', true)
            ->assertJsonPath('pro.min_users', 5);

        Setting::put(['exam_countdown_enabled' => false]);
        $this->getJson('/api/v1/settings')->assertJsonPath('exam', null);
    }

    public function test_the_admin_adds_a_review_from_a_paying_student(): void
    {
        $student = User::factory()->create(['name' => 'Shahrin']);
        ProPayment::factory()->create(['user_id' => $student->id, 'status' => 'approved']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListFeedback::class)
            ->callAction('addProReview', ['user_id' => $student->id, 'rating' => 5, 'message' => 'খুব কাজের নোট', 'source' => 'WhatsApp', 'featured' => true])
            ->assertHasNoActionErrors();

        $review = Feedback::query()->sole();
        $this->assertSame(['pro', $student->id, 5, true], [$review->kind, $review->user_id, $review->rating, $review->featured]);

        $this->getJson('/api/v1/reviews?kind=pro')->assertJsonPath('data.reviews.0.name', 'Shahrin');
    }
}
