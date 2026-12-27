<?php

namespace App\Http\Controllers;

use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\LiveExam;
use App\Models\Notice;
use App\Models\Post;
use App\Services\CurrentAffairPages;
use App\Services\ExamPages;
use App\Services\PageShell;
use App\Services\PublicPage;
use App\Services\QuestionPages;
use App\Services\ReferencePages;
use App\Services\StudyAbroadEnglish;
use App\Services\StudyAbroadPages;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The sitemap: an index and one file per kind of page, with the date each page's content really changed.
 */
class SitemapController extends Controller
{
    public const SECTIONS = ['pages', 'study-abroad', 'bcs', 'admission', 'questions', 'notices', 'blog', 'current-affairs'];

    public function index(): Response
    {
        return $this->xml('index', fn (): string => view('seo.sitemap-index', [
            'sitemaps' => collect(self::SECTIONS)
                ->mapWithKeys(fn (string $section): array => [$section => $this->urls($section)])
                ->filter(fn (Collection $urls): bool => $urls->isNotEmpty())
                ->mapWithKeys(fn (Collection $urls, string $section): array => [PublicPage::absolute("/sitemap-{$section}.xml") => $urls->filter()->max()]),
        ])->render());
    }

    public function section(string $section): Response
    {
        return $this->xml($section, fn (): string => view('seo.sitemap', [
            'alternates' => $section === 'study-abroad' ? $this->languages($this->urls($section)->keys()) : [],
            'pictures' => $section === 'blog' ? $this->covers() : [],
            'urls' => $this->urls($section)->mapWithKeys(fn (?Carbon $changed, string $path): array => [PublicPage::absolute($path) => $changed]),
        ])->render());
    }

    /**
     * The same study-abroad page in the other language.
     *
     * @param  Collection<int, string>  $paths
     * @return array<string, array<string, string>> address => language => address
     */
    private function languages(Collection $paths): array
    {
        return $paths->mapWithKeys(fn (string $path): array => [
            PublicPage::absolute($path) => array_map(PublicPage::absolute(...), StudyAbroadPages::resolve($path)?->alternates ?? []),
        ])->filter()->all();
    }

    /**
     * The pages of one sitemap section; the IndexNow command sends them too.
     *
     * @return Collection<string, Carbon|null> path => last change, where known
     */
    public function urls(string $section): Collection
    {
        return match ($section) {
            'pages' => $this->pages(),
            'study-abroad' => StudyAbroadEnglish::paths()->merge(StudyAbroadPages::paths()),
            'bcs' => ExamPages::paths()->filter(fn (Carbon $changed, string $path): bool => $path === '/bcs' || str_starts_with($path, '/bcs/')),
            'admission' => $this->admission(),
            'questions' => QuestionPages::paths(),
            'notices' => $this->notices(),
            'blog' => $this->posts(),
            'current-affairs' => CurrentAffairPages::paths(),
        };
    }

    /**
     * @return Collection<string, Carbon|null>
     */
    private function pages(): Collection
    {
        $notices = $this->notices()->max();
        $content = PageShell::content();
        $legal = isset($content['legal']['updated']) ? Carbon::parse($content['legal']['updated']) : null;

        $latestLive = LiveExam::query()->published()->max('updated_at');

        return collect([
            '/' => collect([$notices, $this->posts()->max()])->filter()->max(),
            '/blog' => Post::query()->published()->get(['updated_at'])->max('updated_at'),
            '/notices' => $notices,
            '/age-calculator' => $notices,
            '/photo-signature-resizer' => null,
            '/bcs-topic-map' => null,
            '/live-exams' => $latestLive ? Carbon::parse($latestLive) : null,
            '/calendar' => $notices,
            '/daily' => null,
            '/exams' => null,
            '/contact' => null,
            ...ReferencePages::paths(),
            ...(isset($content['advertise']) ? ['/advertise' => Carbon::parse($content['advertise']['updated'])] : []),
            ...LiveExam::query()->published()->orderByDesc('starts_at')->get(['slug', 'updated_at'])->mapWithKeys(fn (LiveExam $e): array => ["/live-exam/{$e->slug}" => $e->updated_at]),
            ...collect($content['exams'] ?? [])->mapWithKeys(fn (array $exam): array => ["/exams/{$exam['slug']}" => null])->reject(fn (?Carbon $changed, string $path): bool => ExamPages::moved($path) !== null),
            ...ExamPages::paths()->reject(fn (Carbon $changed, string $path): bool => $path === '/bcs' || str_starts_with($path, '/bcs/')),
            ...collect($content['legal']['pages'] ?? [])->map(fn (): ?Carbon => $legal)->mapWithKeys(fn (?Carbon $changed, string $key): array => ["/{$key}" => $changed]),
        ]);
    }

    /**
     * @return Collection<string, Carbon|null>
     */
    private function notices(): Collection
    {
        return Notice::query()->published()->orderByDesc('published_on')->get(['slug', 'type', 'status', 'apply_from', 'apply_until', 'updated_at'])->toBase()
            ->reject(fn (Notice $notice): bool => $notice->currentStatus() === 'closed')
            ->mapWithKeys(fn (Notice $notice): array => ["/notices/{$notice->slug}" => $notice->updated_at]);
    }

    /**
     * @return Collection<string, Carbon|null>
     */
    private function admission(): Collection
    {
        $urls = collect(['/admission' => now()]);
        $institutions = AdmissionInstitution::query()->active()->with('units')->get();
        // Units without any question yet wait until they have some; their pages stay open.
        $ready = AdmissionQuestionSet::query()->where('status', AdmissionQuestionSet::STATUS_PUBLISHED)->distinct()->pluck('admission_unit_id')->all();

        foreach ($institutions as $inst) {
            $urls->put("/admission/{$inst->code}", $inst->updated_at);
            foreach ($inst->units->whereIn('id', $ready) as $unit) {
                $unitSlug = $unit->slug ?: $unit->code;
                $urls->put("/admission/{$inst->code}/{$unitSlug}", $unit->updated_at);
            }
        }

        // Only sessions whose questions are on the site: an upcoming session's empty page is not for search results.
        $sets = AdmissionQuestionSet::query()
            ->where('status', AdmissionQuestionSet::STATUS_PUBLISHED)
            ->with('unit.institution')
            ->get();

        foreach ($sets as $set) {
            $instCode = $set->unit?->institution?->code;
            $unitSlug = $set->unit?->slug ?: $set->unit?->code;
            if ($instCode && $unitSlug) {
                $urls->put("/admission/{$instCode}/{$unitSlug}/{$set->session}", $set->updated_at);
            }
        }

        return $urls;
    }

    /**
     * @return Collection<string, Carbon|null>
     */
    private function posts(): Collection
    {
        return Post::query()->published()->orderByDesc('published_at')->get(['slug', 'updated_at'])->toBase()
            ->filter(fn (Post $post): bool => $post->path() === "/blog/{$post->slug}")
            ->mapWithKeys(fn (Post $post): array => [$post->path() => $post->updated_at]);
    }

    /**
     * Each blog post's cover, so it can show in image search.
     *
     * @return array<string, array<int, string>> address => picture paths
     */
    private function covers(): array
    {
        return Post::query()->published()->whereNotNull('cover_image')->where('cover_image', '!=', '')->get(['slug', 'cover_image'])
            ->mapWithKeys(fn (Post $post): array => [PublicPage::absolute($post->path()) => [$post->cover_image]])
            ->all();
    }

    /**
     * @param  callable(): string  $build
     */
    private function xml(string $key, callable $build): Response
    {
        return response(PageShell::remember("sitemap:{$key}", $build))
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
