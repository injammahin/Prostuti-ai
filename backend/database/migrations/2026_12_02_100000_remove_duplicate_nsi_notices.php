<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The NSI circular was imported three times. Keep the first page and remove the copies; their addresses lead to it
     * (NoticePages::MOVED). A copy is removed only when it is the same circular: same portal and the same dates.
     */
    public function up(): void
    {
        $kept = DB::table('notices')->where('slug', 'nsi-job-circular-2026')->first();

        if (! $kept) {
            return;
        }

        DB::table('notices')
            ->whereIn('slug', ['nsi-job-circular-2026-2', 'nsi-job-circular-2026-3'])
            ->where('apply_url', $kept->apply_url)
            ->where('apply_from', $kept->apply_from)
            ->where('apply_until', $kept->apply_until)
            ->delete();
    }

    /**
     * The copies are not brought back.
     */
    public function down(): void {}
};
