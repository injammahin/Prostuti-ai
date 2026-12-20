<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediaKitTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_kit_shows_the_setup_guide_before_google_is_connected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/media-kit')
            ->assertOk()
            ->assertSee('Connect Google Search Console and Analytics')
            ->assertSee('What the website offers');
    }

    public function test_media_kit_shows_live_google_numbers(): void
    {
        Cache::put('media-kit:google-token', 'token', 600);
        config([
            'services.google.service_account' => json_encode(['client_email' => 'kit@example.iam.gserviceaccount.com', 'private_key' => 'test-key']),
            'services.google.search_console_site' => 'sc-domain:example.com',
            'services.google.analytics_property' => '123456',
        ]);

        Http::fake([
            'www.googleapis.com/webmasters/*' => Http::response(['rows' => [
                ['keys' => ['bcs question'], 'clicks' => 4321, 'impressions' => 98765, 'ctr' => 0.044, 'position' => 2.4],
            ]]),
            'analyticsdata.googleapis.com/*:runRealtimeReport' => Http::response(['rows' => [['metricValues' => [['value' => '37']]]]]),
            'analyticsdata.googleapis.com/*' => Http::response(['rows' => [
                ['dimensionValues' => [['value' => 'mobile']], 'metricValues' => array_fill(0, 6, ['value' => '50'])],
            ]]),
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/media-kit')
            ->assertOk()
            ->assertSee('bcs question')
            ->assertSee('Audience & engagement', false)
            ->assertSee('37')
            ->assertDontSee('Connect Google Search Console and Analytics');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'properties/123456:runReport'));
    }
}
