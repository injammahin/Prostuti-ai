<?php

namespace App\Http\Controllers\Api\V1;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AskTutorRequest;
use App\Models\Question;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Ask AI why": explains a question's verified answer in clear Bangla or English.
 * Uses Claude when ANTHROPIC_API_KEY is set, Google Gemini when GEMINI_API_KEY is set,
 * and a built-in explanation if neither is configured or both are unavailable.
 */
class AiTutorController extends Controller
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    /**
     * Fixed instructions for the tutor. Kept constant so it can be cached by the API.
     */
    private const SYSTEM_PROMPT = <<<'PROMPT'
You are bd3schools's study tutor for Bangladeshi government job exams (BCS, Bank, NTRCA, Primary). Most students are not technical and many study on a phone, so write like a kind, clear teacher.

Ground truth:
- Each request includes the exam question, its options, the VERIFIED correct answer and the verified explanation. Treat the verified answer as correct. Never say a different option is right, even if the student insists.
- Use well-established facts only. If you are not sure about an extra detail (a date, a number, a name), leave it out rather than guess.
- If the student says the answer is wrong, explain the verified answer politely and suggest they tap the flag icon to report it so the team can check.

Language:
- Reply in the language the request asks for. "Bangla" means standard Bangla in Bengali script (use Bangla digits for numbers inside Bangla sentences, keep names of acts, organisations and English terms in English where students would see them that way, e.g. "Right to Information Act, 2009"). "English" means simple English.
- If the student writes in Banglish (Bangla in English letters), reply in Bangla script.

