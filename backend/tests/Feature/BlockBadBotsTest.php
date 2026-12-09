<?php

namespace Tests\Feature;

use Tests\TestCase;

class BlockBadBotsTest extends TestCase
{
    public function test_scrapers_and_seo_crawlers_are_turned_away_but_search_engines_and_people_are_not(): void
    {
        foreach (['python-requests/2.32.3', 'curl/8.5.0', 'Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36', ''] as $userAgent) {
            $this->get('/api/v1/nothing', ['User-Agent' => $userAgent])->assertForbidden();
        }

        foreach (['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)', 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36'] as $userAgent) {
            $this->get('/api/v1/nothing', ['User-Agent' => $userAgent])->assertNotFound();
        }
    }

    public function test_robots_txt_and_the_health_check_stay_open_to_everyone(): void
    {
        $this->get('/robots.txt', ['User-Agent' => 'curl/8.5.0'])->assertOk();
        $this->get('/up', ['User-Agent' => ''])->assertOk();
    }
}
