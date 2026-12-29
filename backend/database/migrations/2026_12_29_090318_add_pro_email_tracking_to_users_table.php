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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('pro_reminder_sent_for')->nullable()->after('pro_until');
            $table->timestamp('pro_expiry_sent_for')->nullable()->after('pro_reminder_sent_for');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pro_reminder_sent_for', 'pro_expiry_sent_for']);
        });
    }
};
