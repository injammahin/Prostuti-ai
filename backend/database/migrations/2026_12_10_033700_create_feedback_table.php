<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reviews and feedback from visitors and students: "was this page helpful?", the feedback button, the rating
     * after an exam and the site review popup.
     */
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->index();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('helpful')->nullable();
            $table->string('category', 20)->nullable()->index();
            $table->text('message')->nullable();
            $table->string('email')->nullable();
            $table->string('context', 160)->nullable();
            $table->string('path')->nullable()->index();
            $table->string('device', 10)->nullable();
            $table->string('visitor_id', 36)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 10)->default('new')->index();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
