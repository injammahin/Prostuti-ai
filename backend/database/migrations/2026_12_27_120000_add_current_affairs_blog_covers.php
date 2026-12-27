<?php

use App\Services\CurrentAffairPages;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Give every weekly current-affairs blog post without a cover the shared weekly cover.
     */
    public function up(): void
    {
        $updated = DB::table('posts')
            ->where('category', 'current-affairs')
            ->where(fn ($query) => $query->whereNull('cover_image')->orWhere('cover_image', ''))
            ->update(['cover_image' => CurrentAffairPages::COVER]);

        if ($updated > 0 && ! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    /**
     * Covers are kept: removing them would only bring back the blank cards.
     */
    public function down(): void {}
};
