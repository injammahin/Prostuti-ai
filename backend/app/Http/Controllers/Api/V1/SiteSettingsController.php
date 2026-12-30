<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\BkashPayments;
use Illuminate\Http\JsonResponse;

class SiteSettingsController extends Controller
{
    /**
     * Public website settings (announcement bar, feature popup, daily goal).
     */
    public function show(): JsonResponse
    {
        $settings = Setting::values();

        return response()->json([
            'announcement' => Setting::announcement(),
            'feature_popup' => Setting::featurePopup(),
            'daily_goal' => (int) $settings['daily_goal'],
            'review_prompt' => $settings['review_prompt_enabled'] ? (int) $settings['review_prompt_round'] : null,
            'pro' => ['price' => BkashPayments::price(), 'days' => BkashPayments::days(), 'until' => BkashPayments::until()?->timezone('Asia/Dhaka')->toDateString()],
            'push_key' => config('services.webpush.private_key') ? config('services.webpush.public_key') : null,
        ]);
    }
}
