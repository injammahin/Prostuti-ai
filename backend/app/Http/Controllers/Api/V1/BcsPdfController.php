<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\BcsPdfs;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Past BCS question-solution PDFs: a download for Pro students; one paper (bcs_papers.free_pdf) is free for everyone.
 */
class BcsPdfController extends Controller
{
    public function show(Request $request, int $number): BinaryFileResponse
    {
        abort_unless(BcsPdfs::isFree($number) || ($request->user('sanctum')?->isPro() ?? false), 403, 'PDF ডাউনলোড Pro সদস্যদের জন্য।');
        $file = BcsPdfs::file($number);
        abort_if($file === null, 404);

        return response()->download($file, BcsPdfs::downloadName($number), ['Content-Type' => 'application/pdf']);
    }
}
