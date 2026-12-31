<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

/**
 * There is exactly one admin: the account whose email is ADMIN_EMAIL in .env. Nobody can be made admin
 * from the panel or the API (is_admin is not fillable, and the flag only counts for that email).
 */
#[Fillable(['name', 'email', 'password', 'phone', 'google_id', 'avatar_url', 'main_exam', 'track', 'admission', 'last_login_at'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Test/internal accounts whose visits, logs and activity should stay hidden from admin analytics.
     *
     * @var list<string>
     */
    public const ANALYTICS_EXCLUDED_EMAILS = [
        'injammahin5507@gmail.com',
        'imjammahin5507@gmail.com',
    ];

    /** What a student prepares for: each track has its own portal (/app for jobs, /uni for admission). */
    public const TRACKS = ['job', 'university'];

    /** HSC groups, which decide the admission units and subjects. */
    public const HSC_GROUPS = ['science', 'humanities', 'business'];

    /**
     * The admin email from .env, lower-cased ("" when not set).
     */
    public static function adminEmail(): string
    {
        return strtolower(trim((string) config('app.admin.email')));
    }

    public static function isAdminEmail(?string $email): bool
    {
        $adminEmail = self::adminEmail();

        return $adminEmail !== '' && hash_equals($adminEmail, strtolower(trim((string) $email)));
    }

    /**
     * Pro opens the premium 52nd BCS Target: every topic, the subject exams and the detailed practice.
     * The admin always has it, so the premium pages can be checked.
     */
    public function isPro(): bool
    {
        return $this->is_admin || ($this->pro_until !== null && $this->pro_until->isFuture());
    }

    /**
     * Adds $days of Pro, counted from the end of any Pro the user still has.
     */
    public function extendPro(int $days): void
    {
        $from = $this->pro_until !== null && $this->pro_until->isFuture() ? $this->pro_until : now();
        $this->forceFill(['pro_until' => $from->copy()->addDays($days)])->save();
    }

    /** Pro until the given moment; a later end the student already has is kept. */
    public function grantProUntil(\DateTimeInterface $until): void
    {
        if ($this->pro_until !== null && $this->pro_until->greaterThanOrEqualTo($until)) {
            return;
        }
        $this->forceFill(['pro_until' => $until])->save();
    }

    /** Days of Pro before the one-time "how is Pro?" review request. */
    public const PRO_REVIEW_AFTER_DAYS = 3;

    /**
     * The one-time Pro review request is due: Pro paid at least PRO_REVIEW_AFTER_DAYS days ago, never asked before,
     * and no Pro review written yet. Once asked (whatever the answer), it is never due again.
     */
    public function proReviewDue(): bool
    {
        if ($this->is_admin || ! $this->isPro() || $this->pro_review_asked_at !== null) {
            return false;
        }
        $since = ProPayment::query()->where('user_id', $this->id)->where('status', 'approved')->min('approved_at');

        return $since !== null
            && now()->diffInDays($since, absolute: true) >= self::PRO_REVIEW_AFTER_DAYS
            && ! Feedback::query()->where('user_id', $this->id)->where('kind', 'pro')->exists();
    }

    /** The site review popup was shown to this account, or they already wrote a review: never shown again. */
    public function siteReviewDone(): bool
    {
        return $this->site_review_asked_at !== null
            || Feedback::query()->where('user_id', $this->id)->whereIn('kind', ['site', 'pro'])->exists();
    }

    public function isHiddenFromAnalytics(): bool
    {
        $email = strtolower(trim((string) $this->email));

        return (bool) $this->is_admin
            || self::isAdminEmail($email)
            || in_array($email, self::ANALYTICS_EXCLUDED_EMAILS, true);
    }

    /**
     * @return list<string>
     */
    public static function analyticsExcludedEmails(): array
    {
        return array_values(array_unique(array_filter([
            self::adminEmail(),
            ...self::ANALYTICS_EXCLUDED_EMAILS,
        ])));
    }

    /**
     * @return list<int>
     */
    public static function excludedAnalyticsIds(): array
    {
        $emails = self::analyticsExcludedEmails();

        return static::query()
            ->where(function (Builder $q) use ($emails): void {
                $q->where('is_admin', true);
                if ($emails !== []) {
                    $q->orWhereIn(DB::raw('LOWER(email)'), $emails);
                }
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeVisibleInAnalytics(Builder $query): Builder
    {
        $emails = self::analyticsExcludedEmails();
        $query->where('is_admin', false);

        if ($emails !== []) {
            $query->whereNotIn(DB::raw('LOWER(email)'), $emails);
        }

        return $query;
    }

    /**
     * Exclude admin and test-account rows from any model query that has a nullable user_id column.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function excludeAnalyticsUser(Builder $query, string $column = 'user_id'): Builder
    {
        $ids = self::excludedAnalyticsIds();

        if ($ids === []) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($column, $ids): void {
            $q->whereNull($column)->orWhereNotIn($column, $ids);
        });
    }

    /**
     * Only the .env admin account may open the Filament admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin;
    }

    /**
     * Admin only when the stored flag is set and the email is the .env admin email.
     *
     * @return Attribute<bool, bool>
     */
    protected function isAdmin(): Attribute
    {
        return Attribute::get(fn ($value): bool => (bool) $value && self::isAdminEmail($this->email));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'pro_until' => 'datetime',
            'pro_reminder_sent_for' => 'datetime',
            'pro_nudge_sent_at' => 'datetime',
            'pro_expiry_sent_for' => 'datetime',
            'emails_unsubscribed_at' => 'datetime',
            'site_review_asked_at' => 'datetime',
            'pro_review_asked_at' => 'datetime',
            'weekly_report_sent_at' => 'datetime',
            'password' => 'hashed',
            'admission' => 'array',
        ];
    }
}
