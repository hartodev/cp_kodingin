<?php

namespace App\Support;

/**
 * Uang dalam rupiah, selalu disimpan sebagai bilangan bulat (tanpa sen).
 *
 *   Money::format(1250000)        -> "Rp 1.250.000"
 *   Money::format(-5000)          -> "-Rp 5.000"
 *   Money::format(1250000, false) -> "1.250.000"
 *   Money::parse('Rp 1.250.000')  -> 1250000
 *   Money::terbilang(1250000)     -> "satu juta dua ratus lima puluh ribu rupiah"
 *
 * Di Blade: @rupiah($order->total)
 */
final class Money
{
    public static function format(int|float|string|null $amount, bool $withSymbol = true): string
    {
        $value = (int) round((float) ($amount ?? 0));
        $text = number_format(abs($value), 0, ',', '.');

        if ($withSymbol) {
            $text = 'Rp ' . $text;
        }

        return $value < 0 ? '-' . $text : $text;
    }

    public static function parse(int|float|string|null $text): int
    {
        if ($text === null || $text === '') {
            return 0;
        }

        if (is_int($text)) {
            return $text;
        }

        if (is_float($text)) {
            return (int) round($text);
        }

        $negative = str_contains($text, '-');
        // Buang bagian sen ",00" di akhir, lalu ambil angkanya saja.
        $clean = preg_replace('/,\d{1,2}\s*$/', '', $text) ?? '';
        $digits = preg_replace('/\D+/', '', $clean) ?? '';
        $value = $digits === '' ? 0 : (int) $digits;

        return $negative ? -$value : $value;
    }

    public static function terbilang(int|float|string|null $amount, bool $withCurrency = true): string
    {
        $value = (int) round((float) ($amount ?? 0));

        if ($value === 0) {
            $words = 'nol';
        } else {
            $words = trim(($value < 0 ? 'minus ' : '') . self::words(abs($value)));
        }

        return $withCurrency ? $words . ' rupiah' : $words;
    }

    private static function words(int $n): string
    {
        $unit = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($n < 12) {
            return $unit[$n];
        }
        if ($n < 20) {
            return self::words($n - 10) . ' belas';
        }
        if ($n < 100) {
            return trim(self::words(intdiv($n, 10)) . ' puluh ' . self::words($n % 10));
        }
        if ($n < 200) {
            return trim('seratus ' . self::words($n - 100));
        }
        if ($n < 1000) {
            return trim(self::words(intdiv($n, 100)) . ' ratus ' . self::words($n % 100));
        }
        if ($n < 2000) {
            return trim('seribu ' . self::words($n - 1000));
        }
        if ($n < 1000000) {
            return trim(self::words(intdiv($n, 1000)) . ' ribu ' . self::words($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(self::words(intdiv($n, 1000000)) . ' juta ' . self::words($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim(self::words(intdiv($n, 1000000000)) . ' miliar ' . self::words($n % 1000000000));
        }

        return trim(self::words(intdiv($n, 1000000000000)) . ' triliun ' . self::words($n % 1000000000000));
    }
}