<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * The portal's "what's new" popup now announces the 52nd Special BCS. A new title shows it once to everyone again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Setting::put(Setting::SPECIAL_BCS_POPUP);
    }

    public function down(): void
    {
        //
    }
};
