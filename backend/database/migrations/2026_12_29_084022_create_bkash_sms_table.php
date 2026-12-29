<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bkash_sms', function (Blueprint $table) {
            $table->id();
            $table->string('trx_id', 20)->nullable()->unique();
            $table->string('sender', 20)->nullable();
            $table->decimal('amount', 8, 2)->nullable();
            $table->text('text');
            $table->foreignId('pro_payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bkash_sms');
    }
};
