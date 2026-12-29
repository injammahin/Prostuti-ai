<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The most-visited posts get a Pro box after their first section, and the older 52nd BCS posts a note that the
     * special BCS circular is out (seeders/data/pro-boxes-2026-12-29.json). A post that already has a box is left alone.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $data = json_decode((string) file_get_contents(database_path('seeders/data/pro-boxes-2026-12-29.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($data['posts'] as $slug => $change) {
            $post = DB::table('posts')->where('slug', $slug)->first(['id', 'body']);

            if ($post === null || str_contains((string) $post->body, 'pro-box')) {
                continue;
            }

            $body = (string) $post->body;
            $first = strpos($body, '<h2');
            $second = $first === false ? false : strpos($body, '<h2', $first + 3);
            $body = $second !== false
                ? substr($body, 0, $second).$change['box']."\n".substr($body, $second)
                : $body."\n".$change['box'];

            DB::table('posts')->where('id', $post->id)->update([
                'body' => ($change['note'] ? $data['note'] : '').$body,
                'updated_at' => now(),
            ]);
        }

        PageShell::refresh();
    }

    public function down(): void
    {
        //
    }
};
