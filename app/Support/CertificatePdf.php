<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Berkas PDF sertifikat.
 *
 * - Dibuat saat pertama kali diminta, lalu disimpan di storage/app/certificates (tidak publik).
 * - Nama berkas memuat sidik nama peserta: bila peserta mengganti nama, PDF baru dibuat otomatis.
 * - Diunduh lewat URL bertanda tangan sementara (signedUrl), sehingga bisa dibuka di browser
 *   tanpa token login, tetapi tidak bisa ditebak atau dipakai setelah kedaluwarsa.
 */
final class CertificatePdf
{
    private const DISK = 'local';

    /** Lama URL unduhan berlaku (menit). */
    public const LINK_MINUTES = 30;

    public static function signedUrl(Certificate $certificate, int $minutes = self::LINK_MINUTES): string
    {
        // Tanda tangan relatif: tetap sah walau host diganti (emulator 10.0.2.2, proxy, dsb).
        $relative = URL::temporarySignedRoute(
            'certificates.pdf',
            now()->addMinutes($minutes),
            ['certificate' => $certificate->id],
            false
        );

        return url($relative);
    }

    /** Path berkas di disk lokal; dibuat bila belum ada. */
    public static function ensure(Certificate $certificate): string
    {
        $certificate->loadMissing(['user', 'course']);

        $name = self::participantName($certificate);
        $path = 'certificates/' . Str::slug($certificate->certificate_number) . '-' . substr(md5($name), 0, 8) . '.pdf';

        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($path)) {
            $pdf = Pdf::loadView('pdf.certificate', [
                'certificate' => $certificate,
                'name'        => $name,
                'courseTitle' => $certificate->course?->title ?? 'Kursus',
                'issuedAt'    => self::dateId($certificate->issued_at ?? $certificate->created_at),
                'siteName'    => Setting::get('site_name', config('app.name')),
                'siteTagline' => Setting::get('site_tagline'),
            ])->setPaper('a4', 'landscape');

            $disk->put($path, $pdf->output());
        }

        return $path;
    }

    /** Respons unduhan (inline: dibuka langsung oleh browser / penampil PDF). */
    public static function response(Certificate $certificate, bool $inline = true): Response
    {
        $path     = self::ensure($certificate);
        $filename = 'Sertifikat-' . Str::slug($certificate->certificate_number) . '.pdf';

        return response()->file(Storage::disk(self::DISK)->path($path), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"',
            'Cache-Control'       => 'private, max-age=0, no-store',
        ]);
    }

    public static function participantName(Certificate $certificate): string
    {
        $name = trim((string) $certificate->user?->name);

        return $name !== '' ? $name : 'Peserta';
    }

    /** "9 Desember 2026" */
    public static function dateId($date): string
    {
        if ($date === null) {
            return '-';
        }

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return $date->day . ' ' . $months[(int) $date->month] . ' ' . $date->year;
    }
}