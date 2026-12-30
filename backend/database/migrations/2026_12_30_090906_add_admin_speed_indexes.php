<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The admin visitor and Pro activity counts read a date range and count distinct visitors: with these the database
     * answers from the index alone instead of reading every row in the range.
     */
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table): void {
            $table->index(['created_at', 'visitor_id', 'user_id', 'device'], 'page_views_admin_counts_index');
        });
        Schema::table('pro_events', function (Blueprint $table): void {
            $table->index(['created_at', 'event', 'visitor_id'], 'pro_events_admin_counts_index');
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $table): void {
            $table->dropIndex('page_views_admin_counts_index');
        });
        Schema::table('pro_events', function (Blueprint $table): void {
            $table->dropIndex('pro_events_admin_counts_index');
        });
    }
};
