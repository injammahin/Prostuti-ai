<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CurrentAffair;
use App\Services\CurrentAffairPages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Weekly current affairs for the job and university portals: the list of weeks and the questions of one week.
 */
class CurrentAffairController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $weeks = CurrentAffairPages::weeks();
        $chosen = $request->string('week')->toString();
        $week = $weeks->firstWhere('week', $chosen) ?? $weeks->first();

        return response()->json([
            'weeks' => $weeks->map(fn (array $w): array => [...$w, 'updated' => $w['updated']?->toIso8601String()])->values(),
            'week' => $week['week'] ?? null,
            'items' => $week
                ? CurrentAffairPages::itemsOf($week['week'])->map(fn ($items) => $items->map(fn (CurrentAffair $item): array => $item->toWebsite())->values())
                : ['national' => [], 'international' => []],
        ]);
    }
}
