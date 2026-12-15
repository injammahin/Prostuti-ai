<?php

use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
 * The website's public pages. They have no session or cookies, so they are the same for every visitor and cheap to serve.
 */
Route::controller(PublicPageController::class)->name('public.')->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('blog', 'blog')->name('blog');
    Route::get('blog/{slug}', 'post')->name('post');
    Route::get('notices', 'serverPage')->name('notices');
    Route::get('notices/category/{category}', 'serverPage')->name('notices.category');
    Route::get('notices/{slug}', 'serverPage')->name('notice');
    Route::get('contact', 'serverPage')->name('contact');
    Route::get('current-affairs', 'serverPage')->name('current-affairs');
    Route::get('current-affairs/{page}', 'serverPage')->where('page', 'week/\d{4}-\d{2}-\d{2}|[a-z0-9-]+')->name('current-affairs.page');
    Route::get('questions/{page}', 'serverPage')->name('question');
    Route::get('admission', 'serverPage')->name('admission');
    Route::get('admission/{page}', 'serverPage')->where('page', '[A-Za-z0-9_-]+(/[A-Za-z0-9._-]+){0,2}')->name('admission.page');
    Route::get('calendar', 'calendar')->name('calendar');
    Route::get('exams', 'exams')->name('exams');
    Route::get('exams/{slug}', 'exam')->name('exam');
    Route::get('daily', 'daily')->name('daily');
    Route::get('age-calculator', 'ageCalculator')->name('age-calculator');
    Route::get('photo-signature-resizer', 'photoResizer')->name('photo-resizer');
    Route::get('live-exams', 'liveExams')->name('live-exams');
    Route::get('live-exam/{slug}', 'liveExam')->name('live-exam');
    Route::get('bcs-topic-map', 'topicMap')->name('bcs-topic-map');
    Route::get('bcs', 'serverPage')->name('bcs');
    Route::get('bcs/{page}', 'serverPage')->where('page', '.*')->name('bcs.page');
    Route::get('ntrca', 'serverPage')->name('ntrca');
    Route::get('primary-teacher', 'serverPage')->name('primary-teacher');
    Route::get('bank-jobs', 'serverPage')->name('bank-jobs');
    Route::get('model-tests', 'serverPage')->name('model-tests');
    Route::get('quiz', 'serverPage')->name('quiz');
    Route::get('holidays-2027', 'serverPage')->name('holidays');
    Route::get('calendar-2027', 'serverPage')->name('year-calendar');
    Route::get('ajker-tarikh', 'serverPage')->name('today');
    Route::get('pdf-library', 'serverPage')->name('pdf-library');
    Route::get('districts', 'serverPage')->name('districts');
    Route::get('districts/{district}', 'serverPage')->where('district', '[a-z-]+')->name('district');
    Route::permanentRedirect('study-abroad', '/study-abroad/en')->name('study-abroad');
    Route::get('study-abroad/{page}', 'serverPage')->where('page', '[a-z0-9-]+(/[a-z0-9-]+){0,2}')->name('study-abroad.page');
    Route::get('about', 'legal')->name('about');
    Route::get('advertise', 'advertise')->name('advertise');
    Route::get('privacy', 'legal')->name('privacy');
    Route::get('terms', 'legal')->name('terms');
    Route::get('editorial-policy', 'legal')->name('editorial-policy');

    Route::fallback('fallback');
});

Route::controller(SitemapController::class)->name('sitemap.')->group(function () {
    Route::get('sitemap.xml', 'index')->name('index');
    Route::get('sitemap-{section}.xml', 'section')->whereIn('section', SitemapController::SECTIONS)->name('section');
});
