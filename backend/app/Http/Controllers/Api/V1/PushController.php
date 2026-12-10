<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PageView;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Web push: a browser saves (or updates) its subscription and topics, leaves, and reports a notification opened.
 */
class PushController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'topics' => ['required', 'array', 'min:1'],
            'topics.*' => ['string', Rule::in(array_keys(PushSubscription::TOPICS))],
        ]);

        $user = $request->user('sanctum') ?? $request->user('web');

        PushSubscription::query()->updateOrCreate(['endpoint_hash' => PushSubscription::hashOf($data['endpoint'])], [
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'topics' => array_values(array_unique($data['topics'])),
            'user_id' => $user?->id,
            'device' => PageView::deviceFrom((string) $request->userAgent()),
        ]);

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:1000']]);

        PushSubscription::query()->where('endpoint_hash', PushSubscription::hashOf($data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }

    public function click(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        PushMessage::query()->whereKey($data['id'])->increment('clicks');

        return response()->json(['ok' => true]);
    }
}
