<?php

namespace App\Jobs;

use App\Models\PushMessage;
use App\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends one push message to every browser following its topics, 200 at a time. Browsers that have unsubscribed or
 * expired are removed; automatic messages skip browsers that already got their daily limit.
 */
class SendPushMessage implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $messageId) {}

    public function handle(): void
    {
        $message = PushMessage::query()->find($this->messageId);
        $vapid = config('services.webpush');

        if (! $message || $message->sent_at || blank($vapid['public_key'] ?? null) || blank($vapid['private_key'] ?? null)) {
            return;
        }

        @set_time_limit(0);
        $message->forceFill(['sent_at' => now()])->save();

        $webPush = new WebPush(['VAPID' => [
            'subject' => $vapid['subject'],
            'publicKey' => $vapid['public_key'],
            'privateKey' => $vapid['private_key'],
        ]], ['TTL' => 86400, 'urgency' => 'normal']);
        $webPush->setReuseVAPIDHeaders(true);
        $payload = (string) json_encode($message->payload(), JSON_UNESCAPED_UNICODE);

        PushSubscription::query()->following($message->topics)->chunkById(200, function ($subscriptions) use ($webPush, $payload, $message): void {
            $byEndpoint = [];

            foreach ($subscriptions as $subscription) {
                if ($message->automatic && $subscription->reachedDailyLimit()) {
                    continue;
                }

                $byEndpoint[$subscription->endpoint] = $subscription;
                $webPush->queueNotification(new Subscription($subscription->endpoint, $subscription->public_key, $subscription->auth_token, $subscription->content_encoding), $payload);
            }

            [$sent, $failed] = [0, 0];

            foreach ($webPush->flush() as $report) {
                $subscription = $byEndpoint[$report->getEndpoint()] ?? null;

                if ($report->isSuccess()) {
                    $sent++;
                    $subscription?->countSent();

                    continue;
                }

                $failed++;

                if ($report->isSubscriptionExpired()) {
                    $subscription?->delete();
                } else {
                    Log::info('Push failed: '.$report->getReason());
                }
            }

            $message->increment('sent', $sent);
            $message->increment('failed', $failed);
        });
    }
}
