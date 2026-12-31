<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Remembers on the account that a one-time popup was shown, so it never comes back on any device.
 */
class PromptController extends Controller
{
    private const COLUMNS = [
        'site-review' => 'site_review_asked_at',
        'pro-review' => 'pro_review_asked_at',
    ];

    public function seen(Request $request, string $prompt): Response
    {
        abort_unless(isset(self::COLUMNS[$prompt]), 404);
        $user = $request->user();
        $column = self::COLUMNS[$prompt];
        if ($user->{$column} === null) {
            $user->forceFill([$column => now()])->save();
        }

        return response()->noContent();
    }
}
