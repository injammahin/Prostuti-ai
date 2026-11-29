<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\LiveExam;
use App\Models\ModelTest;
use App\Models\Notice;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiChatController extends Controller
{
    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'lang' => ['nullable', 'in:en,bn'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'max:1500'],
        ]);

        $message = trim($validated['message']);
        $lang = $validated['lang'] ?? 'en';
        $history = $validated['history'] ?? [];
        $user = $request->user('sanctum');

        $siteContext = $this->siteContext();

        // Instant (<50ms) answers for live website data queries (notices, live exams, age calculator, topic map)
        if (empty($history) && ($instant = $this->instantSiteReply($message, $lang, $siteContext, $user)) !== null) {
            return response()->json([
                'reply' => $instant['reply'],
                'actions' => $instant['actions'],
                'fast' => true,
            ]);
        }

        // Cache identical single-turn questions for 10 minutes for instant repeat replies
        $examKey = $user?->main_exam ?: 'guest';
        $cacheKey = empty($history)
            ? 'ai-chat:ans:'.md5("{$lang}|{$examKey}|".mb_strtolower($message))
            : null;

        if ($cacheKey && ($cached = Cache::get($cacheKey))) {
            return response()->json(['reply' => $cached, 'cached' => true]);
        }

        $userContext = $this->userContext($user);
        $systemPrompt = $this->buildSystemPrompt($siteContext, $userContext, $lang);

        $reply = $this->askGemini($systemPrompt, $message, $history)
            ?? $this->askClaude($systemPrompt, $message, $history)
            ?? $this->builtInReply($message, $lang, $siteContext, $user);

        if ($cacheKey && $reply !== '') {
            Cache::put($cacheKey, $reply, now()->addMinutes(10));
        }

        return response()->json([
            'reply' => $reply,
        ]);
    }

    private function siteContext(): array
    {
        return Cache::remember('ai-chat:site-context:v1', now()->addMinutes(5), function (): array {
            $exams = Exam::query()->orderBy('id')->get(['slug', 'name', 'name_bn'])->toArray();

            $notices = Notice::query()
                ->published()
                ->orderByDesc('published_on')
                ->limit(10)
                ->get(['slug', 'title', 'title_bn', 'org', 'type', 'apply_until', 'exam_date'])
                ->map(fn (Notice $n): array => [
                    'slug' => $n->slug,
                    'title' => $n->title,
                    'org' => $n->org,
                    'type' => $n->type,
                    'apply_until' => $n->apply_until?->toDateString(),
                    'exam_date' => $n->exam_date?->toDateString(),
                    'status' => $n->currentStatus(),
                ])
                ->all();

            $liveExams = LiveExam::query()
                ->published()
                ->with('modelTest:id,title,total_questions,total_marks,duration_minutes')
                ->orderByDesc('starts_at')
                ->limit(5)
                ->get()
                ->map(fn (LiveExam $e): array => [
                    'slug' => $e->slug,
                    'title' => $e->title,
                    'phase' => $e->phase(),
                    'starts_at_bd' => $e->starts_at?->copy()->timezone('Asia/Dhaka')->format('D, d M Y · g:i A'),
                    'questions' => $e->modelTest?->total_questions,
                    'marks' => $e->modelTest?->total_marks,
                ])
                ->all();

            return [
                'total_questions' => Question::query()->live()->count(),
                'total_model_tests' => ModelTest::query()->published()->count(),
                'exams' => $exams,
                'notices' => $notices,
                'live_exams' => $liveExams,
            ];
        });
    }

    private function userContext(?User $user): string
    {
        if (! $user) {
            return 'Visitor (not signed in).';
        }

        $examName = $user->main_exam ?: 'bcs-general';

        return "Signed-in student: {$user->name}. Target exam: {$examName}.";
    }

    private function buildSystemPrompt(array $site, string $userCtx, string $lang): string
    {
        $langNote = $lang === 'bn'
            ? 'Reply in clear, helpful Bangla (Bengali script). Keep technical terms or route names clear.'
            : 'Reply in clear, concise English (or Bangla if the user writes in Bangla/Banglish).';

        $examsLine = collect($site['exams'])->map(fn ($e) => "{$e['name']} ({$e['slug']})")->implode(', ');
        $noticesLine = collect($site['notices'])->map(fn ($n) => "- {$n['title']} | Org: {$n['org']} | Deadline: ".($n['apply_until'] ?? 'N/A').' | Exam: '.($n['exam_date'] ?? 'N/A')." (/notices/{$n['slug']})")->implode("\n");
        $liveLine = collect($site['live_exams'])->map(fn ($e) => "- {$e['title']} | Status: {$e['phase']} | Starts: {$e['starts_at_bd']} (/live-exam/{$e['slug']})")->implode("\n");

        return <<<PROMPT
You are the helpful AI Assistant for bd3schools (Bangladesh's free BCS & Govt Job exam preparation platform).
{$langNote}

Current User:
{$userCtx}

Live Website Data on bd3schools:
- Total Live Questions: {$site['total_questions']}
- Total Model Tests: {$site['total_model_tests']}
- Supported Exam Tracks: {$examsLine}
- Key Pages:
  * Practice Questions: /app/practice
  * Model Tests: /app/model-test
  * Previous Questions (BCS 10th-50th, Special BCS Medical, NSI, Petrobangla): /app/bcs-papers
  * BCS Topic Frequency Map (Heatmap 10th-50th): /app/topic-map
  * Weekly Live Exams & National Rank: /app/live-exams and /live-exams
  * Govt Job Age & Eligibility Calculator: /age-calculator
  * Job Notices & Dates: /app/notices and /notices
  * Preparation Blog: /blog

Latest Job Notices:
{$noticesLine}

Live Exams:
{$liveLine}

Guidelines:
- Answer questions using the website data above and general Bangladesh govt job preparation knowledge (BCS, NSI, Petrobangla, Bank, NTRCA, Primary).
- Keep replies concise (under 140 words), friendly, and practical with bullet points when helpful.
- Mention relevant bd3schools page paths (like /age-calculator or /app/topic-map) so the user knows where to go.
- Never invent fake circular deadlines or exam dates not listed above.
PROMPT;
    }

    private function askClaude(string $systemPrompt, string $message, array $history): ?string
    {
        $apiKey = (string) config('services.anthropic.key');
        if ($apiKey === '') {
            return null;
        }

        try {
            $messages = [];
            foreach ($history as $turn) {
                $messages[] = [
                    'role' => $turn['role'],
                    'content' => $turn['text'],
                ];
            }
            $messages[] = ['role' => 'user', 'content' => $message];

            $response = Http::connectTimeout(2)->timeout(5)
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => config('services.anthropic.model', 'claude-3-5-haiku-latest'),
                    'max_tokens' => 260,
                    'system' => $systemPrompt,
                    'messages' => $messages,
                ]);

            if (! $response->ok()) {
                return null;
            }

            $text = $response->json('content.0.text');

            return filled($text) ? trim((string) $text) : null;
        } catch (\Throwable $e) {
            Log::warning('AI chat Claude error: '.$e->getMessage());

            return null;
        }
    }

    private function askGemini(string $systemPrompt, string $message, array $history): ?string
    {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            return null;
        }

        try {
            $model = config('services.gemini.model', 'gemini-2.0-flash');
            $contents = [];
            foreach ($history as $turn) {
                $contents[] = [
                    'role' => $turn['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => $turn['text']]],
                ];
            }
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $message]],
            ];

            $response = Http::connectTimeout(2)->timeout(5)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents' => $contents,
                    'generationConfig' => ['maxOutputTokens' => 260, 'temperature' => 0.3],
                ]
            );

            if (! $response->ok()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return filled($text) ? trim((string) $text) : null;
        } catch (\Throwable $e) {
            Log::warning('AI chat Gemini error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @return array{reply: string, actions: list<array{label: string, to: string}>}|null
     */
    private function instantSiteReply(string $message, string $lang, array $site, ?User $user): ?array
    {
        $q = mb_strtolower($message);
        $isBn = $lang === 'bn' || preg_match('/[\x{0980}-\x{09FF}]/u', $message) === 1;

        if (str_contains($q, 'age') || str_contains($q, 'বয়স') || str_contains($q, 'eligib')) {
            return [
                'reply' => $isBn
                    ? 'আপনি আমাদের বয়স ও যোগ্যতা ক্যালকুলেটর ব্যবহার করে জন্ম তারিখ, ডিগ্রি ও জেলা দিয়ে চলমান কোন কোন সরকারি চাকরিতে আবেদন করতে পারবেন তা দেখতে পারেন।'
                    : 'You can check your exact age and see which open govt circulars you qualify for using our Age & Eligibility Calculator.',
                'actions' => [
                    ['label' => $isBn ? 'বয়স ক্যালকুলেটর খুলুন' : 'Open Age Calculator', 'to' => '/age-calculator'],
                ],
            ];
        }

        if (str_contains($q, 'live') || str_contains($q, 'rank') || str_contains($q, 'লাইভ') || str_contains($q, 'র‍্যাংক')) {
            $next = $site['live_exams'][0] ?? null;
            if ($next) {
                return [
                    'reply' => $isBn
                        ? "সাপ্তাহিক লাইভ পরীক্ষা: **{$next['title']}** ({$next['starts_at_bd']})। নিচের বাটনে ক্লিক করে ফ্রি রেজিস্ট্রেশন করুন বা আপনার র‍্যাংক দেখুন।"
                        : "Upcoming/latest live exam: **{$next['title']}** ({$next['starts_at_bd']}). Click below to register free or check your national rank.",
                    'actions' => [
                        ['label' => $isBn ? 'লাইভ পরীক্ষায় যান' : 'Open Live Exam', 'to' => "/live-exam/{$next['slug']}"],
                        ['label' => $isBn ? 'আমার র‍্যাংক দেখুন' : 'View My Rank', 'to' => '/app/live-exams'],
                    ],
                ];
            }
        }

        if (str_contains($q, 'notice') || str_contains($q, 'circular') || str_contains($q, 'নোটিশ') || str_contains($q, 'বিজ্ঞপ্তি')) {
            $top = collect($site['notices'])->take(3)->map(fn ($n) => "- **{$n['title']}**".($n['apply_until'] ? " (Last date: {$n['apply_until']})" : ''))->implode("\n");
            if ($top !== '') {
                return [
                    'reply' => $isBn ? "সাম্প্রতিক চাকরির নোটিশসমূহ:\n{$top}" : "Latest job notices on bd3schools:\n{$top}",
                    'actions' => [
                        ['label' => $isBn ? 'সব চাকরির নোটিশ দেখুন' : 'View All Job Notices', 'to' => '/app/notices'],
                    ],
                ];
            }
        }

        if (str_contains($q, 'topic') || str_contains($q, 'heatmap') || str_contains($q, 'টপিক') || str_contains($q, 'ম্যাপ')) {
            return [
                'reply' => $isBn
                    ? '১০ম থেকে ৫০তম বিসিএসের বিষয় ও টপিকভিত্তিক প্রশ্ন বিশ্লেষণ দেখতে টপিক ফ্রিকোয়েন্সি ম্যাপ ব্যবহার করুন।'
                    : 'Explore the BCS Topic Frequency Map (10th–50th) to see which subjects and chapters appear most often.',
                'actions' => [
                    ['label' => $isBn ? 'টপিক ফ্রিকোয়েন্সি ম্যাপ' : 'Open Topic Map', 'to' => '/app/topic-map'],
                ],
            ];
        }

        return null;
    }

    private function builtInReply(string $message, string $lang, array $site, ?User $user): string
    {
        $instant = $this->instantSiteReply($message, $lang, $site, $user);
        if ($instant !== null) {
            return $instant['reply'];
        }

        $isBn = $lang === 'bn' || preg_match('/[\x{0980}-\x{09FF}]/u', $message) === 1;
        $name = $user ? explode(' ', $user->name)[0] : '';
        $greeting = $name !== '' ? ($isBn ? "হ্যালো {$name}! " : "Hi {$name}! ") : '';

        return $isBn
            ? "{$greeting}bd3schools-এ বর্তমানে **{$site['total_questions']}টি প্রশ্ন** ও **{$site['total_model_tests']}টি মডেল টেস্ট** রয়েছে (স্পেশাল বিসিএস মেডিকেল, বিসিএস সাধারণ, পেট্রোবাংলা, এনএসআই, ব্যাংক, প্রাইমারি ও এনটিআরসিএ)।"
            : "{$greeting}bd3schools currently has **{$site['total_questions']} questions** and **{$site['total_model_tests']} model tests** covering Special BCS (Medical), BCS General, Petrobangla, NSI, Bank, Primary, and NTRCA.";
    }
}
