<?php

namespace App\Services;

/**
 * The past BCS question-solution PDFs, a Pro download. The files live outside the public folder, so only the
 * Pro-checked download route serves them; public pages link to the app page that starts the download.
 */
class BcsPdfs
{
    public static function isFree(int $number): bool
    {
        return $number === (int) config('bcs_papers.free_pdf');
    }

    public static function file(int $number): ?string
    {
        $file = resource_path("bcs-pdfs/{$number}th-bcs-question-solution-pdf.pdf");

        return is_file($file) ? $file : null;
    }

    /** The app page that downloads the PDF for a Pro student (and offers Pro to everyone else); null without a file. */
    public static function page(int $number): ?string
    {
        return self::file($number) !== null ? "/app/bcs-pdf/{$number}" : null;
    }

    public static function downloadName(int $number): string
    {
        return "{$number}th-bcs-question-solution-bd3schools.pdf";
    }
}
