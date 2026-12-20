<?php

namespace App\Models;

use App\Services\Bangla;
use App\Services\PastPapers;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A multiple-choice question. Only questions with status "live" are ever shown to students.
 */
#[Fillable(['ref', 'subject_id', 'exam_id', 'admission_unit_id', 'question_set_id', 'admission_session', 'number_in_paper', 'question_type', 'paper', 'chapter', 'topic', 'difficulty', 'source', 'lang', 'body', 'options', 'answer_index', 'explanation', 'status', 'verified', 'reported_count', 'answer_confidence', 'review_note'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_LIVE = 'live';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_VERIFIED => 'Verified',
        self::STATUS_LIVE => 'Live',
    ];

    /** Other exam websites: an explanation that mentions one was copied from it. */
    private const OTHER_SITES = '/live\s*-?\s*mcq|লাইভ\s*এমসিকিউ|biddabari|বিদ্যাবাড়ি|uttoron|satt\s*academy|chakribangla|bcsourgoal|testmitro|w3classroom/iu';

    /**
     * @var array<string, string>
     */
    public const DIFFICULTIES = [
        'easy' => 'Easy',
        'medium' => 'Medium',
        'hard' => 'Hard',
    ];

    /**
     * Import questions pasted from an AI (Gemini/ChatGPT) answer.
     * Accepts a JSON array or {"questions": [...]}, optionally wrapped in ```json fences.
     * Each item: question, options[4], answer ("A"-"D" or 0-3), explanation, topic?, difficulty?, source?, lang?
     *
     * @return array{created: int, duplicates: int, errors: list<string>}
     */
    public static function importFromAi(string $pasted, Subject $subject, ?Exam $exam, string $status = self::STATUS_DRAFT): array
    {
        $json = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($pasted)));
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            return ['created' => 0, 'duplicates' => 0, 'errors' => ['This is not valid JSON. Copy the whole answer from Gemini, from [ to ].']];
        }

        $items = array_is_list($decoded) ? $decoded : ($decoded['questions'] ?? []);
        $created = 0;
        $duplicates = 0;
        $errors = [];

        foreach ($items as $number => $item) {
            $label = 'Question '.($number + 1);
            $body = trim((string) ($item['question'] ?? $item['body'] ?? ''));
            $options = array_values(array_map(fn ($option): string => trim((string) $option), (array) ($item['options'] ?? [])));
            $answer = $item['answer'] ?? $item['answer_index'] ?? null;
            $answerIndex = is_string($answer) && preg_match('/^[A-Da-d]$/', trim($answer))
                ? ord(strtoupper(trim($answer))) - 65
                : (is_numeric($answer) ? (int) $answer : null);

            if ($body === '' || count($options) !== 4 || in_array('', $options, true)) {
                $errors[] = "{$label}: needs the question text and exactly 4 options.";

                continue;
            }

            if ($answerIndex === null || $answerIndex < 0 || $answerIndex > 3) {
                $errors[] = "{$label}: the answer must be A, B, C or D.";

                continue;
            }

            if (static::query()->where('subject_id', $subject->id)->where('body', $body)->exists()) {
                $duplicates++;

                continue;
            }

            $difficulty = strtolower((string) ($item['difficulty'] ?? 'medium'));

            static::query()->create([
                'subject_id' => $subject->id,
                'exam_id' => $exam?->id,
                'topic' => isset($item['topic']) ? (string) str((string) $item['topic'])->limit(250, '') : null,
                'difficulty' => array_key_exists($difficulty, self::DIFFICULTIES) ? $difficulty : 'medium',
                'source' => filled($item['source'] ?? null) ? (string) str((string) $item['source'])->limit(250, '') : null,
                'lang' => ($item['lang'] ?? null) === 'en' || ! preg_match('/[\x{0980}-\x{09FF}]/u', $body) ? 'en' : 'bn',
                'body' => $body,
                'options' => $options,
                'answer_index' => $answerIndex,
                'explanation' => filled($item['explanation'] ?? null) ? trim((string) $item['explanation']) : null,
                'status' => $status,
            ]);
            $created++;
        }

        if ($items === []) {
            $errors[] = 'No questions found in the pasted text.';
        }

        return ['created' => $created, 'duplicates' => $duplicates, 'errors' => $errors];
    }

    /**
     * Filler written by the import instead of a real explanation ("…অধ্যায়ের মৌলিক সূত্র ও নীতি প্রয়োগ করে সঠিক উত্তর '5 ns' পাওয়া যায়"):
     * it shows no working, so it is treated as no explanation at all.
     */
    private const FILLER = '/^\s*(?:পাঠ্যবই ও প্রামাণ্য তথ্য অনুযায়ী এই প্রশ্নের সঠিক উত্তর হলো|(?:পদার্থবিজ্ঞানের|উচ্চতর গণিতের|রসায়নের|উচ্চমাধ্যমিক জীববিজ্ঞানের|হিসাববিজ্ঞানের|ইংরেজি|বাংলা) .{1,120}?(?:মৌলিক সূত্র ও নীতি প্রয়োগ করে সঠিক উত্তর|সূত্র প্রয়োগ করে ধাপে ধাপে হিসাব করলে সঠিক মান|বিক্রিয়া ও রাসায়নিক নীতি অনুযায়ী সঠিক উত্তর|সঠিক ব্যাকরণ ও প্রয়োগবিধি অনুসারে|প্রমিত ব্যাকরণ\/সাহিত্য তথ্য অনুযায়ী সঠিক উত্তর|অধ্যায় অনুযায়ী সঠিক উত্তর|নীতিমালা অনুযায়ী সঠিক উত্তর))[^।]{0,200}।?\s*$/u';

    /**
     * The explanation, unless it was copied from another exam website (it names the site it came from) or is filler.
     */
    public function ownExplanation(): ?string
    {
        return self::isOwnExplanation($this->explanation) ? $this->explanation : null;
    }

    public static function isOwnExplanation(?string $explanation): bool
    {
        return filled($explanation) && ! preg_match(self::OTHER_SITES, $explanation) && ! preg_match(self::FILLER, $explanation);
    }

    /**
     * Options that can't all be right: two read the same, or the marked answer isn't one of them. Such a question is
     * kept off the website until it is corrected.
     */
    public function hasBrokenOptions(): bool
    {
        $options = array_map(fn (mixed $option): string => Str::squish((string) $option), (array) $this->options);

        return count($options) < 2 || count(array_unique($options)) < count($options) || ! isset($options[$this->answer_index]) || in_array('', $options, true);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * The university admission unit it belongs to (admission portal), if any.
     *
     * @return BelongsTo<AdmissionUnit, $this>
     */
    public function admissionUnit(): BelongsTo
    {
        return $this->belongsTo(AdmissionUnit::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', self::STATUS_LIVE);
    }

    /**
     * Free-text search: every word must appear in one of the columns. Bangla and English digits match
     * each other ("০.০০০১" finds "0.0001"), and a few maths words also match their symbols ("বর্গমূল" finds "√").
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $columns
     */
    public function scopeMatchingText(Builder $query, string $text, array $columns = ['body', 'topic', 'source', 'explanation']): void
    {
        foreach (self::searchTerms($text) as $variants) {
            $query->where(function (Builder $query) use ($variants, $columns): void {
                foreach ($variants as $variant) {
                    $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $variant).'%';
                    foreach ($columns as $column) {
                        $query->orWhere($column, 'like', $like);
                    }
                }
            });
        }
    }

    /** Filler words people type around a question ("… এর বর্গমূল কত?"). */
    private const SEARCH_FILLERS = ['এর', 'কত', 'কি', 'কী', 'কোনটি', 'হলো', 'হল', 'ও', 'the', 'of', 'is', 'what', 'a', 'an'];

    /** Maths words that are often written as symbols in the question. */
    private const SEARCH_SYNONYMS = ['বর্গমূল' => ['√', 'sqrt'], 'ঘনমূল' => ['∛', 'cbrt'], 'পাই' => ['π']];

    /**
     * Each word of the query with the spellings that should also match it.
     *
     * @return list<list<string>>
     */
    public static function searchTerms(string $text): array
    {
        $words = preg_split('/[\s,;:?!।()"\']+/u', mb_strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $kept = array_values(array_filter($words, fn (string $word): bool => ! in_array($word, self::SEARCH_FILLERS, true)));
        $words = array_slice($kept ?: $words, 0, 6);

        return array_map(fn (string $word): array => array_values(array_unique([
            $word,
            Bangla::englishDigits($word),
            Bangla::digits($word),
            ...(self::SEARCH_SYNONYMS[$word] ?? []),
        ])), $words);
    }

    /**
     * The questions of one previous paper, e.g. "44th BCS": its own seeded questions (ref "bcs44_q…")
     * and any added in the admin panel (no ref). Bank questions merely tagged with the paper are left out,
     * as they repeat the paper's own.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOnPaper(Builder $query, string $source): void
    {
        $query->where('source', $source)->where(function (Builder $query) use ($source): void {
            $prefix = 'bcs'.(int) $source.'_q';

            $query->whereNull('ref')->orWhere(fn (Builder $query) => $query
                ->where('ref', 'like', "{$prefix}%")
                ->whereRaw('cast(substr(ref, ?) as unsigned) <= ?', [strlen($prefix) + 1, PastPapers::size((int) $source)]));
        });
    }

    /**
     * The same rule as scopeOnPaper(), for a question already loaded.
     */
    public function isOnPaper(): bool
    {
        if ($this->ref === null) {
            return true;
        }

        $number = $this->numberOnPaper();

        return str_starts_with($this->ref, 'bcs'.(int) $this->source.'_q') && $number !== null && $number <= PastPapers::size((int) $this->source);
    }

    /**
     * The question's number on the printed paper, read from its ref ("bcs35_q17" → 17).
     */
    public function numberOnPaper(): ?int
    {
        return preg_match('/_q(\d+)$/', (string) $this->ref, $matches) ? (int) $matches[1] : null;
    }

    /**
     * Questions that belong to the given exam's syllabus (its subjects).
     *
     * @param  Builder<self>  $query
     */
    public function scopeForExam(Builder $query, ?Exam $exam): void
    {
        if ($exam) {
            $query->whereIn('subject_id', $exam->subjects()->pluck('subjects.id'));
        }
    }

    /**
     * Any change after creation (an admin fixing or publishing a question) marks it as curated,
     * so the catalog seeder never overwrites it. The seeder itself runs without model events.
     */
    protected static function booted(): void
    {
        static::updating(function (Question $question): void {
            $question->curated_at = now();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'answer_index' => 'integer',
            'curated_at' => 'datetime',
        ];
    }
}
