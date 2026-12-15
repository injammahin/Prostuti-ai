<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageHeadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $shell = tempnam(sys_get_temp_dir(), 'shell');
        file_put_contents($shell, '<html lang="en"><head><title>x</title></head><body><div id="root"></div></body></html>');
        config(['seo.shell' => $shell]);
    }

    public function test_public_pages_may_be_kept_by_the_servers_in_between_but_browsers_ask_again(): void
    {
        $response = $this->get('/contact')->assertOk();

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $response->assertHeader('CDN-Cache-Control', 'public, max-age=300')
            ->assertHeader('X-LiteSpeed-Cache-Control', 'public,max-age=600')
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_the_admin_panel_is_not_offered_to_shared_caches(): void
    {
        $this->get('/admin/login')->assertOk()->assertHeaderMissing('CDN-Cache-Control')->assertHeaderMissing('X-LiteSpeed-Cache-Control');
    }

    public function test_every_page_sends_the_browser_protections(): void
    {
        $this->get('https://bd3schools.com/contact')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        $this->get('http://localhost/contact')->assertHeaderMissing('Strict-Transport-Security');
    }
}
