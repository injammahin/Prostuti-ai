<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_exams', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 140)->unique();
            $table->string('title', 200);
            $table->string('title_bn', 200)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('model_test_id')->constrained('model_tests')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('results_at');
            $table->boolean('is_published')->default(true);
            $table->boolean('registration_open')->default(true);
            $table->string('custom_email_subject', 240)->nullable();
            $table->text('custom_email_body')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('results_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('live_exam_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_exam_id')->constrained('live_exams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('token', 64)->unique();
            $table->timestamp('registered_at');
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['live_exam_id', 'email']);
        });

        Schema::create('live_exam_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_exam_id')->constrained('live_exams')->cascadeOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained('live_exam_registrations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->string('email', 190);
            $table->json('answers')->nullable();
            $table->decimal('score', 8, 2)->default(0);
            $table->unsignedInteger('correct')->default(0);
            $table->unsignedInteger('wrong')->default(0);
            $table->unsignedInteger('unanswered')->default(0);
            $table->unsignedInteger('used_seconds')->default(0);
            $table->unsignedInteger('rank')->nullable();
            $table->timestamp('result_sent_at')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['live_exam_id', 'email']);
            $table->index(['live_exam_id', 'score', 'used_seconds']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_exam_submissions');
        Schema::dropIfExists('live_exam_registrations');
        Schema::dropIfExists('live_exams');
    }
};
