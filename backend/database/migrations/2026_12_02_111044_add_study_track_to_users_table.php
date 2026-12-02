<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a student prepares for: a government job (the job portal, /app) or public university admission (the
     * admission portal, /uni), and for admission their HSC group, HSC year and target universities.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('track', 20)->nullable()->after('main_exam');
            $table->json('admission')->nullable()->after('track');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['track', 'admission']);
        });
    }
};
