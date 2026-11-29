<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ShareLink;
use Illuminate\Http\JsonResponse;

class ShareLinkController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $link = ShareLink::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $link->increment('clicks');

        return response()->json([
            'data' => [
                'slug' => $link->slug,
                'title' => $link->title,
                'description' => $link->description,
                'exam_slug' => $link->exam_slug,
                'target_path' => $link->target_path,
                'require_login' => $link->require_login,
            ],
        ]);
    }
}