Format:
- Start with the answer in one short sentence, then explain. Keep the whole reply under about 150 words unless the student asks for more.
- Use short paragraphs or a few "- " bullet points. You may use **bold** for the key fact. No headings, no tables, no emojis except at most one ✅ or ❌ at the start of a bullet.
- When asked why other options are wrong, give one short bullet per wrong option.
- When asked for a memory trick, give one short, catchy way to remember the answer (a link, a story, a word trick). Do not invent false facts for the trick.
PROMPT;

    /**
     * @var array<string, array{bn: string, en: string}>
     */
    private const INTENTS = [
        'why_others' => ['bn' => 'অন্য অপশনগুলো কেন ভুল, সংক্ষেপে বুঝিয়ে দাও।', 'en' => 'Why are the other options wrong? Explain briefly.'],
        'trick' => ['bn' => 'উত্তরটা মনে রাখার একটা সহজ কৌশল দাও।', 'en' => 'Give me an easy trick to remember this answer.'],
        'simple' => ['bn' => 'খুব সহজ ভাষায় ব্যাখ্যাটা বুঝিয়ে দাও।', 'en' => 'Explain this in very simple words.'],
    ];

    /** Gemini thinking levels to try, lightest (fastest) first; null sends no thinking setting. */
    private const THINKING_LEVELS = ['minimal', 'low', null];

    /** How long a model that timed out or errored is skipped, so one slow model can't hold up every student. */
    private const SKIP_SLOW_MODEL_MINUTES = 10;

    public function ask(AskTutorRequest $request): JsonResponse
    {
        ['reply' => $reply, 'source' => $source] = $this->answer($request, fn (string $chunk) => null);

        return response()->json(['reply' => $reply, 'source' => $source]);
    }

    /**
     * Same answer as ask(), sent as plain text while it is being written, so the first words show in about a second.
     */
    public function stream(AskTutorRequest $request): StreamedResponse
    {
        return response()->stream(function () use ($request): void {
            $this->answer($request, function (string $chunk): void {
                echo $chunk;
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            });
        }, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no', // nginx: pass each chunk on at once
        ]);
    }

    /**
     * Writes the reply through $emit as it arrives and returns it in full.
     *
     * @param  callable(string): void  $emit
     * @return array{reply: string, source: string}
     */
    private function answer(AskTutorRequest $request, callable $emit): array
    {
        $question = Question::query()->with('subject')->findOrFail($request->validated('question_id'));
        $lang = $request->validated('lang');
        $intent = $request->validated('intent');
        $studentMessage = trim((string) $request->validated('message'));
        $history = $request->validated('history') ?? [];

        // The three quick buttons give the same answer every time — cache them to keep replies instant and cheap.
        $cacheKey = $intent !== 'free' && empty($history)
            ? "tutor:{$question->id}:{$question->updated_at?->timestamp}:{$intent}:{$lang}"
            : null;

        if ($cacheKey && ($cached = Cache::get($cacheKey))) {
            $emit($cached);

            return ['reply' => $cached, 'source' => 'ai'];
        }

        $reply = $this->askClaude($question, $lang, $intent, $studentMessage, $history);

        if ($reply !== null) {
            $emit($reply);
        } else {
            $reply = $this->askGemini($question, $lang, $intent, $studentMessage, $history, $emit);
        }

        if ($reply === null) {
            $builtIn = $this->builtInReply($question, $lang, $intent);
            $emit($builtIn);

            return ['reply' => $builtIn, 'source' => 'built_in'];
        }

        if ($cacheKey) {
            Cache::put($cacheKey, $reply, now()->addDays(30));
        }

        return ['reply' => $reply, 'source' => 'ai'];
    }

    /**
     * @param  list<array{role: string, text: string}>  $history
     */
    private function askClaude(Question $question, string $lang, string $intent, string $studentMessage, array $history): ?string
    {
        $apiKey = config('services.anthropic.key');

        if (! $apiKey) {
            return null;
        }

        $messages = [['role' => 'user', 'content' => $this->questionContext($question, $lang)]];

        foreach ($history as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['text']];
        }

        $messages[] = ['role' => 'user', 'content' => $intent === 'free' ? $studentMessage : self::INTENTS[$intent][$lang]];

        try {
            $client = new Client(apiKey: $apiKey, requestOptions: ['timeout' => 45.0, 'maxRetries' => 2]);

            $response = $client->beta->messages->create(
                model: config('services.anthropic.model'),
                maxTokens: 16000,
                system: self::SYSTEM_PROMPT,
                messages: $this->mergeConsecutiveRoles($messages),
                outputConfig: ['effort' => 'low'],
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
            );
        } catch (RateLimitException $exception) {
            Log::warning('Tutor rate limited', ['message' => $exception->getMessage()]);

            return null;
        } catch (APIStatusException|APIConnectionException $exception) {
            Log::error('Tutor request failed', ['message' => $exception->getMessage()]);

            return null;
        }

        if ($response->stopReason === 'refusal') {
            return null;
        }

        $text = collect($response->content)
            ->filter(fn ($block): bool => $block->type === 'text')
            ->map(fn ($block): string => $block->text)
            ->implode("\n");

        return trim($text) !== '' ? trim($text) : null;
    }

    /**
     * Google Gemini, used when GEMINI_API_KEY is set (and Claude is not configured or unavailable).
     * Streams the reply through $emit; a model that recently timed out or failed is tried last.
     *
     * @param  list<array{role: string, text: string}>  $history
     * @param  callable(string): void  $emit
     */
    private function askGemini(Question $question, string $lang, string $intent, string $studentMessage, array $history, callable $emit): ?string
    {
        $apiKey = config('services.gemini.key');

        if (! $apiKey) {
            return null;
        }

        $turns = [['role' => 'user', 'content' => $this->questionContext($question, $lang)]];

        foreach ($history as $turn) {
            $turns[] = ['role' => $turn['role'], 'content' => $turn['text']];
        }

        $turns[] = ['role' => 'user', 'content' => $intent === 'free' ? $studentMessage : self::INTENTS[$intent][$lang]];

        $contents = array_map(fn (array $turn): array => [
            'role' => $turn['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $turn['content']]],
        ], $this->mergeConsecutiveRoles($turns));

        $models = collect([config('services.gemini.model')])
            ->merge(explode(',', (string) config('services.gemini.fallback_models')))
            ->map(fn (?string $model): string => trim((string) $model))
            ->filter()
            ->unique()
            ->values();

        // Models that answered lately go first; one that just timed out waits at the back (still tried if all else fails).
        [$healthy, $resting] = $models->partition(fn (string $model): bool => ! Cache::has("tutor:gemini-resting:{$model}"));

        foreach ($healthy->merge($resting) as $model) {
            $text = $this->streamGeminiModel($apiKey, $model, $contents, $emit);

            if ($text !== null) {
                return $text;
            }
        }

        return null;
    }

    /**
     * One streamed call to a single Gemini model, with the lightest thinking level it accepts (remembered per model).
     * Returns the full text, or null when it failed before writing anything.
     *
     * @param  list<array{role: string, parts: list<array{text: string}>}>  $contents
     * @param  callable(string): void  $emit
     */
    private function streamGeminiModel(string $apiKey, string $model, array $contents, callable $emit): ?string
    {
        $levelKey = "tutor:gemini-thinking:{$model}";
        $levels = Cache::has($levelKey) ? [Cache::get($levelKey)] : self::THINKING_LEVELS;

        foreach ($levels as $level) {
            $generationConfig = ['maxOutputTokens' => 2048, 'temperature' => 0.4];
            if ($level !== null) {
                $generationConfig['thinkingConfig'] = ['thinkingLevel' => $level];
            }

            try {
                $response = Http::connectTimeout(4)
                    ->timeout(25)
                    ->withOptions(['stream' => true, 'read_timeout' => 10])
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:streamGenerateContent?alt=sse", [
                        'systemInstruction' => ['parts' => [['text' => self::SYSTEM_PROMPT]]],
                        'contents' => $contents,
                        'generationConfig' => $generationConfig,
                    ]);
            } catch (ConnectionException $exception) {
                $this->restModel($model, 'timed out', $exception->getMessage());

                return null;
            }

            // This model doesn't take this thinking level: try the next one.
            if ($response->status() === 400 && str_contains(strtolower($response->body()), 'thinking')) {
                continue;
            }

            if (! $response->successful()) {
                $this->restModel($model, 'failed', $response->status().' '.str($response->body())->limit(300));

                return null;
            }

            $text = $this->readGeminiStream($response->toPsrResponse()->getBody(), $emit);

            if ($text === '') {
                $this->restModel($model, 'sent no text', '');

                return null;
            }

            Cache::put($levelKey, $level, now()->addDays(7));

            return $text;
        }

        return null;
    }

    /**
     * Reads Gemini's server-sent events, passing each piece of answer text on as soon as it arrives.
     *
     * @param  callable(string): void  $emit
     */
    private function readGeminiStream(StreamInterface $body, callable $emit): string
    {
        $full = '';
        $buffer = '';
        $sawEvents = false;

        $takeParts = function (?array $chunk) use (&$full, $emit): void {
            foreach ($chunk['candidates'][0]['content']['parts'] ?? [] as $part) {
                $piece = ($part['thought'] ?? false) ? '' : (string) ($part['text'] ?? '');
                if ($full === '') {
                    $piece = ltrim($piece);
                }
                if ($piece === '') {
                    continue;
                }
                $full .= $piece;
                $emit($piece);
            }
        };

        try {
            while (! $body->eof()) {
                $buffer .= $body->read(2048);

                while (($end = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $end));
                    $buffer = substr($buffer, $end + 1);

                    if (str_starts_with($line, 'data:')) {
                        $sawEvents = true;
                        $takeParts(json_decode(trim(substr($line, 5)), true));
                    }
                }
            }
        } catch (RuntimeException $exception) {
            // The connection stalled mid-answer: keep what already arrived.
            Log::warning('Gemini tutor stream stalled', ['message' => $exception->getMessage()]);
        }

        $rest = trim($buffer);
        if (str_starts_with($rest, 'data:')) {
            $takeParts(json_decode(trim(substr($rest, 5)), true));
        } elseif (! $sawEvents && ($decoded = json_decode($rest, true)) !== null) {
            // A plain JSON body: one response object, or a list of them.
            foreach (array_is_list($decoded) ? $decoded : [$decoded] as $chunk) {
                $takeParts(is_array($chunk) ? $chunk : null);
            }
        }

        return rtrim($full);
    }

    private function restModel(string $model, string $what, string $detail): void
    {
        Cache::put("tutor:gemini-resting:{$model}", true, now()->addMinutes(self::SKIP_SLOW_MODEL_MINUTES));
        Log::warning("Gemini tutor model {$what}; trying it last for a while", ['model' => $model, 'detail' => $detail]);
    }

    /**
     * The question, options and verified answer, sent as the first message of every conversation.
     */
    private function questionContext(Question $question, string $lang): string
    {
        $options = collect($question->options)
            ->map(fn (string $option, int $index): string => self::LETTERS[$index].'. '.$option)
            ->implode("\n");

        $correct = self::LETTERS[$question->answer_index].'. '.$question->options[$question->answer_index];
        $language = $lang === 'bn' ? 'Bangla' : 'English';

        return <<<CONTEXT
<exam_question>
Subject: {$question->subject->name}
Topic: {$question->topic}
Question: {$question->body}
Options:
{$options}
Verified correct answer: {$correct}
Verified explanation: {$question->explanation}
</exam_question>

Reply language: {$language}. I have already answered this question and seen the correct answer. Please help me understand it.
CONTEXT;
    }

    /**
     * The API combines consecutive same-role turns, but keeping them tidy avoids surprises.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return list<array{role: string, content: string}>
     */
    private function mergeConsecutiveRoles(array $messages): array
    {
        $merged = [];

        foreach ($messages as $message) {
            $last = array_key_last($merged);

            if ($last !== null && $merged[$last]['role'] === $message['role']) {
                $merged[$last]['content'] .= "\n\n".$message['content'];
            } else {
                $merged[] = $message;
            }
        }

        return $merged;
    }

    /**
     * A clear answer built from the verified data, used when Claude is not configured or unavailable.
     */
    private function builtInReply(Question $question, string $lang, string $intent): string
    {
        $bn = $lang === 'bn';
        $correctIndex = $question->answer_index;
        $correct = $question->options[$correctIndex];
        $letter = self::LETTERS[$correctIndex];
        $explanation = trim((string) $question->explanation);

        $lines = [$bn ? "✅ সঠিক উত্তর: **{$letter}. {$correct}**" : "✅ Correct answer: **{$letter}. {$correct}**"];

        if ($intent === 'why_others') {
            $lines[] = collect($question->options)
                ->reject(fn (string $option, int $index): bool => $index === $correctIndex)
                ->map(fn (string $option, int $index): string => $bn
                    ? '- ❌ '.self::LETTERS[$index].". {$option} — এটি প্রশ্নের সঠিক উত্তর নয়।"
                    : '- ❌ '.self::LETTERS[$index].". {$option} — this does not match the question.")
                ->implode("\n");
        }

        if ($explanation !== '') {
            $lines[] = ($bn ? 'কারণ: ' : 'Why: ').$explanation;
        }

        if ($intent === 'trick') {
            $lines[] = $bn
                ? "মনে রাখার কৌশল: প্রশ্নের মূল শব্দটির সাথে \"{$correct}\" জুড়ে একটি ছোট বাক্য বানিয়ে ২–৩ বার জোরে বলুন। কাল আবার এই প্রশ্নটি দেখুন — একদিন পর আবার পড়লে মনে থাকে বেশি।"
                : "Memory trick: make a short sentence joining the question's key word with \"{$correct}\" and say it out loud 2–3 times. Look at this question again tomorrow — reviewing after a day helps it stick.";
        }

        return implode("\n\n", $lines);
    }
}
