<?php

namespace Tests\Feature;

use App\Mail\ProExpiredMail;
use App\Mail\ProExpiringMail;
use App\Mail\ProReceiptMail;
use App\Models\BkashSms;
use App\Models\ProPayment;
use App\Models\User;
use App\Services\BkashPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SMS = 'You have received Tk 49.00 from 01712345678. Fee Tk 0.00. Balance Tk 1,234.50. TrxID CLK7X2ABCD at 29/12/2026 10:30';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.bkash.sms_token' => 'secret-token', 'services.bkash.price' => 49, 'services.bkash.days' => 30, 'services.bkash.until' => null]);
    }

    private function forward(string $text, string $token = 'secret-token'): TestResponse
    {
        return $this->postJson('/api/v1/bkash-sms?token='.$token, ['text' => $text]);
    }

    public function test_the_sms_is_read_and_the_balance_is_dropped(): void
    {
        $parsed = BkashPayments::parse(self::SMS);

        $this->assertSame(49.0, $parsed['amount']);
        $this->assertSame('01712345678', $parsed['sender']);
        $this->assertSame('CLK7X2ABCD', $parsed['trx_id']);
        $this->assertStringNotContainsString('1,234', $parsed['text']);
        $this->assertNull(BkashPayments::parse('Your bKash OTP is 123456'));
    }

    public function test_claim_after_the_sms_turns_pro_on_at_once(): void
    {
        $user = User::factory()->create();
        $this->forward(self::SMS)->assertOk();

        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'clk7x2abcd', 'sender' => '+8801712-345678'])
            ->assertCreated()
            ->assertJson(['status' => 'approved', 'is_pro' => true]);

        $this->assertTrue($user->refresh()->isPro());
        $this->assertTrue($user->pro_until->between(now()->addDays(29), now()->addDays(31)));
        $this->assertSame('49.00', ProPayment::query()->sole()->amount);
    }

    public function test_sms_after_the_claim_turns_pro_on(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'CLK7X2ABCD'])->assertJson(['status' => 'pending']);
        $this->assertFalse($user->refresh()->isPro());

        $this->forward(self::SMS)->assertOk();

        $this->assertTrue($user->refresh()->isPro());
    }

    public function test_a_trx_id_works_only_once(): void
    {
        $this->forward(self::SMS);
        $this->actingAs(User::factory()->create())->postJson('/api/v1/pro/payments', ['trx_id' => 'CLK7X2ABCD'])->assertCreated();

        $other = User::factory()->create();
        $this->actingAs($other)->postJson('/api/v1/pro/payments', ['trx_id' => 'CLK7X2ABCD'])->assertStatus(422);
        $this->assertFalse($other->refresh()->isPro());
    }

    public function test_too_little_money_or_another_sender_waits_for_the_admin(): void
    {
        $this->forward(str_replace('Tk 49.00', 'Tk 40.00', self::SMS));
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'CLK7X2ABCD'])->assertJson(['status' => 'pending']);
        $this->assertFalse($user->refresh()->isPro());

        $this->forward(str_replace('CLK7X2ABCD', 'ZZZ9Y8XWVU', self::SMS));
        $second = User::factory()->create();
        $this->actingAs($second)->postJson('/api/v1/pro/payments', ['trx_id' => 'ZZZ9Y8XWVU', 'sender' => '01999999999'])->assertJson(['status' => 'pending']);
        $this->assertFalse($second->refresh()->isPro());
    }

    public function test_the_webhook_needs_the_token_and_ignores_other_messages(): void
    {
        $this->forward(self::SMS, 'wrong')->assertNotFound();
        $this->forward('Your bKash OTP is 123456')->assertOk()->assertSee('ignored');
        $this->assertSame(0, BkashSms::query()->count());

        $this->forward(self::SMS);
        $this->forward(self::SMS);
        $this->assertSame(1, BkashSms::query()->count());
    }

    public function test_renewing_adds_to_the_days_left(): void
    {
        $user = User::factory()->create(['pro_until' => now()->addDays(10)]);
        app(BkashPayments::class)->approve(ProPayment::factory()->create(['user_id' => $user->id]));

        $this->assertTrue($user->refresh()->pro_until->between(now()->addDays(39), now()->addDays(41)));
    }

    public function test_the_pro_page_shows_price_and_status(): void
    {
        config(['services.bkash.number' => '01811111111']);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/pro')->assertOk()->assertJson(['price' => 49, 'days' => 30, 'number' => '01811111111', 'is_pro' => false]);
        $this->getJson('/api/v1/me')->assertJsonPath('data.is_pro', false);
    }

    public function test_the_admin_payments_page_and_user_form_open(): void
    {
        ProPayment::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/pro-payments')->assertOk()->assertSee('Pro payments');
        $this->actingAs($admin)->get('/admin/users/'.User::factory()->create()->id.'/edit')->assertOk()->assertSee('Pro until');
    }

    public function test_the_admin_can_revoke_a_payment_and_see_the_sms_log(): void
    {
        $user = User::factory()->create(['pro_until' => now()->addDays(10)]);
        $payment = ProPayment::factory()->create(['user_id' => $user->id]);
        $payments = app(BkashPayments::class);
        $payments->approve($payment);
        $payments->revoke($payment->refresh());

        $this->assertSame('rejected', $payment->refresh()->status);
        $this->assertTrue($user->refresh()->pro_until->between(now()->addDays(9), now()->addDays(11)));

        $this->forward(self::SMS);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/bkash-sms')->assertOk()->assertSee('CLK7X2ABCD');
        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }

    public function test_approval_sends_the_invoice_email(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->forward(self::SMS);
        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'CLK7X2ABCD'])->assertCreated();

        Mail::assertSent(ProReceiptMail::class, fn (ProReceiptMail $mail): bool => $mail->hasTo($user->email));
        $html = (new ProReceiptMail(ProPayment::query()->first()))->render();
        $this->assertStringContainsString('INVOICE', $html);
        $this->assertStringContainsString('CLK7X2ABCD', $html);
        $this->assertStringContainsString('৳49.00', $html);
        $this->assertStringContainsString('bd3schools@gmail.com', $html);
        $this->assertTrue((new ProReceiptMail(ProPayment::query()->first()))->hasReplyTo('bd3schools@gmail.com'));
    }

    public function test_reminder_and_ended_emails_go_out_once(): void
    {
        Mail::fake();
        $soon = User::factory()->create(['pro_until' => now()->addDays(2)]);
        $ended = User::factory()->create(['pro_until' => now()->subDay()]);
        User::factory()->create(['pro_until' => now()->addDays(20)]);

        $this->artisan('pro:send-reminders')->assertSuccessful();
        $this->artisan('pro:send-reminders')->assertSuccessful();

        Mail::assertSent(ProExpiringMail::class, 1);
        Mail::assertSent(ProExpiringMail::class, fn ($mail): bool => $mail->hasTo($soon->email));
        Mail::assertSent(ProExpiredMail::class, 1);
        Mail::assertSent(ProExpiredMail::class, fn ($mail): bool => $mail->hasTo($ended->email));
        $this->assertStringContainsString('৩ দিন', (new ProExpiringMail($soon->refresh()))->render());
    }

    public function test_sending_your_own_trx_id_again_says_it_was_already_sent(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'CLK7X2ABCD'])->assertCreated();

        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'clk7x2abcd'])
            ->assertOk()
            ->assertJson(['status' => 'pending', 'already' => true]);
        $this->assertSame(1, ProPayment::query()->count());
    }

    public function test_a_trx_id_that_is_too_long_or_short_is_refused(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => '01978675507WRWRWRE'])->assertStatus(422);
        $this->actingAs($user)->postJson('/api/v1/pro/payments', ['trx_id' => 'ABC12'])->assertStatus(422);
        $this->assertSame(0, ProPayment::query()->count());
    }

    public function test_an_android_sms_forwarder_is_not_blocked_as_a_bot(): void
    {
        $this->withHeader('User-Agent', 'okhttp/4.12.0')
            ->postJson('/api/v1/bkash-sms?token=secret-token', ['text' => self::SMS])
            ->assertOk()
            ->assertSee('ok');
    }
}
