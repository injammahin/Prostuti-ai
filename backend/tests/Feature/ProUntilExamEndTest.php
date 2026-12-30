<?php

namespace Tests\Feature;

use App\Mail\ProUnfinishedMail;
use App\Models\ProPayment;
use App\Models\User;
use App\Services\BkashPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProUntilExamEndTest extends TestCase
{
    use RefreshDatabase;

    private string $end;

    protected function setUp(): void
    {
        parent::setUp();
        $this->end = now()->addYear()->toDateString();
        config(['services.bkash.price' => 99, 'services.bkash.until' => $this->end]);
    }

    public function test_one_payment_gives_pro_until_the_exam_ends(): void
    {
        $user = User::factory()->create();
        app(BkashPayments::class)->approve(ProPayment::factory()->create(['user_id' => $user->id]));

        $this->assertSame($this->end, $user->refresh()->pro_until->timezone('Asia/Dhaka')->toDateString());
        $this->actingAs($user)->getJson('/api/v1/pro')->assertJson(['price' => 99, 'until' => $this->end, 'is_pro' => true]);
        $this->getJson('/api/v1/pro/plan')->assertJson(['price' => 99, 'until' => $this->end]);
    }

    public function test_a_revoke_gives_back_the_days_the_student_had(): void
    {
        $user = User::factory()->create(['pro_until' => now()->addDays(10)]);
        $payment = ProPayment::factory()->create(['user_id' => $user->id]);
        $payments = app(BkashPayments::class);
        $payments->approve($payment);
        $payments->revoke($payment->refresh());

        $this->assertTrue($user->refresh()->pro_until->between(now()->addDays(9), now()->addDays(11)));
    }

    public function test_the_student_who_already_paid_gets_pro_until_the_exam_ends(): void
    {
        $paid = User::factory()->create(['pro_until' => now()->addDays(20)]);
        ProPayment::factory()->create(['user_id' => $paid->id, 'status' => 'approved']);
        $other = User::factory()->create();

        $migration = require database_path('migrations/2026_12_30_080000_pro_99_until_52nd_bcs_end.php');
        $migration->up();

        $this->assertSame($this->end, $paid->refresh()->pro_until->timezone('Asia/Dhaka')->toDateString());
        $this->assertNull($other->refresh()->pro_until);
    }

    public function test_the_second_migration_upgrades_even_without_the_end_date_in_config(): void
    {
        config(['services.bkash.until' => null]);
        $paid = User::factory()->create(['pro_until' => now()->addDays(20)]);
        ProPayment::factory()->create(['user_id' => $paid->id, 'status' => 'approved']);

        (require database_path('migrations/2026_12_31_010000_give_paid_students_pro_until_52nd_bcs_end.php'))->up();

        $this->assertSame('2027-12-31', $paid->refresh()->pro_until->timezone('Asia/Dhaka')->toDateString());
    }

    public function test_the_unfinished_email_names_the_whole_exam(): void
    {
        $html = (new ProUnfinishedMail(User::factory()->create()))->render();

        $this->assertStringContainsString('৳99', $html);
        $this->assertStringContainsString('৫২তম বিসিএস শেষ পর্যন্ত', $html);
    }
}
