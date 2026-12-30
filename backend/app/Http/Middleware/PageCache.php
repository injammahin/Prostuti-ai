<?php

namespace App\Http\Middleware;

use App\Services\PageShell;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells LiteSpeed (the live host's web server) to forget its cached public pages whenever content changed during
 * this request, e.g. an admin saved a notice. The pages themselves ask to be cached in PublicPageController::respond.
 */
class PageCache
{
    /** The tag every cached public page carries. */
    public const TAG = 'public';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (PageShell::$changed || PageShell::purgeWasAsked()) {
            $response->headers->set('X-LiteSpeed-Purge', 'tag='.self::TAG);
        }

        return $response;
    }
}
