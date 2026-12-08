<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Batch 4 posts that linked to notices and posts still saved as drafts (those links were a 404 for visitors).
     * Their corrected bodies, with the text kept but the links removed, are in seeders/data/posts.json.
     */
    private const SLUGS = [
        'army-sainik-exam-preparation-2026',
        'bangladesh-bank-officer-exam-preparation-2026',
        'combined-bank-officer-general-result-next-steps',
        'hsc-pass-govt-jobs-list',
        'important-days-list-2027-national-international',
        'nsi-exam-preparation-guide-2026',
        'office-assistant-computer-typist-exam-question',
        'police-si-exam-preparation-guide-2026',
        'post-office-job-exam-question-solution',
        'ssc-pass-govt-jobs-list',
    ];

    /**
     * Give these posts their corrected body. Posts edited in the admin panel since they were added are left alone.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $bodies = collect(json_decode((string) file_get_contents(database_path('seeders/data/posts.json')), true, flags: JSON_THROW_ON_ERROR))
            ->whereIn('slug', self::SLUGS)
            ->pluck('body', 'slug');

        foreach ($bodies as $slug => $body) {
            DB::table('posts')
                ->where('slug', $slug)
                ->whereColumn('updated_at', 'created_at')
                ->update(['body' => $body]);
        }

        PageShell::refresh();
    }

    /**
     * The removed links pointed at pages visitors cannot open, so there is nothing to restore.
     */
    public function down(): void
    {
        //
    }
};
