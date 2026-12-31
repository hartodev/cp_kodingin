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