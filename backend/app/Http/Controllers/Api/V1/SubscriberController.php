<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriberController extends Controller
{
    /**
     * Save a guest's email for notices and important updates. Subscribing again turns emails back on.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'exam' => ['nullable', Rule::in(array_keys(Subscriber::EXAMS))],
            'source' => ['nullable', 'string', 'max:255'],
            'website' => ['prohibited'],
        ]);

        Subscriber::query()->updateOrCreate(
            ['email' => mb_strtolower(trim($validated['email']))],
            [
                'exam' => $validated['exam'] ?? null,
                'source' => $validated['source'] ?? null,
                'visitor_id' => str((string) $request->header('X-Visitor-Id'))->limit(36, '')->toString() ?: null,
                'emails_unsubscribed_at' => null,
            ],
        );

        return response()->json(['data' => ['subscribed' => true]], 201);
    }
}
