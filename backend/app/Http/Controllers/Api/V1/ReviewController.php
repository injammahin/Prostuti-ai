<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** The most reviews shown in the slider. */
    private const LIMIT = 30;

    /**
     * The reviews the admin chose to show on the website, with the average of every star rating.
     * With ?kind=pro: only reviews written by Pro users, plus how many people have Pro right now.
     */
    public function index(Request $request): JsonResponse
    {
        $pro = $request->query('kind') === 'pro';
        $rated = Feedback::query()->whereNotNull('rating')->when($pro, fn ($query) => $query->where('kind', 'pro'));

        $reviews = Feedback::query()
            ->with('user:id,name')
            ->where('featured', true)
            ->whereNotNull('rating')
            ->when($pro, fn ($query) => $query->where('kind', 'pro'))
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Feedback $review): array => [
                'id' => $review->id,
                'name' => $review->display_name ?: $review->user?->name,
                'pro' => $review->kind === 'pro' && $review->user_id !== null,
                'rating' => $review->rating,
                'message' => $review->message,
                'date' => $review->created_at->toDateString(),
            ]);

        return response()->json(['data' => [
            'average' => round((float) (clone $rated)->avg('rating'), 1),
            'count' => (clone $rated)->count(),
            'reviews' => $reviews,
            ...($pro ? ['pro_users' => User::query()->where('is_admin', false)->where('pro_until', '>', now())->count()] : []),
        ]]);
    }
}
