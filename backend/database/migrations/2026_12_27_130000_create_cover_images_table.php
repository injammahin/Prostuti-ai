<?php

use App\Services\CoverImages;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Blog covers in the database (base64), served at their usual /covers/... address when the file is missing.
     */
    public function up(): void
    {
        Schema::create('cover_images', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('mime', 30);
            $table->longText('data');
            $table->timestamps();
        });

        if (! app()->runningUnitTests()) {
            CoverImages::storeFromRepository();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cover_images');
    }
};
