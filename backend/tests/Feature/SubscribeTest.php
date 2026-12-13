<?php

namespace Tests\Feature;

use App\Jobs\SendEmailCampaign;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_subscribe_and_subscribing_again_turns_emails_back_on(): void
    {
        $this->postJson('/api/v1/subscribe', ['email' => ' Rahim@Example.com ', 'exam' => 'bcs', 'source' => '/notices'])
            ->assertCreated();

        $subscriber = Subscriber::query()->sole();
        $this->assertSame('rahim@example.com', $subscriber->email);
        $this->assertSame('bcs', $subscriber->exam);

        $subscriber->update(['emails_unsubscribed_at' => now()]);
        $this->postJson('/api/v1/subscribe', ['email' => 'rahim@example.com', 'exam' => 'bank'])->assertCreated();

        $this->assertSame(1, Subscriber::query()->count());
        $this->assertNull($subscriber->fresh()->emails_unsubscribed_at);
        $this->assertSame('bank', $subscriber->fresh()->exam);
    }

    public function test_bad_emails_unknown_exams_and_bots_are_refused(): void
    {
        $this->postJson('/api/v1/subscribe', ['email' => 'not-an-email'])->assertUnprocessable();
        $this->postJson('/api/v1/subscribe', ['email' => 'a@example.com', 'exam' => 'nasa'])->assertUnprocessable();
        $this->postJson('/api/v1/subscribe', ['email' => 'b@example.com', 'website' => 'spam'])->assertUnprocessable();

        $this->assertSame(0, Subscriber::query()->count());
    }

    public function test_campaigns_reach_subscribers_who_can_unsubscribe_with_one_click(): void
    {
        Mail::fake();
        $active = Subscriber::factory()->create();
        $gone = Subscriber::factory()->create(['emails_unsubscribed_at' => now()]);
        $campaign = EmailCampaign::query()->create(['subject' => 'Hi {name}', 'heading' => 'New notice', 'body' => 'Read it.', 'recipients' => 2]);

        (new SendEmailCampaign($campaign->id, [$active->id, $gone->id], 'subscribers'))->handle();

        Mail::assertSent(CampaignMail::class, 1);
        Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo($active->email) && $mail->envelope()->subject === 'Hi শিক্ষার্থী');
        $this->assertSame(1, $campaign->fresh()->sent);
        $this->assertSame(1, $campaign->fresh()->skipped);

        $this->get(URL::signedRoute('email.unsubscribe-subscriber', ['subscriber' => $active->id]))->assertOk();
        $this->assertNotNull($active->fresh()->emails_unsubscribed_at);
    }
}
