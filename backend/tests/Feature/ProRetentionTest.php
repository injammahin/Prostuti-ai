<?php

namespace Tests\Feature;

use App\Filament\Resources\ProPayments\Pages\ListProPayments;
use App\Mail\ProUnfinishedMail;
use App\Mail\WeeklyReportMail;
use App\Models\ProPayment;
use App\Models\SessionAnswer;
use App\Models\User;
use App\Services\WeeklyReports;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ProRetentionTest extends TestCase
{
    use RefreshDatabase;

    private function paidPro(int $daysAgo): User
    {
        $user = User::factory()->create(['pro_until' => now()->addYear()]);
        ProPayment::query()->forceCreate(['user_id' => $user->id, 'trx_id' => 'T'.$user->id.'X', 'amount' => 99, 'status' => 'approved', 'days' => 30, 'approved_at' => now()->subDays($daysAgo)]);

        return $user;
    }

    public function test_the_pro_review_is_asked_once_after_three_days_and_never_again(): void
    {
        $this->assertFalse($this->paidPro(1)->proReviewDue());

        $user = $this->paidPro(4);
        $this->actingAs($user)->getJson('/api/v1/me')->assertJsonPath('data.pro_review_due', true);

        // Shown once: closing it is enough to end it for good.
        $this->actingAs($user)->postJson('/api/v1/me/prompts/pro-review')->assertNoContent();
        $this->actingAs($user)->getJson('/api/v1/me')->assertJsonPath('data.pro_review_due', false);
        $this->actingAs($user)->postJson('/api/v1/me/prompts/unknown')->assertNotFound();
    }

    public function test_a_written_review_ends_both_review_popups(): void
    {
        $user = $this->paidPro(5);
        $this->actingAs($user)->withHeaders(['Origin' => config('app.url'), 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0 Safari/537.36'])->postJson('/api/v1/feedback', ['kind' => 'pro', 'rating' => 5, 'message' => 'Very helpful notes', 'display_name' => 'Pro সদস্য'])->assertNoContent();

        $user->refresh();
        $this->assertFalse($user->proReviewDue());
        $this->assertTrue($user->siteReviewDone());
        $this->assertDatabaseHas('feedback', ['user_id' => $user->id, 'display_name' => 'Pro সদস্য']);
    }

    public function test_the_site_review_popup_is_remembered_on_the_account(): void
    {
        $other = User::factory()->create();
        $this->assertFalse($other->siteReviewDone());
        $this->actingAs($other)->postJson('/api/v1/me/prompts/site-review')->assertNoContent();
        $this->assertTrue($other->refresh()->siteReviewDone());
    }

    public function test_weekly_reports_go_once_to_pro_students_who_practised(): void
    {
        Mail::fake();
        $active = $this->paidPro(10);
        SessionAnswer::factory()->count(4)->create(['user_id' => $active->id]);
        $this->paidPro(10); // never practised: no report
        $unsubscribed = $this->paidPro(10);
        $unsubscribed->forceFill(['emails_unsubscribed_at' => now()])->save();
        SessionAnswer::factory()->create(['user_id' => $unsubscribed->id]);

        $this->artisan('pro:weekly-reports')->assertSuccessful();
        $this->artisan('pro:weekly-reports')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(WeeklyReportMail::class, fn (WeeklyReportMail $mail) => $mail->hasTo($active->email) && $mail->report['answered'] === 4);
        $html = (new WeeklyReportMail($active, $mail = WeeklyReports::for($active)))->render();
        $this->assertStringContainsString('আগামী সপ্তাহের পরিকল্পনা', $html);
    }

    public function test_the_unfinished_pro_email_shows_the_deadline_and_what_pro_includes(): void
    {
        config(['services.bkash.price' => 99, 'services.bkash.regular_price' => 149, 'services.bkash.launch_until' => now('Asia/Dhaka')->addDays(10)->toDateString()]);
        $html = (new ProUnfinishedMail(User::factory()->create()))->render();

        $this->assertStringContainsString('লঞ্চ অফার', $html);
        $this->assertStringContainsString('Pro-তে যা পাবেন', $html);
    }

    public function test_the_admin_can_correct_a_payment_and_its_money_counts(): void
    {
        $user = User::factory()->create();
        $payment = ProPayment::query()->forceCreate(['user_id' => $user->id, 'trx_id' => '01978675507', 'status' => 'pending', 'days' => 30]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListProPayments::class)
            ->callAction(TestAction::make('approve')->table($payment), ['amount' => 99])
            ->assertHasNoFormErrors();
        $this->assertSame('99.00', (string) $payment->fresh()->amount);
        $this->assertSame('approved', $payment->fresh()->status);

        Livewire::test(ListProPayments::class)
            ->callAction(TestAction::make('edit')->table($payment), ['trx_id' => 'DLX123ABC', 'amount' => 100, 'sender' => '01978675507', 'note' => 'Checked in bKash'])
            ->assertHasNoFormErrors();
        $this->assertSame('DLX123ABC', $payment->fresh()->trx_id);
        $this->assertSame('100.00', (string) $payment->fresh()->amount);
    }
}
