<?php

namespace Tests\Feature;

use App\Mail\ProUnfinishedMail;
use App\Models\ProEvent;
use App\Models\ProPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProGuestFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_see_the_price_and_bkash_number(): void
    {
        config(['services.bkash.number' => '01700000000', 'mail.support_whatsapp' => '8801700000000']);

        $this->getJson('/api/v1/pro/plan')
            ->assertOk()
            ->assertJsonPath('number', '01700000000')
            ->assertJsonPath('whatsapp', '8801700000000')
            ->assertJsonPath('price', (int) config('services.bkash.price'));
    }

    public function test_students_who_opened_the_pro_page_without_paying_get_one_email(): void
    {
        Mail::fake();
        $waiting = User::factory()->create();
        $paid = User::factory()->create();
        $recent = User::factory()->create();
        ProPayment::factory()->create(['user_id' => $paid->id]);
        foreach ([$waiting, $paid] as $user) {
            ProEvent::factory()->create(['user_id' => $user->id, 'event' => 'pro_page_view', 'created_at' => now()->subHours(3)]);
        }
        ProEvent::factory()->create(['user_id' => $recent->id, 'event' => 'pro_page_view', 'created_at' => now()->subMinutes(10)]);

        $this->artisan('pro:send-nudges')->assertSuccessful();
        $this->artisan('pro:send-nudges')->assertSuccessful();

        Mail::assertSent(ProUnfinishedMail::class, 1);
        Mail::assertSent(ProUnfinishedMail::class, fn (ProUnfinishedMail $mail): bool => $mail->user->is($waiting));
        $this->assertNotNull($waiting->fresh()->pro_nudge_sent_at);

        config(['mail.support_whatsapp' => '8801700000000']);
        $html = (new ProUnfinishedMail($waiting))->render();
        $this->assertStringContainsString('https://wa.me/8801700000000', $html);
        $this->assertStringContainsString('৫ মিনিটের মধ্যে', $html);
    }
}
