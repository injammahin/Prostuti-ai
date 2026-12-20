<?php

namespace App\Services;

use App\Console\Commands\ImportBcsModelTests;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\Question;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A page for a single question from a real exam (BCS, NTRCA, primary, NSI, bank, university admission…), only where
 * its own explanation is long enough to be worth one. Practice questions without a known exam get no page.
 */
class QuestionPages
{
    public const ENOUGH_WORDS = 15;

    /** A shorter explanation than this is a thin page: it stays only while new, or when search engines send visitors. */
    private const FULL_WORDS = 25;

    private const RELATED = 6;

    /** Questions from the same exam linked from a page. */
    private const SAME_EXAM = 6;

    /** A source made up for practice rather than taken from a real exam. */
    private const NOT_AN_EXAM = '/analysis|upcoming|model|suggestion|practice/i';

    /** The exam names of the question bank in Bangla, longest first ("13th NTRCA (College)" → "১৩তম শিক্ষক নিবন্ধন (কলেজ)"). */
    private const SOURCE_WORDS = [
        'NTRCA (College)' => 'শিক্ষক নিবন্ধন (কলেজ)',
        'NTRCA (School)' => 'শিক্ষক নিবন্ধন (স্কুল)',
        'NTRCA' => 'শিক্ষক নিবন্ধন',
        'Primary Teacher' => 'প্রাথমিক শিক্ষক নিয়োগ',
        'Phase' => 'ধাপ',
        'NSI AD' => 'এনএসআই সহকারী পরিচালক',
        'NSI FO' => 'এনএসআই ফিল্ড অফিসার',
        'Bangladesh Bank AD' => 'বাংলাদেশ ব্যাংক এডি',
        'Bangladesh Bank' => 'বাংলাদেশ ব্যাংক',
        'Combined' => 'সমন্বিত',
        'Banks' => 'ব্যাংক',
        'Senior Officer' => 'সিনিয়র অফিসার',
        'Officer' => 'অফিসার',
        '(General)' => '(জেনারেল)',
        '(Cash)' => '(ক্যাশ)',
        'Petrobangla AM' => 'পেট্রোবাংলা সহকারী ব্যবস্থাপক',
        'BAPEX AM' => 'বাপেক্স সহকারী ব্যবস্থাপক',
    ];

    /** Bangla ordinals that don't end in "তম". */
    private const ORDINALS = [1 => '১ম', 2 => '২য়', 3 => '৩য়', 4 => '৪র্থ', 5 => '৫ম', 6 => '৬ষ্ঠ', 7 => '৭ম', 8 => '৮ম', 9 => '৯ম', 10 => '১০ম'];

    /**
     * The questions that have a page.
     *
     * @return array<int, array{path: string, title: string, subject: int, group: string, number: int, updated: string|null}> by question id
     */
    public static function index(): array
    {
        return PageShell::remember('question-pages', function (): array {
            $titles = [];
            $bcs = array_map(PastPapers::source(...), PastPapers::numbers());
            $published = self::publishedAdmissionPapers();

            return Question::query()->live()
                ->where(fn ($query) => $query->whereNotNull('admission_unit_id')->orWhere(fn ($query) => $query->whereNotNull('source')->where('source', '!=', '')))
                ->orderByDesc('id')
                ->get(['id', 'ref', 'source', 'exam_id', 'admission_unit_id', 'admission_session', 'number_in_paper', 'subject_id', 'body', 'options', 'answer_index', 'explanation', 'created_at', 'updated_at'])
                ->filter(fn (Question $question): bool => self::isFromAnExam($question, $bcs, $published)
                    && ! $question->hasBrokenOptions()
                    && ($words = self::words($question->ownExplanation())) >= self::ENOUGH_WORDS
                    && ($words >= self::FULL_WORDS || SearchVisits::worthIndexing("/questions/{$question->id}", $question->created_at)))
                ->unique(fn (Question $question): string => PastPapers::textKey($question->body))
                ->mapWithKeys(function (Question $question) use (&$titles): array {
                    $title = PublicPage::fit(self::plain($question->body), 56);

                    if (isset($titles[$title])) {
                        $title = PublicPage::fit(self::plain($question->body), 40).' ('.self::groupName($question).')';
                    }

                    if (isset($titles[$title])) {
                        return [];
                    }

                    $titles[$title] = true;

                    return [$question->id => [
                        'path' => self::path($question),
                        'title' => $title,
                        'subject' => $question->subject_id,
                        'group' => self::group($question),
                        'number' => self::number($question),
                        'updated' => $question->updated_at?->toIso8601String(),
                    ]];
                })
                ->all();
        });
    }

