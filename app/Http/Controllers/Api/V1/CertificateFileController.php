<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Support\CertificatePdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /api/v1/certificates/{certificate}/pdf?expires=...&signature=...
 *
 * Tanpa token login: keamanan dari tanda tangan URL (middleware "signed:relative").
 * URL dibuat oleh CertificatePdf::signedUrl() dan dikirim sebagai "file_url" di API belajar.
 */
class CertificateFileController extends Controller
{
    public function show(int $certificate): Response
    {
        $model = Certificate::query()->with(['user', 'course'])->findOrFail($certificate);

        return CertificatePdf::response($model);
    }
}