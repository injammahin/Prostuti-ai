<?php

namespace App\Providers;

use App\Http\Responses\AdminLogoutResponse;
use App\Mail\DailyQuotaTransport;
use App\Models\AdmissionInstitution;
use App\Models\AdmissionQuestionSet;
use App\Models\AdmissionUnit;
use App\Models\CurrentAffair;
use App\Models\Exam;
use App\Models\ModelTest;
use App\Models\Notice;
use App\Models\Post;
use App\Models\Question;
use App\Models\Subject;
use App\Services\PageShell;
use App\Services\PastPapers;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponse::class, AdminLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    /**
     * The "brevo" mailer: free accounts in turn by their daily limit. An account without a login is left out, so it
     * works with only the first account set.
     */
    private function configureMailAccounts(): void
    {
        Mail::extend('daily-quota', function (array $config): DailyQuotaTransport {
            $transports = [];
            foreach ($config['mailers'] ?? [] as $name) {
                if (filled(config("mail.mailers.{$name}.username"))) {
                    $transports[$name] = Mail::mailer($name)->getSymfonyTransport();
                }
            }

            return new DailyQuotaTransport($transports, (int) ($config['daily_limit'] ?? 295));
        });
    }

    public function boot(): void
    {
        $this->configureAuthRateLimits();
        $this->configureMailAccounts();
        $this->refreshPublicPages();

        // A deploy that runs "php artisan optimize" (or optimize:clear) also empties the page cache.
        $this->optimizes(optimize: 'seo:refresh', clear: 'seo:refresh', key: 'public-pages');
    }

    /**
     * Public pages are cached as finished HTML: rebuild them when their content changes.
     */
    private function refreshPublicPages(): void
    {
        foreach ([AdmissionInstitution::class, AdmissionUnit::class, AdmissionQuestionSet::class, CurrentAffair::class, Post::class, Notice::class, Exam::class, ModelTest::class, Question::class, Subject::class] as $model) {
            $model::saved(fn () => PageShell::refresh());
            $model::deleted(fn () => PageShell::refresh());
        }

        Question::saved(fn () => PastPapers::refresh());
        Question::deleted(fn () => PastPapers::refresh());

        // Migrations often change content with plain queries, which skip the model events above.
        Event::listen(MigrationsEnded::class, fn () => PageShell::refresh());
    }

    /**
     * Sign-in attempts are limited per email address (stops password guessing on one
     * account) and, more loosely, per IP — so people sharing a network don't block each other.
     */
    private function configureAuthRateLimits(): void
    {
        RateLimiter::for('auth', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(6)->by('auth-email:'.$email.'|'.$request->ip()),
                Limit::perMinute(40)->by('auth-ip:'.$request->ip()),
            ];
        });

        // Emailed codes: few per address, with room for many people on one mobile network.
        RateLimiter::for('send-code', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(4)->by('code-email:'.$email),
                Limit::perHour(12)->by('code-email-hour:'.$email),
                Limit::perMinute(30)->by('code-ip:'.$request->ip()),
            ];
        });

        // Live exam submit at the deadline: thousands of students may share one mobile network IP, so the limit is
        // per student (account, live token or visitor) with only a very loose cap per IP.
        RateLimiter::for('live-exam', function (Request $request): array {
            $who = $request->user('sanctum')?->id
                ?? ($request->input('token') ?: $request->header('X-Live-Token') ?: $request->input('email') ?: $request->header('X-Visitor-Id'));

            return [
                Limit::perMinute(20)->by('live-who:'.($who ?: $request->ip())),
                Limit::perMinute(3000)->by('live-ip:'.$request->ip()),
            ];
        });
    }
}
