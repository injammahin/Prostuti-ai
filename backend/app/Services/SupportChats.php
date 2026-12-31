<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SupportChat;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Live chat between Pro students and the admin: the online switch, the queue and sending messages from either side.
 */
class SupportChats
{
    public static function online(): bool
    {
        return (bool) Setting::get('support_chat_online');
    }

    public static function setOnline(bool $online): void
    {
        Setting::putQuietly(['support_chat_online' => $online]);
    }

    /** The student's open chat, or else their latest closed one from the last day (so they still see how it ended). */
    public static function currentFor(User $user): ?SupportChat
    {
        return SupportChat::query()->where('user_id', $user->id)->open()->latest('id')->first()
            ?? SupportChat::query()->where('user_id', $user->id)->where('closed_at', '>=', now()->subDay())->latest('id')->first();
    }

    /** A message from the student: it goes into their open chat, or starts a new one at the end of the queue. */
    public static function fromStudent(User $user, string $body): SupportMessage
    {
        return DB::transaction(function () use ($user, $body): SupportMessage {
            $chat = SupportChat::query()->where('user_id', $user->id)->open()->latest('id')->lockForUpdate()->first()
                ?? SupportChat::query()->create(['user_id' => $user->id, 'status' => SupportChat::WAITING]);

            return self::add($chat, $body, false, $user->id);
        });
    }

    /** A message from the admin: into the student's open chat (accepting it), or a new chat the admin starts. */
    public static function fromAdmin(SupportChat|User $target, string $body, ?int $adminId): SupportMessage
    {
        return DB::transaction(function () use ($target, $body, $adminId): SupportMessage {
            $chat = $target instanceof SupportChat ? $target : (
                SupportChat::query()->where('user_id', $target->id)->open()->latest('id')->first()
                ?? SupportChat::query()->create(['user_id' => $target->id, 'status' => SupportChat::ACTIVE, 'started_by_admin' => true, 'accepted_at' => now()])
            );
            if ($chat->status !== SupportChat::ACTIVE) {
                $chat->forceFill(['status' => SupportChat::ACTIVE, 'accepted_at' => now(), 'closed_at' => null]);
            }

            return self::add($chat, $body, true, $adminId);
        });
    }

    public static function accept(SupportChat $chat): void
    {
        if ($chat->status === SupportChat::WAITING) {
            $chat->forceFill(['status' => SupportChat::ACTIVE, 'accepted_at' => now()])->save();
        }
    }

    public static function close(SupportChat $chat): void
    {
        if ($chat->isOpen()) {
            $chat->forceFill(['status' => SupportChat::CLOSED, 'closed_at' => now()])->save();
        }
    }

    /** The other side's messages in a chat are marked read. */
    public static function markRead(SupportChat $chat, bool $byAdmin): void
    {
        $chat->messages()->where('from_admin', ! $byAdmin)->whereNull('read_at')->update(['read_at' => now()]);
    }

    private static function add(SupportChat $chat, string $body, bool $fromAdmin, ?int $senderId): SupportMessage
    {
        $chat->forceFill(['last_message_at' => now()])->save();

        return $chat->messages()->create(['from_admin' => $fromAdmin, 'sender_id' => $senderId, 'body' => trim($body)]);
    }
}
