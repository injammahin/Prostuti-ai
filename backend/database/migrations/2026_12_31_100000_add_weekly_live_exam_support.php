<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The automatic Friday live model test: negative marks per exam, which question set built it, when each student
     * started, per-section results, and who clicked "interested".
     */
    public function up(): void
    {
        Schema::table('live_exams', function (Blueprint $table) {
            $table->decimal('negative_mark', 4, 2)->nullable()->after('results_at');
            $table->string('set_hash', 64)->nullable()->after('negative_mark');
        });

        Schema::table('live_exam_registrations', function (Blueprint $table) {
            $table->dateTime('started_at')->nullable()->after('registered_at');
        });

        Schema::table('live_exam_submissions', function (Blueprint $table) {
            $table->json('section_scores')->nullable()->after('unanswered');
        });

        Schema::create('live_exam_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_exam_id')->nullable()->constrained('live_exams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visitor_id', 64)->nullable();
            $table->string('source', 40)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['live_exam_id', 'user_id']);
            $table->index(['live_exam_id', 'visitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_exam_interests');

        Schema::table('live_exam_submissions', function (Blueprint $table) {
            $table->dropColumn('section_scores');
        });

        Schema::table('live_exam_registrations', function (Blueprint $table) {
            $table->dropColumn('started_at');
        });

        Schema::table('live_exams', function (Blueprint $table) {
            $table->dropColumn(['negative_mark', 'set_hash']);
        });
    }
};
