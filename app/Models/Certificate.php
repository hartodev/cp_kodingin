<?php

namespace App\Models;

use App\Models\Concerns\CastsFromMethod;
use App\Support\UniqueRetry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory, CastsFromMethod;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    // -- Relasi ke user --------------------------------------------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -- Relasi ke kursus ------------------------------------------
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Nomor sertifikat berikutnya untuk TAHUN INI: CERT-2026-00001, -00002, dst.
     */
    public static function generateNumber(): string
    {
        $prefix = 'CERT-' . now()->format('Y') . '-';

        $last = static::query()
            ->where('certificate_number', 'like', $prefix . '%')
            ->pluck('certificate_number')
            ->map(fn($number) => substr($number, strlen($prefix)))
            ->filter(fn($suffix) => ctype_digit($suffix))
            ->map(fn($suffix) => (int) $suffix)
            ->max() ?? 0;

        return $prefix . str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil sertifikat user untuk kursus ini, atau terbitkan bila belum ada.
     * Aman dipanggil bersamaan (dua klik / dua perangkat): bentrok unik akan diulang.
     */
    public static function issueFor(int $userId, int $courseId): self
    {
        return UniqueRetry::run(function () use ($userId, $courseId) {
            $existing = static::query()
                ->where('user_id', $userId)
                ->where('course_id', $courseId)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            return static::create([
                'user_id'            => $userId,
                'course_id'          => $courseId,
                'certificate_number' => static::generateNumber(),
                'issued_at'          => now(),
            ]);
        });
    }
}