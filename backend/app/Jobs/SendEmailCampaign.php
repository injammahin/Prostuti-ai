<?php

namespace App\Jobs;

use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a campaign to its students one by one, counting what went out. The server has no queue worker, so the
 * admin action runs it right after the page has answered (dispatch()->afterResponse()).
 */
class SendEmailCampaign implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userIds  students, or newsletter subscribers when the audience is "subscribers"
     */
    public function __construct(public int $campaignId, public array $userIds, public string $audience = 'users') {}

    public function handle(): void
    {
        $campaign = EmailCampaign::query()->find($this->campaignId);

        if (! $campaign) {
            return;
        }

        @set_time_limit(0);

        $model = $this->audience === 'subscribers' ? Subscriber::class : User::class;

        $model::query()->whereKey($this->userIds)->orderBy('id')->chunkById(100, function ($users) use ($campaign): void {
            foreach ($users as $user) {
                if ($user->emails_unsubscribed_at || blank($user->email)) {
                    $campaign->increment('skipped');

                    continue;
                }

                try {
                    Mail::to($user->email)->send(new CampaignMail($campaign, $user));
                    $campaign->increment('sent');
                } catch (\Throwable $e) {
                    $campaign->increment('failed');
                    Log::warning('Campaign email failed', ['campaign' => $campaign->id, $this->audience => $user->id, 'error' => $e->getMessage()]);
                }
            }
        });

        $campaign->forceFill(['finished_at' => now()])->save();
    }
}
