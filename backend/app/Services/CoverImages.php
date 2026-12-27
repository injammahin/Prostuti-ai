<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blog cover pictures kept in the database, so a cover shows even when the
 * website folder on the server has no copy of the file.
 */
class CoverImages
{
    private const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'png' => 'image/png'];

    /**
     * Store every post cover found in the repository's public folders. Covers already stored are refreshed.
     */
    public static function storeFromRepository(): int
    {
        $folders = [base_path('../frontend/public'), public_path()];
        $stored = 0;

        $paths = DB::table('posts')->whereNotNull('cover_image')->where('cover_image', 'like', '/covers/%')->distinct()->pluck('cover_image');

        foreach ($paths as $path) {
            $type = self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
            $file = collect($folders)->map(fn (string $folder) => $folder.$path)->first(fn (string $file) => is_file($file));

            if ($type === null || $file === null) {
                continue;
            }

            DB::table('cover_images')->updateOrInsert(
                ['path' => $path],
                ['mime' => $type, 'data' => base64_encode((string) file_get_contents($file)), 'updated_at' => now(), 'created_at' => now()],
            );
            $stored++;
        }

        return $stored;
    }

    /**
     * The stored picture for a /covers/... path, or a 404.
     */
    public static function response(string $path): Response
    {
        $image = DB::table('cover_images')->where('path', '/covers/'.$path)->first(['mime', 'data', 'updated_at']);
        abort_if($image === null, 404);

        $bytes = base64_decode($image->data);

        return response($bytes, 200, [
            'Content-Type' => $image->mime,
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'public, max-age=2592000',
            'ETag' => '"'.md5($bytes).'"',
        ]);
    }
}
