<?php

use App\Http\Controllers\AdminImpersonationController;
use App\Http\Controllers\NoticePreviewController;
use App\Http\Controllers\NoticeShareImageController;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\CoverImages;
use App\Services\IndexNow;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', function () {
    $path = public_path('robots.txt');
    if (file_exists($path)) {
        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    $site = config('app.frontend_url', 'https://bd3schools.com');
    $txt = "User-agent: *\nAllow: /\nAllow: /blog\nAllow: /blog/*\nAllow: /notices\nAllow: /notices/*\nAllow: /current-affairs\nAllow: /current-affairs/*\nAllow: /age-calculator\nAllow: /live-exams\nAllow: /live-exam/*\nAllow: /bcs-topic-map\nAllow: /exams/*\nAllow: /bcs/*\nAllow: /admission\nAllow: /admission/*\nAllow: /downloads/*\nAllow: /covers/*\nDisallow: /admin\nDisallow: /api/\nDisallow: /app\nDisallow: /app/*\n\nSitemap: {$site}/sitemap.xml\n";

    return response($txt, 200, [
        'Content-Type' => 'text/plain; charset=utf-8',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});

// Only reached when the picture is not a file in the website folder: it is then served from the database.
Route::get('/covers/{path}', fn (string $path) => CoverImages::response($path))
    ->where('path', '[A-Za-z0-9/_-]+\.(jpg|jpeg|webp|png)')
    ->name('covers.show');

// IndexNow checks this file to confirm the site is ours before it accepts the pages we send.
Route::get('/{indexNowKey}.txt', function (string $indexNowKey) {
    abort_unless(IndexNow::enabled() && hash_equals((string) config('services.indexnow.key'), $indexNowKey), 404);

    return response($indexNowKey, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=86400']);
})->where('indexNowKey', '[A-Za-z0-9-]{8,128}')->name('indexnow.key');

Route::get('/admin/notice-preview/{notice}', NoticePreviewController::class)
    ->middleware('throttle:60,1,notice-preview')
    ->name('admin.notice-preview');

Route::get('/admin/login-as/{user}', AdminImpersonationController::class)
    ->middleware(['signed', 'throttle:20,1,login-as'])
    ->name('admin.login-as');

// The link at the bottom of admin emails (GET), and Gmail's one-click unsubscribe button (POST).
Route::match(['get', 'post'], '/email/unsubscribe/{user}', function (User $user) {
    $user->forceFill(['emails_unsubscribed_at' => $user->emails_unsubscribed_at ?? now()])->save();

    return response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unsubscribed</title><body style="font-family:sans-serif;max-width:460px;margin:15vh auto;padding:0 20px;text-align:center;color:#0f172a"><h1 style="font-size:22px">আপনাকে আর ইমেইল পাঠানো হবে না</h1><p style="color:#64748b">You will not get these emails again. <a href="'.e(config('app.frontend_url')).'" style="color:#1b63a8">bd3schools.com</a></p></body>');
})->middleware(['signed', 'throttle:20,1,unsubscribe'])->withoutMiddleware(ValidateCsrfToken::class)->name('email.unsubscribe');

// The same for newsletter subscribers (guests without an account).
Route::match(['get', 'post'], '/email/unsubscribe-subscriber/{subscriber}', function (Subscriber $subscriber) {
    $subscriber->forceFill(['emails_unsubscribed_at' => $subscriber->emails_unsubscribed_at ?? now()])->save();

    return response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unsubscribed</title><body style="font-family:sans-serif;max-width:460px;margin:15vh auto;padding:0 20px;text-align:center;color:#0f172a"><h1 style="font-size:22px">আপনাকে আর ইমেইল পাঠানো হবে না</h1><p style="color:#64748b">You will not get these emails again. <a href="'.e(config('app.frontend_url')).'" style="color:#1b63a8">bd3schools.com</a></p></body>');
})->middleware(['signed', 'throttle:20,1,unsubscribe'])->withoutMiddleware(ValidateCsrfToken::class)->name('email.unsubscribe-subscriber');

Route::middleware('auth')->controller(NoticeShareImageController::class)->group(function () {
    Route::get('/admin/share-images', 'index')->name('share-images.index');
    Route::post('/admin/share-images/{notice}', 'store')->name('share-images.store');
});
