<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    /** The most reviews shown in the slider. */
    private const LIMIT = 30;

    /**
     * The reviews the admin chose to show on the website, with the average of every star rating.
     */
    public function index(): JsonResponse
    {
        $rated = Feedback::query()->whereIn('kind', ['site', 'exam'])->whereNotNull('rating');

        $reviews = Feedback::query()
            ->with('user:id,name')
            ->where('featured', true)
            ->whereNotNull('rating')
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Feedback $review): array => [
                'id' => $review->id,
                'name' => $review->user?->name,
                'rating' => $review->rating,
                'message' => $review->message,
                'date' => $review->created_at->toDateString(),
            ]);

        return response()->json(['data' => [
            'average' => round((float) (clone $rated)->avg('rating'), 1),
            'count' => (clone $rated)->count(),
            'reviews' => $reviews,
        ]]);
    }
}
