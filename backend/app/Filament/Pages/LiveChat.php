<?php

namespace App\Filament\Pages;

use App\Models\SupportChat;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\SupportChats;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Live support chat with Pro students: the queue, the conversation, accept / close, starting a chat and the online switch.
 * The page polls every 3 seconds and rings when someone new is waiting or writes.
 */
class LiveChat extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Live chat';

    protected static ?string $title = 'Live chat';

    protected ?string $subheading = 'Pro students write here. Accept the next one in the queue, help, then close the chat.';

    protected string $view = 'filament.pages.live-chat';

    public ?int $chatId = null;

    public string $userSearch = '';

    /** Waiting chats + unread student messages at the last check, to ring when it grows. */
    public int $signal = 0;

    public static function getNavigationBadge(): ?string
    {
        $waiting = SupportChat::query()->where('status', SupportChat::WAITING)->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pro students waiting';
    }

    public function mount(): void
    {
        $this->signal = $this->currentSignal();
        $this->chatId = SupportChat::query()->where('status', SupportChat::ACTIVE)->latest('last_message_at')->value('id');
    }

    /** Called by the 3-second poll: rings when a new student is waiting or a student wrote. */
    public function tick(): void
    {
        $signal = $this->currentSignal();
        if ($signal > $this->signal) {
            $this->dispatch('support-chat-ping');
        }
        $this->signal = $signal;
    }

    public function select(int $id): void
    {
        $this->chatId = $id;
    }

    public function accept(?int $id = null): void
    {
        $chat = SupportChat::query()->find($id ?? $this->chatId);
        if ($chat !== null) {
            SupportChats::accept($chat);
            $this->chatId = $chat->id;
        }
    }

    /** Accepts the first student in the queue. */
    public function acceptNext(): void
    {
        $this->accept(SupportChat::query()->where('status', SupportChat::WAITING)->orderBy('id')->value('id'));
    }

    public function send(string $body): void
    {
        $body = trim($body);
        $chat = SupportChat::query()->find($this->chatId);
        if ($body === '' || $chat === null) {
            return;
        }
        SupportChats::fromAdmin($chat->isOpen() ? $chat : $chat->user, mb_substr($body, 0, 2000), auth()->id());
        $this->chatId = SupportChats::currentFor($chat->user)?->id ?? $chat->id;
    }

    public function close(): void
    {
        $chat = SupportChat::query()->find($this->chatId);
        if ($chat !== null) {
            SupportChats::close($chat);
            Notification::make()->title('Chat closed')->success()->send();
        }
    }

    public function toggleOnline(): void
    {
        SupportChats::setOnline(! SupportChats::online());
    }

    /** Opens the student's chat, or an empty one the admin's first message starts. */
    public function startWith(int $userId): void
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            return;
        }
        $chat = SupportChat::query()->where('user_id', $user->id)->open()->latest('id')->first()
            ?? SupportChat::query()->create(['user_id' => $user->id, 'status' => SupportChat::ACTIVE, 'started_by_admin' => true, 'accepted_at' => now()]);
        $this->chatId = $chat->id;
        $this->userSearch = '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $chat = $this->chatId ? SupportChat::query()->with('user')->find($this->chatId) : null;
        if ($chat !== null) {
            SupportChats::markRead($chat, byAdmin: true);
        }

        $waiting = $this->chats(SupportChat::query()->where('status', SupportChat::WAITING)->orderBy('id'));

        return [
            'online' => SupportChats::online(),
            'waiting' => $waiting,
            'active' => $this->chats(SupportChat::query()->where('status', SupportChat::ACTIVE)->orderByDesc('last_message_at')),
            'closed' => $this->chats(SupportChat::query()->where('status', SupportChat::CLOSED)->latest('closed_at')->limit(15)),
            'chat' => $chat,
            'queuePosition' => $chat?->queuePosition(),
            'messages' => $chat === null ? collect() : $chat->messages()->latest('id')->limit(300)->get()->reverse()->values(),
            'searchResults' => $this->searchResults(),
        ];
    }

    private function currentSignal(): int
    {
        return SupportChat::query()->where('status', SupportChat::WAITING)->count()
            + SupportMessage::query()->where('from_admin', false)->whereNull('read_at')->count();
    }

    /**
     * @param  Builder<SupportChat>  $query
     * @return Collection<int, SupportChat>
     */
    private function chats($query): Collection
    {
        return $query->with('user:id,name,email,pro_until')
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('from_admin', false)->whereNull('read_at')])
            ->addSelect(['last_body' => SupportMessage::query()->select('body')->whereColumn('support_chat_id', 'support_chats.id')->latest('id')->limit(1)])
            ->limit(50)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function searchResults(): Collection
    {
        $term = trim($this->userSearch);
        if (mb_strlen($term) < 2) {
            return collect();
        }

        return User::query()
            ->where('pro_until', '>', now())
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
            ->limit(6)
            ->get(['id', 'name', 'email', 'pro_until']);
    }
}
