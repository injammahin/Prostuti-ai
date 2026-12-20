<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleInsights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('Total clicks')
            ->assertSee('Active users')
            ->assertSee('Audience & engagement', false)
            ->assertSee('37')
            ->assertDontSee('Connect Google Search Console and Analytics');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'properties/123456:runReport'));
    }

    public function test_admin_connects_google_with_oauth(): void
    {
        Storage::fake('local');
        config([
            'services.google.media_kit_client_id' => 'client-id',
            'services.google.media_kit_client_secret' => 'client-secret',
            'services.google.search_console_site' => 'sc-domain:example.com',
        ]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::sequence()
                ->push(['refresh_token' => 'refresh-1', 'access_token' => 'a'])
                ->push(['access_token' => 'access-2']),
            'www.googleapis.com/webmasters/*' => Http::response(['rows' => [['keys' => ['primary question'], 'clicks' => 5, 'impressions' => 50, 'ctr' => 0.1, 'position' => 4]]]),
        ]);
        $admin = User::factory()->admin()->create();

        $redirect = $this->actingAs($admin)->get('/admin/google/connect')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $redirect);
        parse_str((string) parse_url($redirect, PHP_URL_QUERY), $query);
        $this->assertSame('offline', $query['access_type']);

        $this->actingAs($admin)->get('/admin/google/callback?code=abc&state='.$query['state'])->assertRedirect('/admin/media-kit');
        $this->assertTrue(GoogleInsights::connectedWithOauth());

        $this->actingAs($admin)->get('/admin/media-kit')->assertOk()->assertSee('primary question');
        Http::assertSent(fn ($request): bool => ($request['grant_type'] ?? null) === 'refresh_token' && $request['refresh_token'] === 'refresh-1');
    }

    public function test_google_callback_rejects_a_wrong_state(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['media-kit-google-state' => 'right'])
            ->get('/admin/google/callback?code=abc&state=wrong')
            ->assertRedirect('/admin/media-kit');

        $this->assertFalse(GoogleInsights::connectedWithOauth());
    }
}
