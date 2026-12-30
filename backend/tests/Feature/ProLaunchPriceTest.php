<?php

namespace Tests\Feature;

use App\Services\BkashPayments;
use App\Services\PageShell;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProLaunchPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.bkash.price' => 99, 'services.bkash.regular_price' => 149, 'services.bkash.launch_until' => '2027-01-31']);
    }

    public function test_the_launch_price_holds_until_the_last_day_in_bangladesh_then_rises(): void
    {
        $this->travelTo(Carbon::parse('2027-01-31 23:59', 'Asia/Dhaka'));
        $this->assertSame(99, BkashPayments::price());
        $this->getJson('/api/v1/pro/plan')->assertJson(['price' => 99, 'launch' => ['until' => '2027-01-31', 'regular_price' => 149]]);

        $this->travelTo(Carbon::parse('2027-02-01 00:01', 'Asia/Dhaka'));
        $this->assertSame(149, BkashPayments::price());
        $this->getJson('/api/v1/pro/plan')->assertJson(['price' => 149, 'launch' => null]);
        $this->getJson('/api/v1/settings')->assertJsonPath('pro.price', 149);
    }

    public function test_a_payment_made_during_the_launch_keeps_the_launch_price(): void
    {
        $this->travelTo(Carbon::parse('2027-02-02', 'Asia/Dhaka'));

        $this->assertSame(99, BkashPayments::priceAt(Carbon::parse('2027-01-31 22:00', 'Asia/Dhaka')));
        $this->assertSame(149, BkashPayments::priceAt(now()));
    }

    public function test_blog_pro_boxes_show_the_launch_note_then_the_new_price(): void
    {
        $box = '<div class="pro-box"><p>একবারই ৳৯৯, পুরো ৫২তম বিসিএস</p></div>';

        $this->travelTo(Carbon::parse('2027-01-10', 'Asia/Dhaka'));
        $this->assertStringContainsString('৳৯৯ (লঞ্চ অফার ৩১ জানুয়ারি পর্যন্ত; এরপর ৳১৪৯)', BkashPayments::priceInProBox($box));

        $this->travelTo(Carbon::parse('2027-02-01 09:00', 'Asia/Dhaka'));
        $after = BkashPayments::priceInProBox($box);
        $this->assertStringContainsString('একবারই ৳১৪৯', $after);
        $this->assertStringNotContainsString('লঞ্চ', $after);
    }

    public function test_the_page_cache_is_rebuilt_once_after_the_launch_ends(): void
    {
        $this->travelTo(Carbon::parse('2027-01-31 12:00', 'Asia/Dhaka'));
        $this->artisan('pro:launch-ended')->assertSuccessful();
        $this->assertFalse(PageShell::purgeWasAsked());

        $this->travelTo(Carbon::parse('2027-02-01 00:10', 'Asia/Dhaka'));
        $this->artisan('pro:launch-ended')->expectsOutputToContain('149')->assertSuccessful();
        $this->assertTrue(PageShell::purgeWasAsked());

        $this->artisan('pro:launch-ended')->doesntExpectOutputToContain('149')->assertSuccessful();
        $this->assertFalse(PageShell::purgeWasAsked());
    }
}
