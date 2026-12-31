<?php

namespace Tests\Feature;

use App\Filament\Pages\LiveChat;
use App\Models\SupportChat;
use App\Models\User;
use App\Services\SupportChats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use RefreshDatabase;

    private function pro(): User
    {
        return User::factory()->create(['pro_until' => now()->addMonth()]);
    }

    public function test_free_students_cannot_use_live_chat(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/support-chat')->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson('/api/v1/support-chat', ['body' => 'hi'])->assertForbidden();
    }

    public function test_pro_students_queue_up_and_see_their_place(): void
    {
        $first = $this->pro();
        $second = $this->pro();

        $this->actingAs($first)->postJson('/api/v1/support-chat', ['body' => 'Help please'])
            ->assertCreated()->assertJsonPath('chat.status', 'waiting')->assertJsonPath('chat.queue_position', 1)
            ->assertJsonPath('messages.0.body', 'Help please')->assertJsonPath('messages.0.from_admin', false);

        SupportChats::accept(SupportChat::query()->where('user_id', $first->id)->firstOrFail());

        $this->actingAs($second)->postJson('/api/v1/support-chat', ['body' => 'Me too'])
            ->assertJsonPath('chat.queue_position', 1)->assertJsonPath('chat.admin_busy', true);
        $this->actingAs($first)->postJson('/api/v1/support-chat', ['body' => 'Thanks'])
            ->assertJsonPath('chat.status', 'active')->assertJsonCount(2, 'messages');
    }

    public function test_admin_replies_are_seen_and_read_by_the_student(): void
    {
        $student = $this->pro();
        $admin = User::factory()->admin()->create();
        SupportChats::fromStudent($student, 'Question');
        $chat = SupportChat::query()->firstOrFail();

        SupportChats::fromAdmin($chat, 'Answer', $admin->id);
        $this->assertSame('active', $chat->fresh()->status);

        $this->actingAs($student)->getJson('/api/v1/support-chat?after=1')
            ->assertJsonPath('unread', 1)->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.from_admin', true);
        $this->actingAs($student)->getJson('/api/v1/support-chat?seen=1')->assertJsonPath('unread', 0);
    }

    public function test_offline_admin_blocks_new_chats_but_not_open_ones(): void
    {
        $student = $this->pro();
        SupportChats::fromStudent($student, 'Before');
        SupportChats::setOnline(false);

        $this->actingAs($student)->postJson('/api/v1/support-chat', ['body' => 'Still here'])->assertCreated();
        $this->actingAs($this->pro())->postJson('/api/v1/support-chat', ['body' => 'New'])->assertUnprocessable();
        $this->actingAs($student)->getJson('/api/v1/support-chat')->assertJsonPath('online', false);
    }

    public function test_admin_page_accepts_replies_and_closes(): void
    {
        $student = $this->pro();
        SupportChats::fromStudent($student, 'Hello admin');
        $this->actingAs(User::factory()->admin()->create());

        $this->get(LiveChat::getUrl())->assertOk()->assertSee('Hello admin')->assertSee($student->name);

        $chat = SupportChat::query()->firstOrFail();
        Livewire::test(LiveChat::class)
            ->call('acceptNext')->assertSet('chatId', $chat->id)
            ->call('send', 'How can I help?')->assertSee('How can I help?')
            ->call('close');

        $this->assertSame('closed', $chat->fresh()->status);
        $this->assertSame(2, $chat->messages()->count());

        Livewire::test(LiveChat::class)->call('toggleOnline');
        $this->assertFalse(SupportChats::online());
    }
}
