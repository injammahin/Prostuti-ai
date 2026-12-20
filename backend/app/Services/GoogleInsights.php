<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Live numbers from Google Search Console and Google Analytics 4 for the admin media kit.
 *
 * Signs in with the admin's own Google account (an OAuth client, connected once from the media kit; the
 * refresh token is kept encrypted in private storage), or with a service account key file. No extra package.
 */
class GoogleInsights
{
    private const SCOPES = 'https://www.googleapis.com/auth/webmasters.readonly https://www.googleapis.com/auth/analytics.readonly';

    private const CACHE_MINUTES = 30;

    private const TOKEN_FILE = 'google-media-kit.token';

    public static function hasKey(): bool
    {
        return self::refreshToken() !== null || self::credentials() !== null;
    }

    /** The OAuth client is set in .env, so the admin can connect a Google account. */
    public static function oauthReady(): bool
    {
        return filled(config('services.google.media_kit_client_id')) && filled(config('services.google.media_kit_client_secret'));
    }

    public static function authorizationUrl(string $redirectUri, string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.media_kit_client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    /** Swaps the code Google sent back for a refresh token and keeps it. */
    public static function connect(string $code, string $redirectUri): void
    {
        $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.media_kit_client_id'),
            'client_secret' => config('services.google.media_kit_client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        $refreshToken = $response->json('refresh_token');

        if ($response->failed() || ! $refreshToken) {
            throw new RuntimeException('Google: '.($response->json('error_description') ?? 'no refresh token was returned, remove the app\'s access in your Google account and try again.'));
        }

        Storage::disk('local')->put(self::TOKEN_FILE, Crypt::encryptString((string) $refreshToken));
        Cache::forget('media-kit:google-token');
        self::forget();
    }

    public static function disconnect(): void
    {
        Storage::disk('local')->delete(self::TOKEN_FILE);
        Cache::forget('media-kit:google-token');
        self::forget();
    }

    public static function connectedWithOauth(): bool
    {
        return self::refreshToken() !== null;
    }

    public static function searchConsoleReady(): bool
    {
        return self::hasKey() && filled(config('services.google.search_console_site'));
    }

    public static function analyticsReady(): bool
    {
        return self::hasKey() && filled(config('services.google.analytics_property'));
    }

    /** The service account's e-mail, to add as a user in Search Console and Analytics. */
    public static function serviceAccountEmail(): ?string
    {
        return self::credentials()['client_email'] ?? null;
    }

    public static function forget(): void
    {
        foreach ([7, 28, 90] as $days) {
            Cache::forget("media-kit:gsc-v2:{$days}");
            Cache::forget("media-kit:gsc-v2:{$days}:".md5('/study-abroad'));
            Cache::forget("media-kit:ga-v2:{$days}");
        }
        Cache::forget('media-kit:realtime');
    }

    /**
     * Search Console for the last $days days, with the period before for comparison.
     *
     * @return array{totals?: array<string, float>, previous?: array<string, float>, daily?: list<array{date: string, clicks: float, impressions: float, ctr: float, position: float}>, queries?: list<array<string, mixed>>, pages?: list<array<string, mixed>>, countries?: list<array<string, mixed>>, devices?: list<array<string, mixed>>, error?: string}|null
     */
    public static function searchConsole(int $days, ?string $pageContains = null): ?array
    {
        if (! self::searchConsoleReady()) {
            return null;
        }

        $key = "media-kit:gsc-v2:{$days}".($pageContains ? ':'.md5($pageContains) : '');

        return self::remember($key, function () use ($days, $pageContains): array {
            // Search Console data arrives about two days late.
            $end = now()->subDays(2);
            $start = $end->copy()->subDays($days - 1);
            $previousEnd = $start->copy()->subDay();
            $previousStart = $previousEnd->copy()->subDays($days - 1);

            $query = fn (array $dimensions, int $limit = 10, $from = null, $to = null): array => self::gscQuery([
                'startDate' => ($from ?? $start)->toDateString(),
                'endDate' => ($to ?? $end)->toDateString(),
                'dimensions' => $dimensions,
                'rowLimit' => $limit,
                'dataState' => 'all',
            ] + ($pageContains ? ['dimensionFilterGroups' => [['filters' => [['dimension' => 'page', 'operator' => 'contains', 'expression' => $pageContains]]]]] : []));

            $totals = fn (array $rows): array => [
                'clicks' => (float) ($rows[0]['clicks'] ?? 0),
                'impressions' => (float) ($rows[0]['impressions'] ?? 0),
                'ctr' => round(($rows[0]['ctr'] ?? 0) * 100, 2),
                'position' => round((float) ($rows[0]['position'] ?? 0), 1),
            ];

            $rows = fn (array $dimensions, int $limit = 10): array => array_map(fn (array $row): array => [
                'key' => $row['keys'][0] ?? '',
                'clicks' => (int) $row['clicks'],
                'impressions' => (int) $row['impressions'],
                'ctr' => round($row['ctr'] * 100, 1),
                'position' => round($row['position'], 1),
            ], $query($dimensions, $limit));

            return [
                'totals' => $totals($query([], 1)),
                'previous' => $totals($query([], 1, $previousStart, $previousEnd)),
                'daily' => array_map(fn (array $row): array => [
                    'date' => $row['keys'][0],
                    'clicks' => (float) $row['clicks'],
                    'impressions' => (float) $row['impressions'],
                    'ctr' => round($row['ctr'] * 100, 2),
                    'position' => round((float) $row['position'], 1),
                ], $query(['date'], $days)),
                'queries' => $rows(['query'], 12),
                'pages' => $rows(['page'], 10),
                'countries' => $rows(['country'], 6),
                'devices' => $rows(['device'], 3),
            ];
        });
    }

    /**
     * Google Analytics 4 for the last $days days, with the period before for comparison.
     *
     * @return array{totals?: array<string, float>, previous?: array<string, float>, daily?: list<array{date: string, users: float, views: float, sessions: float}>, pages?: list<array<string, mixed>>, channels?: list<array<string, mixed>>, countries?: list<array<string, mixed>>, cities?: list<array<string, mixed>>, devices?: list<array<string, mixed>>, error?: string}|null
     */
    public static function analytics(int $days): ?array
    {
        if (! self::analyticsReady()) {
            return null;
        }

        return self::remember("media-kit:ga-v2:{$days}", function () use ($days): array {
            $current = ['startDate' => ($days - 1).'daysAgo', 'endDate' => 'today'];
            $previous = ['startDate' => ($days * 2 - 1).'daysAgo', 'endDate' => $days.'daysAgo'];
            $metrics = ['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'engagementRate', 'averageSessionDuration'];

            $totals = self::gaReport([
                'dateRanges' => [$current, $previous],
                'metrics' => array_map(fn (string $name): array => ['name' => $name], $metrics),
            ]);

            $byRange = [];
            foreach ($totals['rows'] ?? [] as $row) {
                $range = $row['dimensionValues'][0]['value'] ?? 'date_range_0';
                $byRange[$range] = array_combine($metrics, array_map(fn (array $value): float => (float) $value['value'], $row['metricValues']));
            }
            $empty = array_fill_keys($metrics, 0.0);

            $list = function (string $dimension, string $metric, int $limit) use ($current): array {
                $report = self::gaReport([
                    'dateRanges' => [$current],
                    'dimensions' => [['name' => $dimension]],
                    'metrics' => [['name' => $metric]],
                    'orderBys' => [['metric' => ['metricName' => $metric], 'desc' => true]],
                    'limit' => $limit,
                ]);

                return array_map(fn (array $row): array => [
                    'key' => $row['dimensionValues'][0]['value'],
                    'value' => (int) $row['metricValues'][0]['value'],
                ], $report['rows'] ?? []);
            };

            $daily = self::gaReport([
                'dateRanges' => [$current],
                'dimensions' => [['name' => 'date']],
                'metrics' => [['name' => 'activeUsers'], ['name' => 'screenPageViews'], ['name' => 'sessions']],
                'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
                'limit' => $days,
            ]);

            return [
                'totals' => $byRange['date_range_0'] ?? $empty,
                'previous' => $byRange['date_range_1'] ?? $empty,
                'daily' => array_map(fn (array $row): array => [
                    'date' => preg_replace('/^(\d{4})(\d{2})(\d{2})$/', '$1-$2-$3', $row['dimensionValues'][0]['value']),
                    'users' => (float) $row['metricValues'][0]['value'],
                    'views' => (float) $row['metricValues'][1]['value'],
                    'sessions' => (float) ($row['metricValues'][2]['value'] ?? 0),
                ], $daily['rows'] ?? []),
                'pages' => $list('pagePath', 'screenPageViews', 10),
                'channels' => $list('sessionDefaultChannelGroup', 'sessions', 6),
                'countries' => $list('country', 'activeUsers', 6),
                'cities' => $list('city', 'activeUsers', 6),
                'devices' => $list('deviceCategory', 'activeUsers', 3),
            ];
        });
    }

    /** People on the website right now (GA4 realtime, last 30 minutes). */
    public static function realtimeUsers(): ?int
    {
        if (! self::analyticsReady()) {
            return null;
        }

        try {
            return Cache::remember('media-kit:realtime', 60, function (): int {
                $report = self::gaPost(':runRealtimeReport', ['metrics' => [['name' => 'activeUsers']]]);

                return (int) ($report['rows'][0]['metricValues'][0]['value'] ?? 0);
            });
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  callable(): array<string, mixed>  $load
     * @return array<string, mixed>
     */
    private static function remember(string $key, callable $load): array
    {
        try {
            return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), $load);
        } catch (Throwable $exception) {
            return ['error' => $exception->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<array<string, mixed>>
     */
    private static function gscQuery(array $body): array
    {
        $site = rawurlencode((string) config('services.google.search_console_site'));
        $response = Http::withToken(self::token())->timeout(30)
            ->post("https://www.googleapis.com/webmasters/v3/sites/{$site}/searchAnalytics/query", $body);

        if ($response->failed()) {
            throw new RuntimeException('Search Console: '.($response->json('error.message') ?? $response->status()));
        }

        return $response->json('rows') ?? [];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private static function gaReport(array $body): array
    {
        return self::gaPost(':runReport', $body);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private static function gaPost(string $method, array $body): array
    {
        $property = preg_replace('/\D/', '', (string) config('services.google.analytics_property'));
        $response = Http::withToken(self::token())->timeout(30)
            ->post("https://analyticsdata.googleapis.com/v1beta/properties/{$property}{$method}", $body);

        if ($response->failed()) {
            throw new RuntimeException('Analytics: '.($response->json('error.message') ?? $response->status()));
        }

        return $response->json() ?? [];
    }

    /** An OAuth access token for the service account, kept for 50 minutes. */
    private static function token(): string
    {
        return Cache::remember('media-kit:google-token', now()->addMinutes(50), function (): string {
            if ($refreshToken = self::refreshToken()) {
                $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.media_kit_client_id'),
                    'client_secret' => config('services.google.media_kit_client_secret'),
                    'refresh_token' => $refreshToken,
                    'grant_type' => 'refresh_token',
                ]);

                if ($response->failed()) {
                    throw new RuntimeException('Google sign-in: '.($response->json('error_description') ?? $response->status()).'. Connect Google again.');
                }

                return (string) $response->json('access_token');
            }

            $credentials = self::credentials() ?? throw new RuntimeException('Google service account key is missing.');
            $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
            $now = time();
            $unsigned = $encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode((string) json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::SCOPES,
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            if (! openssl_sign($unsigned, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Google service account key could not sign in.');
            }

            $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$encode($signature),
            ]);

            if ($response->failed()) {
                throw new RuntimeException('Google sign-in: '.($response->json('error_description') ?? $response->status()));
            }

            return (string) $response->json('access_token');
        });
    }

    private static function refreshToken(): ?string
    {
        try {
            return Storage::disk('local')->exists(self::TOKEN_FILE)
                ? Crypt::decryptString(Storage::disk('local')->get(self::TOKEN_FILE))
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The service account key: a path to the JSON file, or the JSON itself.
     *
     * @return array{client_email: string, private_key: string}|null
     */
    private static function credentials(): ?array
    {
        $value = trim((string) config('services.google.service_account'));

        if ($value === '') {
            return null;
        }

        if (! str_starts_with($value, '{')) {
            $path = str_starts_with($value, '/') || preg_match('/^[A-Za-z]:/', $value) ? $value : base_path($value);
            $value = is_file($path) ? (string) file_get_contents($path) : '';
        }

        $json = json_decode($value, true);

        return is_array($json) && isset($json['client_email'], $json['private_key']) ? $json : null;
    }
}
