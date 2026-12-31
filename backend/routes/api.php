<?php

use App\Http\Controllers\Api\V1\AdmissionController;
use App\Http\Controllers\Api\V1\AiChatController;
use App\Http\Controllers\Api\V1\AiTutorController;
use App\Http\Controllers\Api\V1\AiVivaController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BcsPdfController;
use App\Http\Controllers\Api\V1\BcsTargetController;
use App\Http\Controllers\Api\V1\BcsTargetExamController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CurrentAffairController;
use App\Http\Controllers\Api\V1\DailyQuizController;
use App\Http\Controllers\Api\V1\LiveExamController;
use App\Http\Controllers\Api\V1\MistakeController;
use App\Http\Controllers\Api\V1\ModelTestController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\PastPaperController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\PracticeSessionController;
use App\Http\Controllers\Api\V1\ProController;
use App\Http\Controllers\Api\V1\PromptController;
use App\Http\Controllers\Api\V1\PushController;
use App\Http\Controllers\Api\V1\QuestionBankController;
use App\Http\Controllers\Api\V1\QuestionSearchController;
use App\Http\Controllers\Api\V1\RepeatedQuestionController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\ShareLinkController;
use App\Http\Controllers\Api\V1\SiteSettingsController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\SubscriberController;
use App\Http\Controllers\Api\V1\SupportChatController;
use App\Http\Controllers\Api\V1\TopicFrequencyController;
use App\Http\Controllers\Api\V1\TrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('send-code', [AuthController::class, 'sendCode'])
            ->middleware('throttle:send-code')
            ->name('send-code');
        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:auth')
            ->name('register');
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:auth')
            ->name('login');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:auth')
            ->name('reset-password');
        Route::post('google', [AuthController::class, 'google'])
            ->middleware('throttle:auth')
            ->name('google');
    });

    // Public (guests welcome; signed-in students get their own data attached)
    Route::get('catalog', [CatalogController::class, 'index'])->name('catalog');
    Route::get('daily-quiz', [DailyQuizController::class, 'show'])->name('daily-quiz');
    Route::post('daily-quiz/complete', [TrackingController::class, 'dailyQuizCompleted'])->middleware('throttle:20,1,daily-quiz')->name('daily-quiz.complete');
    Route::get('settings', [SiteSettingsController::class, 'show'])->name('settings');
    Route::get('admission/institutions', [AdmissionController::class, 'index'])->name('admission.institutions');
    Route::get('admission/institutions/{code}', [AdmissionController::class, 'show'])->name('admission.institutions.show');
    Route::get('admission/units/{unit}', [AdmissionController::class, 'unit'])->name('admission.units.show');
    Route::get('admission/units/{unit}/papers/{session}', [AdmissionController::class, 'paper'])->name('admission.units.paper');
    Route::get('admission/subjects', [AdmissionController::class, 'subjects'])->name('admission.subjects');
    Route::get('admission/public', [AdmissionController::class, 'publicIndex'])->name('admission.public');
    Route::get('admission/public/{code}', [AdmissionController::class, 'instOverview'])->name('admission.public.inst');
    Route::get('admission/public/{code}/{unitSlug}', [AdmissionController::class, 'instUnit'])->name('admission.public.unit');
    Route::get('admission/public/{code}/{unitSlug}/{session}', [AdmissionController::class, 'instPaper'])->name('admission.public.paper');
    Route::get('admission/du', [AdmissionController::class, 'duOverview'])->name('admission.du');
    Route::get('admission/du/{unitSlug}', [AdmissionController::class, 'duUnit'])->name('admission.du.unit');
    Route::get('admission/du/{unitSlug}/{session}', [AdmissionController::class, 'duPaper'])->name('admission.du.paper');
    Route::get('admission/subject/{subjectSlug}/{chapter?}', [AdmissionController::class, 'subjectChapter'])->where('chapter', '.*')->name('admission.subject.chapter');
    Route::get('current-affairs', [CurrentAffairController::class, 'index'])->name('current-affairs');
    Route::get('notices', [NoticeController::class, 'index'])->name('notices');
    Route::get('notices/{slug}', [NoticeController::class, 'show'])->name('notices.show');
    Route::get('pages', [PageController::class, 'show'])->name('pages');
    Route::get('posts', [PostController::class, 'index'])->name('posts');
    Route::get('posts/{slug}', [PostController::class, 'show'])->name('posts.show');
    Route::get('share-links/{slug}', [ShareLinkController::class, 'show'])->name('share-links.show');
    Route::get('past-papers', [PastPaperController::class, 'index'])->name('past-papers');
    Route::get('past-papers/{number}', [PastPaperController::class, 'show'])->where('number', '[a-zA-Z0-9-]+')->name('past-papers.show');
    Route::get('bcs-target/{subject}/exam', [BcsTargetExamController::class, 'show'])->middleware('throttle:30,1,bcs-target-exam')->name('bcs-target.exam');
    Route::get('bcs-target/{subject}/{topic}', [BcsTargetController::class, 'show'])->name('bcs-target.show');
    Route::get('repeated-questions', [RepeatedQuestionController::class, 'index'])->name('repeated-questions');
    Route::get('question-bank', [QuestionBankController::class, 'index'])->name('question-bank');
    Route::get('questions/search', [QuestionSearchController::class, 'index'])->name('questions.search');
    Route::get('topic-frequency', [TopicFrequencyController::class, 'index'])->name('topic-frequency');
    Route::get('model-tests', [ModelTestController::class, 'index'])->name('model-tests.index');
    Route::get('model-tests/{id}', [ModelTestController::class, 'show'])->name('model-tests.show');
    Route::post('model-tests/{id}/submit', [ModelTestController::class, 'submit'])->middleware('throttle:60,1,model-tests')->name('model-tests.submit');
    Route::get('live-exams', [LiveExamController::class, 'index'])->name('live-exams.index');
    Route::get('live-exams/spotlight', [LiveExamController::class, 'spotlight'])->name('live-exams.spotlight');
    Route::post('live-exams/interest', [LiveExamController::class, 'interest'])->middleware('throttle:live-exam')->name('live-exams.interest');
    Route::get('live-exams/{slug}', [LiveExamController::class, 'show'])->name('live-exams.show');
    Route::post('live-exams/{slug}/register', [LiveExamController::class, 'register'])->middleware('throttle:live-exam')->name('live-exams.register');
    Route::get('live-exams/{slug}/questions', [LiveExamController::class, 'questions'])->name('live-exams.questions');
    Route::post('live-exams/{slug}/submit', [LiveExamController::class, 'submit'])->middleware('throttle:live-exam')->name('live-exams.submit');
    Route::post('ai/explain', [AiTutorController::class, 'ask'])->middleware('throttle:20,1,ai')->name('ai.explain');
    Route::post('ai/explain/stream', [AiTutorController::class, 'stream'])->middleware('throttle:20,1,ai')->name('ai.explain.stream');
    Route::post('ai/chat', [AiChatController::class, 'chat'])->middleware('throttle:30,1,ai-chat')->name('ai.chat');
    Route::post('ai/viva', [AiVivaController::class, 'turn'])->middleware('throttle:30,1,ai-viva')->name('ai.viva');
    Route::get('ai/viva/tts', [AiVivaController::class, 'tts'])->middleware('throttle:60,1,ai-viva-tts')->name('ai.viva.tts');
    Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:10,1,reports')->name('reports.store');
    Route::post('track', [TrackingController::class, 'pageView'])->middleware('throttle:120,1,track')->name('track');
    Route::post('ad-event', [TrackingController::class, 'adEvent'])->middleware('throttle:60,1,ad-event')->name('ad-event');
    Route::post('search-log', [TrackingController::class, 'search'])->middleware('throttle:60,1,search-log')->name('search-log');
    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('subscribe', [SubscriberController::class, 'store'])->middleware('throttle:5,1,subscribe')->name('subscribe');
    Route::post('feedback', [TrackingController::class, 'feedback'])->middleware('throttle:10,1,feedback')->name('feedback');
    Route::post('push/subscribe', [PushController::class, 'subscribe'])->middleware('throttle:20,1,push')->name('push.subscribe');
    Route::post('push/unsubscribe', [PushController::class, 'unsubscribe'])->middleware('throttle:20,1,push')->name('push.unsubscribe');
    Route::post('bkash-sms', [ProController::class, 'sms'])->middleware('throttle:60,1,bkash-sms')->name('bkash-sms');
    Route::post('pro-events', [ProController::class, 'event'])->middleware('throttle:60,1,pro-events')->name('pro-events');
    Route::get('pro/plan', [ProController::class, 'plan'])->name('pro.plan');
    // Pro is checked inside, since the free sample paper is open to guests too.
    Route::get('bcs-pdfs/{number}', [BcsPdfController::class, 'show'])->whereNumber('number')->middleware('throttle:30,1,bcs-pdfs')->name('bcs-pdfs.show');
    Route::post('push/click', [PushController::class, 'click'])->middleware('throttle:60,1,push-click')->name('push.click');

    Route::prefix('practice/sessions')->name('practice.')->middleware('throttle:120,1,practice')->group(function () {
        Route::post('/', [PracticeSessionController::class, 'store'])->name('store');
        Route::get('{session}', [PracticeSessionController::class, 'show'])->name('show');
        Route::post('{session}/answers', [PracticeSessionController::class, 'answer'])->name('answer');
        Route::post('{session}/finish', [PracticeSessionController::class, 'finish'])->name('finish');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::patch('me', [AuthController::class, 'updateProfile'])->name('me.update');
        Route::delete('me', [AuthController::class, 'destroy'])->middleware('throttle:5,1,delete-account')->name('me.destroy');
        Route::get('pro', [ProController::class, 'show'])->name('pro.show');
        Route::post('me/prompts/{prompt}', [PromptController::class, 'seen'])->middleware('throttle:20,1,prompts')->name('me.prompts.seen');
        Route::get('support-chat', [SupportChatController::class, 'show'])->middleware('throttle:90,1,support-chat')->name('support-chat.show');
        Route::post('support-chat', [SupportChatController::class, 'store'])->middleware('throttle:20,1,support-chat-send')->name('support-chat.store');
        Route::post('pro/payments', [ProController::class, 'claim'])->middleware('throttle:10,1,pro-claim')->name('pro.claim');
        Route::get('me/stats', [StatsController::class, 'show'])->name('me.stats');
        Route::get('me/mistakes', [MistakeController::class, 'index'])->name('me.mistakes');
        Route::get('me/live-exams', [LiveExamController::class, 'myHistory'])->name('me.live-exams');
        Route::get('live-exams/{slug}/rank', [LiveExamController::class, 'rank'])->name('live-exams.rank');
        Route::post('daily-quiz/reshuffle', [DailyQuizController::class, 'reshuffle'])->name('daily-quiz.reshuffle');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });
});
