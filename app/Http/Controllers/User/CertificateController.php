<?php

namespace App\Http\Controllers\User;

// php artisan make:controller User/CertificateController

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Support\CertificatePdf;
use App\Support\CourseProgress;

class CertificateController extends Controller
{
    // GET /dashboard/certificates
    public function index()
    {
        $certificates = Certificate::with('course.category')
            ->where('user_id', auth()->id())
            ->latest('issued_at')
            ->get();

        return view('user.certificates', compact('certificates'));
    }

    // GET /dashboard/learn/{course}/certificate
    public function show(Course $course)
    {
        $user = auth()->user();

        if (! $user->isEnrolled($course->id)) {
            abort(403, 'Kamu belum enroll kursus ini.');
        }

        $summary = CourseProgress::summary((int) $user->id, $course);

        if (! $summary['finished']) {
            return back()->with(
                'error',
                'Selesaikan semua materi terlebih dahulu untuk mendapatkan sertifikat. ('
                    . $summary['completed'] . '/' . $summary['total'] . ' lesson selesai)'
            );
        }

        $certificate = Certificate::issueFor((int) $user->id, (int) $course->id);

        return view('user.certificate-show', compact('certificate', 'course'));
    }

    // GET /dashboard/learn/{course}/certificate/download
    public function download(Course $course)
    {
        $certificate = Certificate::with(['user', 'course'])
            ->where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->firstOrFail();

        // PDF dibuat sekali lalu disimpan (storage/app/certificates), diunduh sebagai lampiran.
        return CertificatePdf::response($certificate, false);
    }
}