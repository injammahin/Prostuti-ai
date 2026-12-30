<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The name shown with a review the admin adds for a student (not only site users).
     */
    public function up(): void
    {
        Schema::table('feedback', function (Blueprint $table) {
            $table->string('display_name', 80)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('feedback', function (Blueprint $table) {
            $table->dropColumn('display_name');
        });
    }
};
