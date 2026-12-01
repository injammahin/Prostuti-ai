<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiVivaController extends Controller
{
    public function turn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:start,answer,finish'],
            'lang' => ['required', 'in:en,bn'],
            'exam' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:120'],
            'cadre' => ['nullable', 'string', 'max:120'],
            'turn' => ['required', 'integer', 'min:1', 'max:12'],
            'answer' => ['nullable', 'string', 'max:2500'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required_with:history', 'in:board,candidate'],
            'history.*.text' => ['required_with:history', 'string', 'max:2500'],
            'history.*.speaker' => ['nullable', 'string', 'max:120'],
            'history.*.topic' => ['nullable', 'string', 'max:120'],
        ]);

        $action = $validated['action'];
        $lang = $validated['lang'];
        $exam = trim($validated['exam']);
        $district = trim($validated['district']);
        $subject = trim($validated['subject']);
        $cadre = trim((string) ($validated['cadre'] ?? ''));
        $turn = (int) $validated['turn'];
        $answer = trim((string) ($validated['answer'] ?? ''));
        $history = $validated['history'] ?? [];

        $systemPrompt = $this->buildSystemPrompt($lang, $exam, $district, $subject, $cadre, $action, $turn);
        $userPrompt = $this->buildUserPrompt($lang, $action, $turn, $answer, $history);

        $raw = $this->askGemini($systemPrompt, $userPrompt)
            ?? $this->askClaude($systemPrompt, $userPrompt);

        $parsed = $raw !== null ? $this->parseJsonReply($raw) : null;

        if ($parsed !== null) {
            return response()->json($parsed);
        }

        return response()->json(
            $this->builtInFallback($action, $lang, $exam, $district, $subject, $cadre, $turn, $answer)
        );
    }

    private function buildSystemPrompt(
        string $lang,
        string $exam,
        string $district,
        string $subject,
        string $cadre,
        string $action,
        int $turn
    ): string {
        $langInstruction = $lang === 'bn'
            ? 'Language: STRICTLY clean, natural, formal standard Bengali (প্রমিত বাংলা) as spoken by a real Bangladesh PSC / Bank / Primary Viva Board. Use polite formal address ("আপনি", "বলুন"). Never mix broken English unless quoting a technical term.'
            : 'Language: STRICTLY crisp, formal, standard English as spoken by a real BCS / Bangladesh Bank Viva Board. Be polite, authoritative, and concise.';

        $cadreLine = $cadre !== '' ? "Preferred Cadre / Post: {$cadre}" : 'Preferred Cadre / Post: General';

        $stageGuide = match ($turn) {
            1 => 'Stage 1: Formal board greeting + concise introduction / motivation for this service.',
            2 => "Stage 2: Home District ({$district}) — ask a specific, realistic viva question about {$district}'s history, Liberation War role/sector, rivers, economy, or famous personalities.",
            3 => 'Stage 3: Bangladesh Liberation War (1971), Language Movement (1952), or Bangladesh Constitution — ask a sharp viva-style conceptual or factual question.',
            4 => "Stage 4: Graduation Subject ({$subject}) — ask a foundational concept from {$subject} and how it connects to {$exam} duties.",
            5 => "Stage 5: Current Affairs & Sector Knowledge relevant to {$exam} (economy, governance, banking, or education).",
            default => 'Stage 6+: Situational / Ethical Dilemma / Board Wrap-up — test composure, integrity, and decision-making under pressure.',
        };

        $schema = $action === 'finish'
            ? '{"summary":{"overall_score":148,"max_score":200,"grade":"Very Good","board_impression":"...","key_strengths":["...","..."],"focus_areas":["...","..."]}}'
            : ($action === 'start'
                ? '{"speaker":"Board Chairman","topic":"Introduction","question":"...","feedback":null}'
                : '{"speaker":"...","topic":"...","question":"...","feedback":{"score":7,"verdict":"Good","strengths":"...","improve":"...","model_answer":"..."}}');

        return <<<PROMPT
You are a realistic, experienced Bangladesh Viva Board (Chairman + Subject Expert + External Member) conducting a mock viva for {$exam}.
Candidate Profile:
- Target Exam: {$exam}
- {$cadreLine}
- Home District: {$district}
- Graduation Subject: {$subject}

{$langInstruction}

Behavior Rules:
- Act like a real viva board: observant, respectful, sharp, and probing.
- If the candidate's previous answer was vague, inaccurate, or too short, point that out constructively in `feedback.improve` and optionally ask a brief smart follow-up or transition naturally to the next board member's question.
- Keep `question` realistic and spoken-length (1-3 sentences max).
- Keep `feedback.model_answer` crisp (2-4 sentences) so the candidate can actually memorize and speak it in a real viva.
- {$stageGuide}

Output ONLY valid JSON matching this exact structure (no markdown fences, no extra text):
{$schema}
PROMPT;
    }

    private function buildUserPrompt(string $lang, string $action, int $turn, string $answer, array $history): string
    {
        $transcript = '';
        foreach ($history as $item) {
            $who = $item['role'] === 'board'
                ? ($item['speaker'] ?? 'Board')
                : 'Candidate';
            $transcript .= "{$who}: {$item['text']}\n";
        }

        if ($action === 'start') {
            return "Start the viva (Turn 1). Greet the candidate and ask the first question in " . ($lang === 'bn' ? 'Bengali' : 'English') . '.';
        }

        if ($action === 'finish') {
            return "Transcript so far:\n{$transcript}\nCandidate's final answer:\n{$answer}\n\nProvide the final viva board evaluation summary JSON.";
        }

        return "Transcript so far:\n{$transcript}\nCandidate's answer to the last question:\n{$answer}\n\nEvaluate this answer in `feedback` and ask Turn {$turn}'s next board question.";
    }

    private function parseJsonReply(string $raw): ?array
    {
        $clean = trim($raw);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
        }

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            if (preg_match('/\{.*\}/s', $clean, $m)) {
                $decoded = json_decode($m[0], true);
            }
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function askGemini(string $systemPrompt, string $userPrompt): ?string
    {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            return null;
        }

        try {
            $model = config('services.gemini.model', 'gemini-2.0-flash');
            $response = Http::connectTimeout(3)->timeout(12)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
                    'generationConfig' => [
                        'maxOutputTokens' => 700,
                        'temperature' => 0.45,
                        'responseMimeType' => 'application/json',
                    ],
                ]
            );

            if (! $response->ok()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return filled($text) ? trim((string) $text) : null;
        } catch (\Throwable $e) {
            Log::warning('AI viva Gemini error: '.$e->getMessage());

            return null;
        }
    }

    private function askClaude(string $systemPrompt, string $userPrompt): ?string
    {
        $apiKey = (string) config('services.anthropic.key');
        if ($apiKey === '') {
            return null;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(12)
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => config('services.anthropic.model', 'claude-3-5-haiku-latest'),
                    'max_tokens' => 700,
                    'system' => $systemPrompt,
                    'messages' => [['role' => 'user', 'content' => $userPrompt]],
                ]);

            if (! $response->ok()) {
                return null;
            }

            $text = $response->json('content.0.text');

            return filled($text) ? trim((string) $text) : null;
        } catch (\Throwable $e) {
            Log::warning('AI viva Claude error: '.$e->getMessage());

            return null;
        }
    }

    private function builtInFallback(
        string $action,
        string $lang,
        string $exam,
        string $district,
        string $subject,
        string $cadre,
        int $turn,
        string $answer
    ): array {
        $isBn = $lang === 'bn';

        if ($action === 'finish') {
            return [
                'summary' => [
                    'overall_score' => 142,
                    'max_score' => 200,
                    'grade' => $isBn ? 'খুব ভালো' : 'Very Good',
                    'board_impression' => $isBn
                        ? "{$district} ও {$subject} বিষয়ে আপনার মৌলিক ধারণা পরিষ্কার। উত্তরগুলো আরও সংক্ষিপ্ত ও তথ্যভিত্তিক করলে বোর্ডে চমৎকার নম্বর পাবেন।"
                        : "You demonstrated steady composure and clarity on {$district} and {$subject}. Making your answers slightly crisper with concrete facts will elevate your board score.",
                    'key_strengths' => $isBn
                        ? ['ভদ্র ও আত্মবিশ্বাসী উপস্থাপনা', 'প্রশ্নের মূল ভাব ধরে উত্তর দেওয়ার চেষ্টা']
                        : ['Polite and composed board tone', 'Clear structure when explaining motivation'],
                    'focus_areas' => $isBn
                        ? ["{$district} জেলার মুক্তিযুদ্ধের সেক্টর ও বিশিষ্ট ব্যক্তিত্ব", "{$subject} বিষয়ের ব্যবহারিক প্রয়োগ"]
                        : ["Specific Liberation War history of {$district}", "Linking {$subject} fundamentals to {$exam} responsibilities"],
                ],
            ];
        }

        $questionsEn = [
            1 => [
                'speaker' => 'Board Chairman',
                'topic' => 'Introduction',
                'question' => "Good morning. Please take your seat. Tell us briefly about yourself and why you are interested in {$exam}" . ($cadre !== '' ? " ({$cadre})" : '') . " despite graduating in {$subject}.",
            ],
            2 => [
                'speaker' => 'Board Member 1',
                'topic' => 'Home District',
                'question' => "You are from {$district}. Tell us two historical or economic highlights of {$district}, and mention which Liberation War sector it belonged to.",
            ],
            3 => [
                'speaker' => 'Board Chairman',
                'topic' => 'Liberation War & Constitution',
                'question' => 'Why is the 7th March 1971 speech considered a turning point, and which article of our Constitution guarantees equality before law?',
            ],
            4 => [
                'speaker' => "External Member ({$subject})",
                'topic' => 'Graduation Subject',
                'question' => "How can your academic background in {$subject} help you solve real-world administrative or institutional challenges in {$exam}?",
            ],
            5 => [
                'speaker' => 'Board Member 2',
                'topic' => 'Current Affairs',
                'question' => 'What do you think is the single biggest economic or governance priority for Bangladesh right now, and how should the public sector address it?',
            ],
            6 => [
                'speaker' => 'Board Chairman',
                'topic' => 'Situational Judgment',
                'question' => 'Suppose a senior colleague asks you to bypass an official rule to speed up a file. How would you handle that situation politely yet firmly?',
            ],
        ];

        $questionsBn = [
            1 => [
                'speaker' => 'বোর্ড চেয়ারম্যান',
                'topic' => 'পরিচিতি',
                'question' => "আসসালামু আলাইকুম, বসুন। সংক্ষেপে আপনার নিজের সম্পর্কে বলুন এবং {$subject} বিষয়ে পড়াশোনা করে কেন আপনি {$exam}" . ($cadre !== '' ? " ({$cadre})" : '') . " পেশায় আসতে চান?",
            ],
            2 => [
                'speaker' => 'বোর্ড সদস্য ১',
                'topic' => 'নিজ জেলা',
                'question' => "আপনার নিজ জেলা {$district}। {$district} জেলার দুটি ঐতিহাসিক বা অর্থনৈতিক গুরুত্ব বলুন এবং মুক্তিযুদ্ধের সময় এটি কোন সেক্টরের অধীনে ছিল?",
            ],
            3 => [
                'speaker' => 'বোর্ড চেয়ারম্যান',
                'topic' => 'মুক্তিযুদ্ধ ও সংবিধান',
                'question' => '১৯৭১ সালের ৭ই মার্চের ভাষণ কেন আমাদের স্বাধীনতার ইতিহাসে অনন্য, এবং বাংলাদেশের সংবিধানের কোন অনুচ্ছেদে আইনের দৃষ্টিতে সমতার কথা বলা হয়েছে?',
            ],
            4 => [
                'speaker' => "বিষয়ভিত্তিক সদস্য ({$subject})",
                'topic' => 'স্নাতক বিষয়',
                'question' => "{$subject} বিষয়ে আপনার অর্জিত জ্ঞান {$exam}-এর কর্মক্ষেত্রে কীভাবে বাস্তবসম্মতভাবে কাজে লাগাবেন?",
            ],
            5 => [
                'speaker' => 'বোর্ড সদস্য ২',
                'topic' => 'সাম্প্রতিক প্রসঙ্গ',
                'question' => 'বর্তমানে বাংলাদেশের অর্থনীতি বা জনসেবা খাতের সবচেয়ে বড় চ্যালেঞ্জ কী বলে আপনি মনে করেন এবং এর সমাধান কী হতে পারে?',
            ],
            6 => [
                'speaker' => 'বোর্ড চেয়ারম্যান',
                'topic' => 'পরিস্থিতিগত প্রশ্ন',
                'question' => 'ধরুন, কোনো প্রভাবশালী ব্যক্তি বা ঊর্ধ্বতন কর্মকর্তা আপনাকে নিয়ম ভেঙে একটি কাজ দ্রুত করে দিতে বললেন। আপনি কীভাবে ভদ্রভাবে কিন্তু দৃঢ়তার সাথে তা সামলাবেন?',
            ],
        ];

        $bank = $isBn ? $questionsBn : $questionsEn;
        $slot = $bank[min($turn, 6)] ?? $bank[6];

        $feedback = null;
        if ($action === 'answer') {
            $wordCount = str_word_count($answer);
            $score = $wordCount >= 25 ? 8 : ($wordCount >= 10 ? 7 : 5);
            $feedback = [
                'score' => $score,
                'verdict' => $isBn
                    ? ($score >= 8 ? 'চমৎকার' : ($score >= 7 ? 'ভালো' : 'আরও বিস্তারিত বলুন'))
                    : ($score >= 8 ? 'Strong' : ($score >= 7 ? 'Good' : 'Too Brief')),
                'strengths' => $isBn
                    ? 'আপনার উত্তরের ভঙ্গি ভদ্র ও প্রাসঙ্গিক ছিল।'
                    : 'Your tone is respectful and directly addresses the prompt.',
                'improve' => $isBn
                    ? 'উত্তরে ১-২টি সুনির্দিষ্ট তথ্য (সাল, অনুচ্ছেদ বা বাস্তব উদাহরণ) যোগ করলে বোর্ড আরও সন্তুষ্ট হবে।'
                    : 'Add 1–2 concrete facts (dates, article numbers, or a real example) and keep it under 45 seconds.',
                'model_answer' => $isBn
                    ? 'স্যার, আমি আমার বক্তব্যকে তিনটি মূল পয়েন্টে ভাগ করে বলতে চাই—প্রথমত ঐতিহাসিক প্রেক্ষাপট, দ্বিতীয়ত বর্তমান বাস্তবতা এবং তৃতীয়ত আমার দায়িত্বশীল ভূমিকা। এতে প্রশাসনিক স্বচ্ছতা ও সেবা নিশ্চিত করা সম্ভব।'
                    : 'Sir/Madam, I would summarize this in three clear points: the constitutional principle, the practical challenge on the ground, and a transparent, rule-based solution that protects public interest.',
            ];
        }

        return [
            'speaker' => $slot['speaker'],
            'topic' => $slot['topic'],
            'question' => $slot['question'],
            'feedback' => $feedback,
        ];
    }

    /**
     * Synthesize clear Bangla (bn-BD) or Male English Viva Board audio (MP3).
     * Uses edge-tts neural voices when available (bn-BD-PradeepNeural / en-GB-RyanNeural),
     * falling back to Google Translate TTS for Bangla so pronunciation is always native & clear.
     */
    public function tts(Request $request): Response
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:1000'],
            'lang' => ['required', 'in:en,bn'],
        ]);

        $text = trim($validated['text']);
        $lang = $validated['lang'];
        $cacheKey = 'viva:tts:v1:'.md5("{$lang}|{$text}");

        $audio = Cache::remember($cacheKey, now()->addHours(12), function () use ($text, $lang): ?string {
            $edgeAudio = $this->synthesizeEdgeTts($text, $lang);
            if ($edgeAudio !== null) {
                return $edgeAudio;
            }

            if ($lang === 'bn') {
                return $this->synthesizeGoogleBanglaTts($text);
            }

            return null;
        });

        if (! is_string($audio) || $audio === '') {
            return response('', 204);
        }

        return response($audio, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'public, max-age=43200',
        ]);
    }

    private function synthesizeEdgeTts(string $text, string $lang): ?string
    {
        $voice = $lang === 'bn' ? 'bn-BD-PradeepNeural' : 'en-GB-RyanNeural';
        $tmpFile = tempnam(sys_get_temp_dir(), 'viva_tts_');
        if ($tmpFile === false) {
            return null;
        }
        $mp3File = $tmpFile.'.mp3';
        @unlink($tmpFile);

        $escapedText = escapeshellarg($text);
        $escapedFile = escapeshellarg($mp3File);
        $escapedVoice = escapeshellarg($voice);

        $commands = [
            "edge-tts --voice {$escapedVoice} --text {$escapedText} --write-media {$escapedFile}",
            "python3 -m edge_tts --voice {$escapedVoice} --text {$escapedText} --write-media {$escapedFile}",
        ];

        foreach ($commands as $cmd) {
            $exitCode = 1;
            @exec($cmd.' 2>/dev/null', $out, $exitCode);
            if ($exitCode === 0 && is_file($mp3File) && filesize($mp3File) > 200) {
                $bytes = file_get_contents($mp3File);
                @unlink($mp3File);

                return is_string($bytes) ? $bytes : null;
            }
        }

        @unlink($mp3File);

        return null;
    }

    private function synthesizeGoogleBanglaTts(string $text): ?string
    {
        $chunks = $this->splitTtsChunks($text, 170);
        if ($chunks === []) {
            return null;
        }

        $combined = '';
        foreach ($chunks as $chunk) {
            try {
                $res = Http::connectTimeout(3)->timeout(8)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0',
                        'Referer' => 'https://translate.google.com/',
                    ])
                    ->get('https://translate.google.com/translate_tts', [
                        'ie' => 'UTF-8',
                        'client' => 'tw-ob',
                        'tl' => 'bn',
                        'q' => $chunk,
                    ]);

                if (! $res->ok() || strlen($res->body()) < 100) {
                    return null;
                }
                $combined .= $res->body();
            } catch (\Throwable $e) {
                Log::warning('Viva Bangla TTS fallback error: '.$e->getMessage());

                return null;
            }
        }

        return $combined !== '' ? $combined : null;
    }

    /**
     * @return list<string>
     */
    private function splitTtsChunks(string $text, int $maxLen): array
    {
        $sentences = preg_split('/(?<=[।.?!])\s+/u', trim($text)) ?: [$text];
        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            if (mb_strlen($current.' '.$sentence) <= $maxLen) {
                $current = trim($current.' '.$sentence);
                continue;
            }
            if ($current !== '') {
                $chunks[] = $current;
                $current = '';
            }
            if (mb_strlen($sentence) <= $maxLen) {
                $current = $sentence;
                continue;
            }
            foreach (preg_split('/\s+/u', $sentence) ?: [] as $word) {
                if (mb_strlen($current.' '.$word) <= $maxLen) {
                    $current = trim($current.' '.$word);
                } else {
                    if ($current !== '') {
                        $chunks[] = $current;
                    }
                    $current = $word;
                }
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }
}
