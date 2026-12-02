<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A hand-written search description; left empty, one is written from the notice's details.
     */
    public function up(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->string('meta_description', 200)->nullable()->after('summary_bn');
        });
    }

    public function down(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->dropColumn('meta_description');
        });
    }
};
