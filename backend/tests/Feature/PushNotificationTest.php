<?php

namespace Tests\Feature;

use App\Jobs\SendPushMessage;
use App\Models\Notice;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/abc123';

    public function test_a_browser_can_subscribe_change_topics_and_unsubscribe(): void
    {
        $body = ['endpoint' => self::ENDPOINT, 'keys' => ['p256dh' => 'public-key', 'auth' => 'auth-token'], 'topics' => ['bcs', 'results']];

        $this->postJson('/api/v1/push/subscribe', $body)->assertOk();
        $this->postJson('/api/v1/push/subscribe', [...$body, 'topics' => ['bank']])->assertOk();

        $this->assertSame(1, PushSubscription::query()->count());
        $this->assertSame(['bank'], PushSubscription::query()->first()->topics);

        $this->postJson('/api/v1/push/subscribe', [...$body, 'topics' => ['casino']])->assertUnprocessable();

        $this->postJson('/api/v1/push/unsubscribe', ['endpoint' => self::ENDPOINT])->assertOk();
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_publishing_a_notice_notifies_its_followers_once(): void
    {
        Bus::fake();

        $notice = Notice::factory()->create(['is_published' => false, 'category' => 'bank', 'type' => 'result', 'published_on' => today()]);
        $this->assertSame(0, PushMessage::query()->count());

        $notice->update(['is_published' => true]);
        $notice->update(['is_published' => false]);
        $notice->update(['is_published' => true]);

        $message = PushMessage::query()->sole();
        $this->assertSame(['bank', 'results'], $message->topics);
        $this->assertSame("/notices/{$notice->slug}", $message->url);
        Bus::assertDispatchedTimes(SendPushMessage::class, 1);
    }

    public function test_messages_reach_only_followers_of_their_topics(): void
    {
        $bcs = PushSubscription::query()->create(['endpoint_hash' => 'a', 'endpoint' => 'https://a', 'public_key' => 'k', 'auth_token' => 't', 'topics' => ['bcs']]);
        PushSubscription::query()->create(['endpoint_hash' => 'b', 'endpoint' => 'https://b', 'public_key' => 'k', 'auth_token' => 't', 'topics' => ['bank']]);

        $this->assertEquals([$bcs->id], PushSubscription::query()->following(['bcs', 'live'])->pluck('id')->all());
        $this->assertSame(2, PushSubscription::query()->following(['all'])->count());

        $bcs->forceFill(['sent_on' => today(), 'sent_that_day' => PushSubscription::DAILY_LIMIT])->save();
        $this->assertTrue($bcs->refresh()->reachedDailyLimit());
    }
}
