<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saved on the account, so a student asked once is never asked again on another phone or browser:
     * the site review popup, the one-time Pro review request, and the last weekly progress report email.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('site_review_asked_at')->nullable();
            $table->timestamp('pro_review_asked_at')->nullable();
            $table->timestamp('weekly_report_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['site_review_asked_at', 'pro_review_asked_at', 'weekly_report_sent_at']);
        });
    }
};