    /**
     * @return Collection<string, Carbon|null> path => last change
     */
    public static function paths(): Collection
    {
        return collect(self::index())->mapWithKeys(fn (array $page): array => [$page['path'] => $page['updated'] ? Carbon::parse($page['updated']) : null]);
    }

    /**
     * The right address when a question's is written with another text.
     */
    public static function moved(string $path): ?string
    {
        if (! preg_match('#^/questions/(\d+)(?:-[^/]*)?$#', $path, $matches)) {
            return null;
        }

        $page = self::index()[(int) $matches[1]] ?? null;

        if ($page) {
            return $page['path'] !== $path ? $page['path'] : null;
        }

        $question = Question::query()->with(['exam', 'admissionUnit.institution'])->find((int) $matches[1]);

        if (! $question || in_array((int) $question->source, config('seo.questions_on_hold'), true)) {
            return '/bcs';
        }

        return self::paper($question, self::bcsNumber($question))['path'] ?? '/bcs';
    }

    public static function resolve(string $path): ?PublicPage
    {
        preg_match('#^/questions/(\d+)-#', $path, $matches);
        $id = (int) ($matches[1] ?? 0);
        $index = self::index();

        if (($index[$id]['path'] ?? null) !== $path) {
            return null;
        }

        $question = Question::query()->live()->with(['subject', 'exam', 'admissionUnit.institution'])->find($id);

        if (! $question) {
            return null;
        }

        $bcs = self::bcsNumber($question);
        $paper = self::paper($question, $bcs);
        $presented = [...ExamPages::present(collect([$question]), $bcs)[0], 'number' => $index[$id]['number']];
        $lang = $question->lang === 'en' ? 'en' : 'bn';
        $answer = preg_replace('/[\s.।]+$/u', '', self::plain((string) ($question->options[$question->answer_index] ?? '')));
        $explanation = self::plain((string) $question->ownExplanation());
        $body = self::plain($question->body);
        $group = collect($index)->where('group', $index[$id]['group'])->sortBy('number');
        $ids = $group->keys()->all();
        $at = array_search($id, $ids, true);

        $sameExam = self::withAnswers($group->except($id)->sortBy(fn (array $page): string => md5($id.$page['path']))->take(self::SAME_EXAM)->sortBy('number'));
        $related = self::withAnswers(self::closest($body, collect($index)->where('subject', $question->subject_id)->where('group', '!=', $index[$id]['group']), $id));
        $faq = self::faq($question, $presented, $paper, $body, $answer, $explanation, $bcs !== null, $related->count() + $sameExam->count());

        return new PublicPage(
            path: $path,
            title: self::title($body, [$paper['short'], $paper['shortest']]),
            description: PublicPage::fit("{$body} — সঠিক উত্তর: {$answer}। ব্যাখ্যা: {$explanation}", 158),
            view: 'seo.question',
            viewData: [
                'question' => $presented,
                'paper' => $paper,
                'summary' => self::summary($explanation),
                'updated' => $question->updated_at,
                'previous' => $at > 0 ? $index[$ids[$at - 1]] : null,
                'next' => $at !== false && $at < count($ids) - 1 ? $index[$ids[$at + 1]] : null,
                'sameExam' => $sameExam,
                'related' => $related,
                'faq' => $faq,
            ],
            lang: $lang,
            type: 'article',
            jsonLd: [
                PublicPage::article($path, $body, "{$paper['name_bn']}: সঠিক উত্তর {$answer}", $question->created_at?->toIso8601String(), $question->updated_at?->toIso8601String(), null, $lang),
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $item): array => ['@type' => 'Question', 'name' => $item['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']]], $faq),
                ],
            ],
            crumbs: [...$paper['crumbs'], ($presented['number'] ? "প্রশ্ন {$presented['number']}" : 'প্রশ্ন') => $path],
        );
    }

    /**
     * Common questions about this question, written from its own answer, exam and subject (6–7 per page).
     *
     * @param  array<string, mixed>  $presented
     * @param  array<string, mixed>  $paper
     * @return list<array{q: string, a: string}>
     */
    private static function faq(Question $question, array $presented, array $paper, string $body, string $answer, string $explanation, bool $isBcs, int $moreCount): array
    {
        $subject = (string) ($presented['subject']['name_bn'] ?? $question->subject?->name_bn ?? 'এই বিষয়');
        $slug = (string) $question->subject?->slug;
        $short = mb_strlen($body) > 90 ? mb_substr($body, 0, 88).'…' : $body;
        $number = $presented['number'] ? ' (প্রশ্ন নম্বর '.Bangla::digits((string) $presented['number']).')' : '';
        $marks = ImportBcsModelTests::SYLLABUS[$slug] ?? null;
        $guide = config("bcs_subjects.{$slug}.bn");
        $also = collect($presented['also'] ?? [])->pluck('name')->filter()->implode(', ');

        $items = [
            ['q' => "{$short} — এর সঠিক উত্তর কী?", 'a' => "সঠিক উত্তর: {$answer}।".($explanation !== '' ? ' '.PublicPage::fit($explanation, 320) : '')],
            ['q' => 'প্রশ্নটি কোন পরীক্ষায় এসেছিল?', 'a' => "প্রশ্নটি {$paper['name_bn']}-এ এসেছিল{$number}। এটি {$subject} অংশের প্রশ্ন। পুরো প্রশ্নপত্রের সব প্রশ্ন উত্তর ও ব্যাখ্যাসহ bd3schools-এ দেওয়া আছে।"],
        ];

        if ($also !== '') {
            $items[] = ['q' => 'প্রশ্নটি কি অন্য পরীক্ষাতেও এসেছে?', 'a' => "হ্যাঁ, একই প্রশ্ন {$also}-এও এসেছিল। একাধিক পরীক্ষায় আসা প্রশ্ন আবার আসার সম্ভাবনা বেশি, তাই এটি ভালো করে মনে রাখুন।"];
        }

        if ($isBcs && $marks) {
            $items[] = ['q' => "বিসিএস প্রিলিমিনারিতে {$subject} অংশে কত নম্বর থাকে?", 'a' => "২০০ নম্বরের বিসিএস প্রিলিমিনারি পরীক্ষায় {$subject} অংশে ".Bangla::digits((string) $marks).' নম্বর থাকে। প্রতিটি ভুল উত্তরের জন্য ০.৫০ নম্বর কাটা যায়, তাই নিশ্চিত না হলে অনুমানে উত্তর না দেওয়াই ভালো।'];
        }

        if (is_string($guide) && $guide !== '') {
            $items[] = ['q' => "{$subject} অংশের প্রস্তুতি কীভাবে নেব?", 'a' => $guide];
        }

        $items[] = ['q' => 'এই ধরনের আরও প্রশ্ন কোথায় অনুশীলন করব?', 'a' => ($moreCount > 0 ? 'এই পাতার নিচে একই ধরনের '.Bangla::digits((string) $moreCount).'টি প্রশ্ন উত্তরসহ দেওয়া আছে। ' : '')."{$subject}-এর বিগত সব প্রশ্ন বিষয়ভিত্তিক পাতায় পাবেন। ফ্রি মডেল টেস্ট ও প্রতিদিনের ১০ প্রশ্নের কুইজ দিয়ে নিজেকে যাচাই করতে পারেন।"];
        $items[] = ['q' => 'উত্তর বা ব্যাখ্যায় ভুল পেলে কী করব?', 'a' => 'যোগাযোগ পাতা থেকে প্রশ্নটির লিংকসহ আমাদের জানান। আমরা নির্ভরযোগ্য সূত্র মিলিয়ে যাচাই করে দ্রুত সংশোধন করি।'];

        return $items;
    }

    /**
     * The exam a question was set in, with where its full paper is and the page's breadcrumbs.
     *
     * @return array{name: string, name_bn: string, short: string, shortest: string, year: int|null, path: string|null, anchor: string|null, more: string|null, crumbs: array<string, string>}
     */
    private static function paper(Question $question, ?int $bcs): array
    {
        if ($bcs) {
            $label = PastPapers::label($bcs);
            $path = ExamPages::paperPath($bcs);

            return [...$label, 'short' => $label['name_bn'], 'shortest' => $label['name_bn'], 'path' => $path, 'anchor' => "{$path}#q".$question->numberOnPaper(), 'more' => "{$label['name_bn']}-এর সব প্রশ্ন ও সমাধান",
                'crumbs' => ['Home' => '/', 'BCS' => '/bcs', $label['name'] => $path]];
        }

        if ($unit = $question->admissionUnit) {
            $inst = $unit->institution;
            $short = $inst->short_bn ?: $inst->short_en ?: strtoupper($inst->code);
            $unitPath = AdmissionPages::HUB."/{$inst->code}/".($unit->slug ?: $unit->code);
            $path = "{$unitPath}/{$question->admission_session}";

            return [
                'name' => trim(($inst->short_en ?: strtoupper($inst->code))." {$unit->name_en} admission {$question->admission_session}"),
                'name_bn' => "{$inst->name_bn} {$unit->name_bn} ভর্তি পরীক্ষা {$question->admission_session}",
                'short' => "{$short} {$unit->name_bn} {$question->admission_session}",
                'shortest' => "{$short} ভর্তি {$question->admission_session}",
                'year' => null,
                'path' => $path,
                'anchor' => $question->number_in_paper ? "{$path}#q{$question->number_in_paper}" : $path,
                'more' => "{$short} {$unit->name_bn} {$question->admission_session}: সব প্রশ্ন ও সমাধান",
                'crumbs' => ['Home' => '/', 'বিশ্ববিদ্যালয় ভর্তি' => AdmissionPages::HUB, $inst->name_bn => AdmissionPages::HUB."/{$inst->code}", $unit->name_bn => $unitPath, $question->admission_session => $path],
            ];
        }

        $nameBn = self::sourceInBangla((string) $question->source);
        $slug = $question->exam?->slug;
        $path = $slug ? (ExamPages::examPath($slug) ?? (collect(PageShell::content()['exams'] ?? [])->contains('slug', $slug) ? "/exams/{$slug}" : null)) : null;
        $hub = $path ? (ExamPages::HUBS[ltrim($path, '/')]['name'] ?? $question->exam?->name ?? $question->source) : null;

        return [
            'name' => (string) $question->source,
            'name_bn' => $nameBn,
            'short' => mb_strlen($nameBn) > 28 ? trim((string) preg_replace('/\s*\(.*\)/u', '', $nameBn)) : $nameBn,
            'shortest' => trim((string) preg_replace('/\s*\(.*\)/u', '', str_replace(' নিয়োগ', '', $nameBn))),
            'year' => preg_match('/\b(19|20)\d{2}\b/', (string) $question->source, $year) ? (int) $year[0] : null,
            'path' => $path,
            'anchor' => $path,
            'more' => $path ? (ExamPages::HUBS[ltrim($path, '/')]['h1'] ?? "{$hub}: প্রশ্ন ও প্রস্তুতি") : null,
            'crumbs' => array_filter(['Home' => '/', (string) $hub => $path]),
        ];
    }

    /**
     * "<question> – <exam> | bd3schools" in at most 70 characters: the question first, as students type it.
     *
     * @param  list<string>  $exams  the exam's name, shortest last
     */
    private static function title(string $body, array $exams): string
    {
        $names = collect([...$exams, ...array_map(fn (string $exam): string => trim((string) preg_replace('/\s*\(.*\)/u', '', $exam)), $exams)])
            ->unique()
            ->map(fn (string $name): array => [$name, PublicPage::TITLE_LENGTH - mb_strlen(' | bd3schools') - mb_strlen(" – {$name}")])
            ->filter(fn (array $name): bool => $name[1] >= 26);
        // The fullest exam name with which the whole question fits, otherwise the shortest one to leave most room.
        [$name, $room] = $names->first(fn (array $name): bool => mb_strlen($body) <= $name[1]) ?? $names->sortByDesc(1)->first() ?? [null, 0];

        return PublicPage::searchTitle($name ? PublicPage::fit($body, $room)." – {$name}" : $body);
    }

    /**
     * The explanation's first sentence, when the explanation says more than that.
     */
    /**
     * The questions of the same subject that share the most words with this one (ties broken the same way on every visit).
     *
     * @param  Collection<int, array<string, mixed>>  $candidates
     * @return Collection<int, array<string, mixed>>
     */
    private static function closest(string $body, Collection $candidates, int $id): Collection
    {
        $words = self::keywords($body);

        return $candidates
            ->map(fn (array $page, int $key): array => [...$page, 'id' => $key, 'score' => count(array_intersect($words, self::keywords($page['title'])))])
            ->sortBy([['score', 'desc'], fn (array $a, array $b): int => strcmp(md5($id.$a['path']), md5($id.$b['path']))])
            ->take(self::RELATED);
    }

    /**
     * @return list<string>
     */
    private static function keywords(string $text): array
    {
        return array_values(array_unique(array_filter(
            preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($text)) ?: [],
            fn (string $word): bool => mb_strlen($word) >= 3,
        )));
    }

    /**
     * Linked questions with their right answer and the first sentence of their explanation, so a reader learns
     * them on this page too.
     *
     * @param  Collection<int, array<string, mixed>>  $pages  keyed by question id
     * @return Collection<int, array<string, mixed>>
     */
    private static function withAnswers(Collection $pages): Collection
    {
        $ids = $pages->map(fn (array $page, int $key): int => $page['id'] ?? $key)->values();
        $questions = Question::query()->whereIn('id', $ids)->get(['id', 'options', 'answer_index', 'explanation'])->keyBy('id');

        return $pages->values()->map(function (array $page, int $index) use ($ids, $questions): array {
            $question = $questions[$ids[$index]] ?? null;
            $answer = $question ? self::plain((string) ($question->options[$question->answer_index] ?? '')) : '';
            $note = $question ? ExamPages::note(self::plain((string) $question->ownExplanation())) : null;

            return [...$page, 'answer' => $answer ?: null, 'note' => $note ? PublicPage::fit($note, 180) : null];
        });
    }

    private static function summary(string $explanation): ?string
    {
        $note = ExamPages::note($explanation);

        return $note && ! str_ends_with($note, '…') && mb_strlen($note) < mb_strlen($explanation) - 20 ? $note : null;
    }

    /**
     * "13th NTRCA (College)" → "১৩তম শিক্ষক নিবন্ধন (কলেজ)", "Primary Teacher 2019 (1st Phase)" → "প্রাথমিক শিক্ষক নিয়োগ ২০১৯ (১ম ধাপ)".
     */
    public static function sourceInBangla(string $source): string
    {
        $text = (string) preg_replace_callback('/\b(\d+)(?:st|nd|rd|th)\b/', fn (array $match): string => self::ORDINALS[(int) $match[1]] ?? Bangla::ordinal((int) $match[1]), $source);

        return Bangla::digits(strtr($text, self::SOURCE_WORDS));
    }

    /**
     * @param  list<string>  $bcs  sources of the BCS papers
     * @param  array<string, int>  $published  "unit id|session" of the admission papers on the site
     */
    private static function isFromAnExam(Question $question, array $bcs, array $published): bool
    {
        if ($question->admission_unit_id) {
            return isset($published["{$question->admission_unit_id}|{$question->admission_session}"]);
        }

        if (in_array($question->source, $bcs, true)) {
            return $question->isOnPaper() && ! in_array((int) $question->source, config('seo.questions_on_hold'), true);
        }

        // Another real exam: named with its year or number ("NSI AD 2019", "13th NTRCA (School)"), never a BCS
        // source outside the papers we have.
        return preg_match('/\d/', (string) $question->source) === 1
            && preg_match(self::NOT_AN_EXAM, (string) $question->source) === 0
            && ! str_ends_with((string) $question->source, ' BCS');
    }

    /**
     * @return array<string, int> "unit id|session" of every admission paper shown on the site
     */
    private static function publishedAdmissionPapers(): array
    {
        $active = AdmissionUnit::query()->whereHas('institution', fn ($query) => $query->active())->pluck('id')->flip();

        return AdmissionQuestionSet::query()->published()->get(['admission_unit_id', 'session'])
            ->filter(fn (AdmissionQuestionSet $set): bool => $active->has($set->admission_unit_id))
            ->mapWithKeys(fn (AdmissionQuestionSet $set): array => ["{$set->admission_unit_id}|{$set->session}" => 1])
            ->all();
    }

    private static function bcsNumber(Question $question): ?int
    {
        return ! $question->admission_unit_id && PastPapers::yearOfSource($question->source) !== null ? (int) $question->source : null;
    }

    /**
     * The paper a question belongs to, to find the questions next to it.
     */
    private static function group(Question $question): string
    {
        return $question->admission_unit_id ? "admission:{$question->admission_unit_id}:{$question->admission_session}" : (string) $question->source;
    }

    private static function groupName(Question $question): string
    {
        return $question->admission_unit_id ? (string) $question->admission_session : (string) $question->source;
    }

    private static function number(Question $question): int
    {
        return $question->numberOnPaper() ?? $question->number_in_paper ?? 0;
    }

    private static function path(Question $question): string
    {
        if (preg_match('/\p{Bengali}/u', $question->body)) {
            $paper = $question->admission_unit_id ? "admission {$question->admission_session}" : (string) $question->source;
            $number = self::number($question);

            return "/questions/{$question->id}-".(Str::slug("{$paper} question".($number ? " {$number}" : '')) ?: 'question');
        }

        return "/questions/{$question->id}-".(Str::slug(Str::words(self::plain($question->body), 9, '')) ?: 'question');
    }

    /**
     * Text for titles, descriptions and addresses: without HTML and LaTeX ("$2\text{ kg}$" → "2 kg").
     */
    public static function plain(string $text): string
    {
        $text = strtr(strip_tags($text), ['\times' => '×', '\div' => '÷', '\rightarrow' => '→', '\to' => '→', '\leq' => '≤', '\geq' => '≥', '\neq' => '≠', '\pi' => 'π', '\circ' => '°', '\%' => '%']);
        $text = (string) preg_replace(['/\\\\(?:text|mathrm|mathbf|operatorname)\{([^{}]*)\}/', '/\\\\frac\{([^{}]*)\}\{([^{}]*)\}/', '/\\\\sqrt\{([^{}]*)\}/', '/\\\\[a-zA-Z]+/'], ['$1', '$1/$2', '√$1', ''], $text);

        return str(str_replace(['$', '{', '}'], '', $text))->squish()->toString();
    }

    private static function words(?string $text): int
    {
        return count(preg_split('/\s+/u', trim(strip_tags((string) $text)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }
}
