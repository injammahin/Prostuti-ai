<?php

namespace App\Http\Controllers;

use App\Filament\Pages\MediaKit;
use App\Services\GoogleInsights;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lets the admin connect their Google account once, so the media kit can read Search Console and Analytics.
 */
class GoogleMediaKitController extends Controller
{
    public function connect(Request $request): RedirectResponse
    {
        abort_unless(GoogleInsights::oauthReady(), 404);

        $state = Str::random(40);
        $request->session()->put('media-kit-google-state', $state);

        return redirect()->away(GoogleInsights::authorizationUrl(route('filament.admin.google.callback'), $state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = $request->session()->pull('media-kit-google-state');

        try {
            abort_if(! $expected || ! hash_equals($expected, (string) $request->query('state')), 403);

            if ($request->filled('error')) {
                throw new \RuntimeException((string) $request->query('error'));
            }

            GoogleInsights::connect((string) $request->query('code'), route('filament.admin.google.callback'));
            Notification::make()->title('Google connected')->success()->send();
        } catch (Throwable $exception) {
            Notification::make()->title('Google could not be connected')->body($exception->getMessage())->danger()->send();
        }

        return redirect(MediaKit::getUrl());
    }
}
