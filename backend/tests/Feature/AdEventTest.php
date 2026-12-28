<?php

namespace Tests\Feature;

use App\Models\AdEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_banner_click_is_recorded(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0', 'Origin' => config('app.frontend_url') ?: config('app.url')])
            ->postJson('/api/v1/ad-event', ['kind' => 'click', 'campaign' => 'nexolio', 'visitor_id' => 'abc-123', 'path' => '/notices'])
            ->assertNoContent();

        $this->assertDatabaseHas('ad_events', ['kind' => 'click', 'campaign' => 'nexolio', 'path' => '/notices', 'device' => 'desktop']);
    }

    public function test_an_unknown_campaign_is_rejected(): void
    {
        $this->postJson('/api/v1/ad-event', ['kind' => 'click', 'campaign' => 'other', 'visitor_id' => 'x', 'path' => '/'])
            ->assertUnprocessable();

        $this->assertSame(0, AdEvent::query()->count());
    }
}
