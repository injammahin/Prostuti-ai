<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SupportChat;
use App\Models\User;
use App\Services\SupportChats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Live chat with the admin, for Pro students only. The app polls show() (fast while the chat is open).
 */
class SupportChatController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $this->proStudent($request);
        $chat = SupportChats::currentFor($user);
        if ($chat !== null && $request->boolean('seen')) {
            SupportChats::markRead($chat, byAdmin: false);
        }

        return response()->json($this->state($user, $chat, (int) $request->query('after', 0)));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->proStudent($request);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $open = SupportChat::query()->where('user_id', $user->id)->open()->exists();
        if (! $open && ! SupportChats::online()) {
            return response()->json(['message' => 'অ্যাডমিন এখন অফলাইন। একটু পরে আবার চেষ্টা করুন।'], 422);
        }

        SupportChats::fromStudent($user, $data['body']);

        return response()->json($this->state($user, SupportChats::currentFor($user), (int) $request->input('after', 0)), 201);
    }

    private function proStudent(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->isPro(), 403, 'Live chat is for Pro students.');

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function state(User $user, ?SupportChat $chat, int $after): array
    {
        $busy = $chat?->status === SupportChat::WAITING
            && SupportChat::query()->where('status', SupportChat::ACTIVE)->where('id', '!=', $chat->id)->exists();

        return [
            'online' => SupportChats::online(),
            'chat' => $chat === null ? null : [
                'id' => $chat->id,
                'status' => $chat->status,
                'queue_position' => $chat->queuePosition(),
                'admin_busy' => $busy,
                'closed_at' => $chat->closed_at?->toIso8601String(),
            ],
            'messages' => $chat === null ? [] : $chat->messages()->where('id', '>', $after)->orderBy('id')->limit(200)->get()
                ->map(fn ($message) => $message->toChatArray())->all(),
            // Read ticks of the student's own messages change after they were first sent, so they come in full.
            'read_up_to' => $chat?->messages()->where('from_admin', false)->whereNotNull('read_at')->max('id'),
            'unread' => $chat === null ? 0 : $chat->messages()->where('from_admin', true)->whereNull('read_at')->count(),
        ];
    }
}
