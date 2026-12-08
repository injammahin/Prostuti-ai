<?php

namespace App\Models;

use App\Observers\IndexNowObserver;
use App\Services\Bangla;
use App\Services\CurrentAffairPages;
use Database\Factories\CurrentAffairFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One current affairs question: national or international, in the week (Sunday to Saturday) it happened.
 */
#[ObservedBy(IndexNowObserver::class)]
#[Fillable(['slug', 'week_start', 'scope', 'topic', 'question', 'answer', 'detail', 'question_en', 'answer_en', 'event_date', 'source_name', 'source_url', 'position', 'is_published'])]
class CurrentAffair extends Model
{
    /** @use HasFactory<CurrentAffairFactory> */
    use HasFactory;

    public const SCOPES = ['national' => 'জাতীয়', 'international' => 'আন্তর্জাতিক'];

    /**
     * The week's blog post follows its questions, whether they come from the import or the admin panel.
     */
    protected static function booted(): void
    {
        $sync = function (CurrentAffair $affair): void {
            CurrentAffairPages::syncBlogPost($affair->week_start->toDateString());

            $before = $affair->getOriginal('week_start');
            if ($affair->wasChanged('week_start') && $before) {
                CurrentAffairPages::syncBlogPost(Carbon::parse($before)->toDateString());
            }
        };

        static::saved($sync);
        static::deleted($sync);
    }

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'event_date' => 'date',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** The Sunday that starts the week of a date. */
    public static function weekOf(Carbon|string $date): Carbon
    {
        return Carbon::parse($date)->startOfWeek(Carbon::SUNDAY)->startOfDay();
    }

    public static function weekPath(Carbon|string $week): string
    {
        return '/current-affairs/week/'.Carbon::parse($week)->toDateString();
    }

    /** "২৯ নভেম্বর – ৫ ডিসেম্বর ২০২৬" */
    public static function weekLabel(Carbon|string $week): string
    {
        $start = Carbon::parse($week);
        $end = $start->copy()->addDays(6);
        $first = Bangla::date($start);

        // Drop the first year when both dates share it: "২৯ নভেম্বর – ৫ ডিসেম্বর ২০২৬".
        if ($start->year === $end->year) {
            $first = trim(str_replace(Bangla::digits((string) $start->year), '', $first));
        }

        return $first.' – '.Bangla::date($end);
    }

    public function path(): string
    {
        return "/current-affairs/{$this->slug}";
    }

    /**
     * @return array<string, mixed>
     */
    public function toWebsite(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'path' => $this->path(),
            'week' => $this->week_start->toDateString(),
            'scope' => $this->scope,
            'topic' => $this->topic,
            'question' => $this->question,
            'answer' => $this->answer,
            'detail' => $this->detail,
            'question_en' => $this->question_en,
            'answer_en' => $this->answer_en,
            'event_date' => $this->event_date?->toDateString(),
            'source_name' => $this->source_name,
            'source_url' => $this->source_url,
        ];
    }
}
