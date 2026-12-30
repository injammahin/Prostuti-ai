<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ProEvent;
use App\Models\ProPayment;
use App\Services\BkashPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Pro by bKash: the price and the number to pay, the student's claims, and the SMS forwarded from the admin's phone.
 */
class ProController extends Controller
{
    public function __construct(private BkashPayments $payments) {}

    /**
     * Price and bKash number for everyone, so a visitor can see how to pay before making an account.
     */
    public function plan(): JsonResponse
    {
        return response()->json([
            'price' => BkashPayments::price(),
            'days' => BkashPayments::days(),
            'until' => BkashPayments::until()?->timezone('Asia/Dhaka')->toDateString(),
            'launch' => BkashPayments::launch(),
            'number' => config('services.bkash.number'),
            ...self::help(),
        ]);
    }

    /**
     * @return array{whatsapp: ?string, video: ?string}
     */
    private static function help(): array
    {
        return ['whatsapp' => config('mail.support_whatsapp') ?: null, 'video' => config('services.bkash.video') ?: null];
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'price' => BkashPayments::price(),
            'days' => BkashPayments::days(),
            'until' => BkashPayments::until()?->timezone('Asia/Dhaka')->toDateString(),
            'launch' => BkashPayments::launch(),
            'number' => config('services.bkash.number'),
            ...self::help(),
            'is_pro' => $user->isPro(),
            'pro_until' => $user->pro_until,
            'payments' => $user->hasMany(ProPayment::class)->latest()->limit(10)->get()
                ->map(fn (ProPayment $payment): array => [
                    'id' => $payment->id,
                    'trx_id' => $payment->trx_id,
                    'status' => $payment->status,
                    'amount' => $payment->amount,
                    'created_at' => $payment->created_at,
                    'approved_at' => $payment->approved_at,
                ]),
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'trx_id' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! preg_match('/^[A-Z0-9]{8,12}$/', BkashPayments::normalizeTrxId((string) $value))) {
                    $fail('TrxID ঠিক নেই। bKash-এর মেসেজে থাকা ৮–১২ অক্ষরের TrxID লিখুন।');
                }
            }],
            'sender' => ['nullable', 'string', 'max:20'],
        ]);

        $mine = ProPayment::query()
            ->where('trx_id', BkashPayments::normalizeTrxId($data['trx_id']))
            ->where('user_id', $request->user()->id)
            ->first();
        if ($mine !== null) {
            return response()->json(['status' => $mine->status, 'already' => true, 'is_pro' => $request->user()->isPro()]);
        }

        $payment = $this->payments->claim($request->user(), $data['trx_id'], $data['sender'] ?? null);
        if ($payment === null) {
            return response()->json(['message' => 'এই TrxID আগেই জমা দেওয়া হয়েছে।'], 422);
        }

        return response()->json([
            'status' => $payment->status,
            'is_pro' => $request->user()->refresh()->isPro(),
        ], 201);
    }

    /**
     * Called by the admin's phone (iPhone Shortcut or Android SMS forwarder) with the SMS text.
     */
    public function sms(Request $request): Response
    {
        $token = (string) config('services.bkash.sms_token');
        abort_if($token === '' || ! hash_equals($token, (string) $request->query('token', $request->input('token'))), 404);

        $text = (string) ($request->input('text') ?? $request->input('message') ?? $request->getContent());
        $sms = $this->payments->recordSms(mb_substr($text, 0, 2000));

        return response($sms ? 'ok' : 'ignored');
    }

    /**
     * Log one thing a visitor did around Pro (popup, "Get Pro" clicks, locked pages) for the admin's activity log.
     */
    public function event(Request $request): JsonResponse
    {
        $data = $request->validate([
            'event' => ['required', 'string', 'regex:/^[a-z0-9_]{2,40}$/'],
            'meta' => ['nullable', 'array', 'max:10'],
            'path' => ['nullable', 'string', 'max:255'],
        ]);

        $meta = collect($data['meta'] ?? [])
            ->filter(fn ($value, $key): bool => is_string($key) && is_scalar($value))
            ->map(fn ($value): string => mb_substr((string) $value, 0, 120))
            ->all();

        ProEvent::query()->create([
            'user_id' => $request->user('sanctum')?->id,
            'visitor_id' => mb_substr((string) $request->header('X-Visitor-Id'), 0, 64) ?: null,
            'event' => $data['event'],
            'place' => isset($meta['place']) ? mb_substr($meta['place'], 0, 60) : null,
            'meta' => $meta ?: null,
            'path' => $data['path'] ?? null,
            'device' => preg_match('/Mobile|Android|iPhone|iPad/i', (string) $request->userAgent()) ? 'mobile' : 'desktop',
        ]);

        return response()->json(['ok' => true]);
    }
}
