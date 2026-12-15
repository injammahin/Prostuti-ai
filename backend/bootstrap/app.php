<?php

use App\Http\Controllers\PublicPageController;
use App\Http\Middleware\BlockBadBots;
use App\Http\Middleware\FastApiResponses;
use App\Http\Middleware\PageCache;
use App\Http\Middleware\SecurityHeaders;
use App\Services\PageShell;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::group([], __DIR__.'/../routes/public.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The live site runs behind the host's proxy (LiteSpeed); trust it so each
        // visitor's real IP is used for rate limits and logs instead of the proxy's.
        $middleware->trustProxies(at: '*');
        // The sign-in page is part of the website; API requests get a 401 instead of a redirect.
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*') ? null : '/login');
        $middleware->api(append: FastApiResponses::class);
        // Scrapers and SEO crawlers get a 403 before any work is done (Cloudflare's backup).
        $middleware->prepend(BlockBadBots::class);
        $middleware->append([PageCache::class, SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A missing address anywhere on the website gets the website's own 404 page instead of Laravel's plain one.
        $exceptions->render(function (NotFoundHttpException $e, Request $request): ?Response {
            if (! $request->isMethod('GET') || $request->expectsJson() || $request->is(...PublicPageController::OTHER_PATHS) || PageShell::path() === null) {
                return null;
            }

            try {
                return PublicPageController::notFoundPage();
            } catch (Throwable) {
                return null;
            }
        });
    })->create();
