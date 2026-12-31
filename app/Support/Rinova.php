<?php

namespace App\Support;

use App\Models\Setting;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Throwable;

/**
 * Pintu tunggal untuk brand, lini usaha, dan waktu tampilan RINOVA.
 *
 *   Rinova::brand('name')              nama brand (setting site_name, cadangan config)
 *   Rinova::lines() / line('pay')      daftar lini beserta status aktif
 *   Rinova::lineEnabled('pay')         true / false
 *   Rinova::setLineEnabled('pay', true)
 *   Rinova::wib($createdAt)            "31 Des 2026 21:48" (database tetap UTC)
 *
 * Di Blade: @wib($order->created_at) atau @wib($order->created_at, 'd M Y')
 */
final class Rinova
{
    /** Kunci brand yang memakai setting lama (site_*). */
    private const BRAND_SETTING = [
        'name'        => 'site_name',
        'tagline'     => 'site_tagline',
        'description' => 'site_description',
        'email'       => 'site_email',
        'phone'       => 'site_phone',
        'logo'        => 'site_logo',
        'favicon'     => 'site_favicon',
    ];

    public static function brand(string $key, ?string $default = null): ?string
    {
        $settingKey = self::BRAND_SETTING[$key] ?? 'brand_' . $key;
        $value = Setting::get($settingKey);

        if ($value !== null && $value !== '') {
            return (string) $value;
        }

        $fallback = config('rinova.brand.' . $key);

        return $fallback !== null && $fallback !== '' ? (string) $fallback : $default;
    }

    public const DEFAULT_PRIMARY = '#F4C430';

    public const DEFAULT_SECONDARY = '#FAD689';

    /**
     * Semua data brand dalam satu array (W2.1). Dibagikan ke view sebagai $brand
     * dan dikirim API /api/v1/site, supaya web dan aplikasi memakai sumber yang sama.
     *
     * @return array{name:string, short_name:string, initial:string, tagline:?string, description:?string,
     *   logo_path:?string, logo_url:?string, favicon_path:?string, favicon_url:?string,
     *   colors:array{primary:string, secondary:string, custom:bool}}
     */
    public static function brandData(): array
    {
        $name = (string) self::brand('name', 'RINOVA');
        $logo = self::brand('logo');
        $favicon = self::brand('favicon');
        $primary = self::color(self::brand('primary_color'));
        $secondary = self::color(self::brand('secondary_color'));

        return [
            'name' => $name,
            'short_name' => (string) (self::brand('short_name') ?: $name),
            'initial' => strtoupper(mb_substr($name, 0, 1)),
            'tagline' => self::brand('tagline'),
            'description' => self::brand('description'),
            'logo_path' => $logo,
            'logo_url' => self::publicUrl($logo),
            'favicon_path' => $favicon,
            'favicon_url' => self::publicUrl($favicon),
            'colors' => [
                'primary' => $primary ?? self::DEFAULT_PRIMARY,
                'secondary' => $secondary ?? ($primary ?? self::DEFAULT_SECONDARY),
                'custom' => $primary !== null || $secondary !== null,
            ],
        ];
    }

    /**
     * Link WhatsApp (wa.me) dari Pengaturan: site_whatsapp, kalau kosong site_phone.
     * Nomor 08xx otomatis menjadi 628xx. null kalau tidak ada nomor.
     */
    public static function whatsappUrl(?string $text = null): ?string
    {
        $raw = (string) (Setting::get('site_whatsapp') ?: Setting::get('site_phone') ?: '');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . ($text ? '?text=' . rawurlencode($text) : '');
    }

    /** URL lengkap untuk file di disk public (storage/...). */
    public static function publicUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    private static function color(?string $value): ?string
    {
        return $value !== null && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtoupper($value) : null;
    }

    /** @return array<string, array{key:string,name:string,tagline:string,icon:string,path:string,enabled:bool}> */
    public static function lines(bool $onlyEnabled = false): array
    {
        $out = [];

        foreach ((array) config('rinova.lines', []) as $key => $def) {
            $line = [
                'key'     => (string) $key,
                'name'    => (string) (Setting::get("line_{$key}_name") ?: ($def['name'] ?? ucfirst((string) $key))),
                'tagline' => (string) (Setting::get("line_{$key}_tagline") ?: ($def['tagline'] ?? '')),
                'icon'    => (string) ($def['icon'] ?? 'fa-circle'),
                'path'    => (string) ($def['path'] ?? '/'),
                'enabled' => self::lineEnabled((string) $key),
            ];

            if ($onlyEnabled && ! $line['enabled']) {
                continue;
            }

            $out[$key] = $line;
        }

        return $out;
    }

    public static function line(string $key): ?array
    {
        return self::lines()[$key] ?? null;
    }

    public static function lineExists(string $key): bool
    {
        return array_key_exists($key, (array) config('rinova.lines', []));
    }

    public static function lineEnabled(string $key): bool
    {
        if (! self::lineExists($key)) {
            return false;
        }

        $value = Setting::get("line_{$key}_enabled");

        if ($value === null || $value === '') {
            return (bool) config("rinova.lines.{$key}.enabled", false);
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setLineEnabled(string $key, bool $enabled): void
    {
        if (! self::lineExists($key)) {
            throw new InvalidArgumentException("Lini tidak dikenal: {$key}");
        }

        Setting::set("line_{$key}_enabled", $enabled ? '1' : '0');
    }

    /** Zona waktu untuk tampilan. Database tetap memakai config('app.timezone'). */
    public static function timezone(): string
    {
        return (string) config('app.display_timezone', 'Asia/Jakarta');
    }

    public static function localTime(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $time = $value instanceof DateTimeInterface
                ? Carbon::instance($value)
                : Carbon::parse((string) $value, (string) config('app.timezone', 'UTC'));
        } catch (Throwable) {
            return null;
        }

        return $time->setTimezone(self::timezone());
    }

    public static function wib(mixed $value, string $format = 'd M Y H:i'): string
    {
        $time = self::localTime($value);

        return $time ? $time->translatedFormat($format) : '-';
    }
}