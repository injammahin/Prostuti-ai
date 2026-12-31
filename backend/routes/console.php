<?php

use App\Services\CoverImages;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run after adding blog covers: copies them into the database so they show even without the files on the website.
Artisan::command('covers:store', function () {
    $this->info('Stored '.CoverImages::storeFromRepository().' covers.');
})->purpose('Store blog cover images in the database');

// Needs the server cron: * * * * * php artisan schedule:run
Schedule::command('notices:close-expired')->dailyAt('00:05')->timezone('Asia/Dhaka');

// New Teletalk circulars arrive as drafts every morning (review and publish them in the admin panel).
Schedule::command('notices:sync-teletalk')->dailyAt('08:00')->timezone('Asia/Dhaka')->withoutOverlapping();

// IndexNow safety net: pages changed in the last 2 days (pages that change without an admin save, such as question pages).
Schedule::command('indexnow:sitemap --days=2')->dailyAt('02:00')->timezone('Asia/Dhaka')->withoutOverlapping();

// Weekly Live Exam automation: 1-hour reminder & 30-min post-exam national rank emails.
Schedule::command('live-exams:send-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('live-exams:send-results')->everyFiveMinutes()->withoutOverlapping();
// The Friday 8 pm (Dhaka) live model test is created by itself for the next 2 Fridays (and rebuilt when its set file changes).
Schedule::command('live-exam:schedule-weekly')->hourly()->withoutOverlapping();

// Web push: morning reminder to browsers that follow the daily quiz.
Schedule::command('push:daily-quiz')->dailyAt('09:00')->timezone('Asia/Dhaka')->withoutOverlapping();

// Pro: "3 days left" and "Pro ended" emails, once each per Pro end date.
Schedule::command('pro:send-reminders')->hourly()->withoutOverlapping();
Schedule::command('pro:send-nudges')->hourly()->withoutOverlapping();
// The weekly progress report to Pro students, Saturday morning (the start of the week in Bangladesh).
Schedule::command('pro:weekly-reports')->weeklyOn(6, '09:00')->timezone('Asia/Dhaka')->withoutOverlapping();
Schedule::command('pro:launch-ended')->everyFifteenMinutes();
