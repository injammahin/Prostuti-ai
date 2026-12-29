<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns away scrapers, scripts and SEO crawlers that are of no use to the site, before any work is done for them.
 * Search engines (Google, Bing and others) and link previews are not on the list.
 */
class BlockBadBots
{
    /** Lower-case parts of user-agent strings that are refused. */
    private const BLOCKED = [
        'headlesschrome', 'python-requests', 'python-urllib', 'python-httpx', 'aiohttp', 'curl/', 'wget/',
        'scrapy', 'go-http-client', 'java/', 'okhttp', 'phantomjs', 'puppeteer', 'playwright', 'selenium',
        'apache-httpclient', 'axios/', 'node-fetch', 'undici', 'libwww-perl',
        'semrushbot', 'ahrefsbot', 'mj12bot', 'dotbot', 'petalbot', 'bytespider', 'dataforseobot', 'blexbot',
    ];

    /** Always answered, so search engines and IndexNow can read them and the host can check the site is up. */
    /** api/v1/bkash-sms: the admin's phone forwards bKash SMS (often as okhttp); its secret token guards it. */
    private const ALWAYS_OPEN = ['robots.txt', 'sitemap.xml', 'sitemap-*.xml', 'up', '*.txt', 'api/v1/bkash-sms'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is(...self::ALWAYS_OPEN) && self::isBad($request->userAgent())) {
            return response('Forbidden', 403, ['Content-Type' => 'text/plain']);
        }

        return $next($request);
    }

    public static function isBad(?string $userAgent): bool
    {
        $userAgent = strtolower(trim((string) $userAgent));

        if ($userAgent === '') {
            return true;
        }

        foreach (self::BLOCKED as $part) {
            if (str_contains($userAgent, $part)) {
                return true;
            }
        }

        return false;
    }
}
