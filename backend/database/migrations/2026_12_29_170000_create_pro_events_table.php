<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What visitors do around Pro: popups, "Get Pro" clicks, locked pages, the payment page.
     */
    public function up(): void
    {
        Schema::create('pro_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visitor_id', 64)->nullable()->index();
            $table->string('event', 40)->index();
            $table->string('place', 60)->nullable();
            $table->json('meta')->nullable();
            $table->string('path', 255)->nullable();
            $table->string('device', 20)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pro_events');
    }
};
