<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells Bing, Yandex and the other IndexNow search engines that pages were added, changed or removed, so they crawl them soon.
 * Does nothing until INDEXNOW_KEY is set.
 */
class IndexNow
{
    /** IndexNow takes at most this many addresses in one request. */
    public const BATCH = 10000;

    /** @var array<string, true> addresses waiting to be sent when the request ends */
    private static array $waiting = [];

    /** The application whose end sends them. */
    private static ?object $application = null;

    public static function enabled(): bool
    {
        return filled(config('services.indexnow.key'));
    }

    /**
     * Sends the pages once the current request or command has finished, all in one request, so saving in the admin panel stays fast.
     *
     * @param  iterable<string>  $paths  site paths such as /notices/x, or full addresses
     */
    public static function later(iterable $paths): void
    {
        if (! self::enabled()) {
            return;
        }

        if (self::$waiting === [] || self::$application !== app()) {
            self::$waiting = [];
            self::$application = app();
            app()->terminating(function (): void {
                $urls = array_keys(self::$waiting);
                self::$waiting = [];

                if ($urls !== []) {
                    self::submit($urls);
                }
            });
        }

        foreach ($paths as $path) {
            self::$waiting[PublicPage::absolute($path)] = true;
        }
    }

    /**
     * @param  iterable<string>  $urls  site paths or full addresses; other sites' addresses are left out
     */
    public static function submit(iterable $urls): bool
    {
        $key = (string) config('services.indexnow.key');
        $site = (string) config('seo.site');
        $host = (string) parse_url($site, PHP_URL_HOST);

        $urls = collect($urls)
            ->map(fn (string $url): string => PublicPage::absolute($url))
            ->filter(fn (string $url): bool => parse_url($url, PHP_URL_HOST) === $host)
            ->unique()
            ->values();

        if ($key === '' || $host === '' || $urls->isEmpty()) {
            return false;
        }

        $sent = true;

        foreach ($urls->chunk(self::BATCH) as $batch) {
            try {
                $response = Http::timeout(15)->acceptJson()->post((string) config('services.indexnow.endpoint'), [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => "{$site}/{$key}.txt",
                    'urlList' => $batch->values()->all(),
                ]);

                if (! in_array($response->status(), [200, 202], true)) {
                    $sent = false;
                    Log::warning('IndexNow refused the addresses', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);
                }
            } catch (Throwable $e) {
                $sent = false;
                Log::warning('IndexNow could not be reached: '.$e->getMessage());
            }
        }

        return $sent;
    }
}
