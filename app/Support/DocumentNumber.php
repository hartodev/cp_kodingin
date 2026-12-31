<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Nomor dokumen otomatis yang aman dari tabrakan (dikunci per tipe + periode).
 *
 *   DocumentNumber::next('INV')            -> "INV/2027/01/0001"
 *   DocumentNumber::next('PAY')            -> "PAY/20270105/00001"
 *   DocumentNumber::preview('INV')         -> nomor berikutnya tanpa memakai urutan
 *
 * Format dan aturan reset ada di config/rinova.php bagian 'documents'.
 * Periode dihitung dalam zona waktu tampilan (WIB).
 */
final class DocumentNumber
{
    public static function next(string $type, ?DateTimeInterface $at = null): string
    {
        $type = self::normalizeType($type);
        $time = self::time($at);
        $def = self::definition($type);
        $period = self::period($def['reset'], $time);

        $number = DB::transaction(function () use ($type, $period) {
            $row = DB::table('document_sequences')
                ->where('type', $type)->where('period', $period)
                ->lockForUpdate()->first();

            if (! $row) {
                try {
                    DB::table('document_sequences')->insert([
                        'type' => $type,
                        'period' => $period,
                        'last_number' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (QueryException) {
                    // Baris yang sama baru saja dibuat proses lain; lanjut kunci baris itu.
                }

                $row = DB::table('document_sequences')
                    ->where('type', $type)->where('period', $period)
                    ->lockForUpdate()->first();
            }

            $next = (int) $row->last_number + 1;

            DB::table('document_sequences')->where('id', $row->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            return $next;
        }, 3);

        return self::format($def['format'], $number, $time);
    }

    /** Nomor berikutnya tanpa menaikkan urutan (untuk ditampilkan di form). */
    public static function preview(string $type, ?DateTimeInterface $at = null): string
    {
        $type = self::normalizeType($type);
        $time = self::time($at);
        $def = self::definition($type);
        $period = self::period($def['reset'], $time);

        $last = (int) DB::table('document_sequences')
            ->where('type', $type)->where('period', $period)
            ->value('last_number');

        return self::format($def['format'], $last + 1, $time);
    }

    /** @return array{format:string, reset:string, label:string} */
    public static function definition(string $type): array
    {
        $type = self::normalizeType($type);
        $def = (array) config("rinova.documents.{$type}", []);

        return [
            'format' => (string) ($def['format'] ?? $type . '/{Y}/{m}/{seq:4}'),
            'reset' => (string) ($def['reset'] ?? 'monthly'),
            'label' => (string) ($def['label'] ?? $type),
        ];
    }

    public static function format(string $format, int $number, DateTimeInterface $time): string
    {
        $time = Carbon::instance($time);

        $out = strtr($format, [
            '{Y}' => $time->format('Y'),
            '{y}' => $time->format('y'),
            '{m}' => $time->format('m'),
            '{d}' => $time->format('d'),
        ]);

        return (string) preg_replace_callback('/\{seq(?::(\d+))?\}/', function (array $m) use ($number) {
            $width = isset($m[1]) ? (int) $m[1] : 4;

            return str_pad((string) $number, $width, '0', STR_PAD_LEFT);
        }, $out);
    }

    private static function period(string $reset, Carbon $time): string
    {
        return match ($reset) {
            'daily' => $time->format('Ymd'),
            'yearly' => $time->format('Y'),
            'never' => '',
            default => $time->format('Ym'),
        };
    }

    private static function time(?DateTimeInterface $at): Carbon
    {
        $time = $at ? Carbon::instance($at) : Carbon::now();

        return $time->copy()->setTimezone(Rinova::timezone());
    }

    private static function normalizeType(string $type): string
    {
        $type = strtoupper(trim($type));

        if (! preg_match('/^[A-Z][A-Z0-9]{0,19}$/', $type)) {
            throw new InvalidArgumentException("Tipe dokumen tidak valid: {$type}");
        }

        return $type;
    }
}