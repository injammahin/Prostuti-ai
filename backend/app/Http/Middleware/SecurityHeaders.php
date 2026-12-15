<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser protections for every page. There is no content security policy on purpose: Google's ads and sign-in load
 * from addresses that change, and a wrong rule would switch them off.
 */
class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        // Popups stay connected: "Continue with Google" answers through one.
        'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
        // The viva simulator uses the microphone.
        'Permissions-Policy' => 'camera=(), geolocation=(), microphone=(self)',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
