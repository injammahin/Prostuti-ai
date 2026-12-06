<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Weekly current affairs: one row per question, grouped by the Sunday its week starts on.
     */
    public function up(): void
    {
        Schema::create('current_affairs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->date('week_start')->index();
            $table->string('scope', 20)->index();
            $table->string('topic', 60)->nullable();
            $table->string('question');
            $table->string('answer');
            $table->text('detail');
            $table->string('question_en')->nullable();
            $table->string('answer_en')->nullable();
            $table->date('event_date')->nullable();
            $table->string('source_name', 100)->nullable();
            $table->string('source_url')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('current_affairs');
    }
};
