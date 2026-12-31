<?php

namespace App\Services\Ppob;

use App\Models\PpobProduct;
use App\Models\Setting;

/**
 * Harga jual PPOB = modal Digiflazz + margin, lalu dibulatkan ke atas.
 * Urutan aturan margin: khusus produk -> kategori -> umum.
 *
 * Disimpan di setting "pay_margins" (JSON):
 *   {"default": {"type": "fixed", "value": 1000}, "round": 100,
 *    "categories": {"Pulsa": {"type": "fixed", "value": 1500}, "Games": {"type": "percent", "value": 300}}}
 * Persen disimpan x100 (300 = 3%).
 */
final class PpobPricing
{
    public const SETTING = 'pay_margins';

    public const DEFAULTS = [
        'default'    => ['type' => 'fixed', 'value' => 1000],
        'round'      => 0,
        'categories' => [],
    ];

    public const ROUND_OPTIONS = [0, 50, 100, 500, 1000];

    public static function rules(): array
    {
        $raw = Setting::get(self::SETTING);
        $data = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
        if (! is_array($data)) {
            return self::DEFAULTS;
        }

        return [
            'default'    => self::rule($data['default'] ?? null) ?? self::DEFAULTS['default'],
            'round'      => in_array((int) ($data['round'] ?? 0), self::ROUND_OPTIONS, true) ? (int) $data['round'] : 0,
            'categories' => collect((array) ($data['categories'] ?? []))
                ->map(fn($r) => self::rule($r))
                ->filter()
                ->all(),
        ];
    }

    public static function save(array $rules): void
    {
        $clean = [
            'default'    => self::rule($rules['default'] ?? null) ?? self::DEFAULTS['default'],
            'round'      => in_array((int) ($rules['round'] ?? 0), self::ROUND_OPTIONS, true) ? (int) $rules['round'] : 0,
            'categories' => collect((array) ($rules['categories'] ?? []))
                ->map(fn($r) => self::rule($r))
                ->filter()
                ->all(),
        ];

        Setting::set(self::SETTING, json_encode($clean));
    }

    /** Aturan margin yang berlaku untuk produk ini. */
    public static function ruleFor(PpobProduct $product, ?array $rules = null): array
    {
        if ($own = self::rule(['type' => $product->margin_type, 'value' => $product->margin_value])) {
            return $own + ['source' => 'produk'];
        }

        $rules ??= self::rules();
        if (isset($rules['categories'][$product->category])) {
            return $rules['categories'][$product->category] + ['source' => 'kategori'];
        }

        return $rules['default'] + ['source' => 'umum'];
    }

    public static function priceFor(PpobProduct $product, ?array $rules = null): int
    {
        $rules ??= self::rules();
        $base = (int) $product->base_price;
        if ($base <= 0) {
            return 0;
        }

        $rule = self::ruleFor($product, $rules);
        $margin = $rule['type'] === 'percent'
            ? (int) ceil($base * $rule['value'] / 10000)
            : (int) $rule['value'];

        $price = $base + max(0, $margin);
        $round = (int) $rules['round'];

        return $round > 0 ? (int) (ceil($price / $round) * $round) : $price;
    }

    /** Hitung ulang semua harga jual. Mengembalikan jumlah produk yang harganya berubah. */
    public static function recalculate(): int
    {
        $rules = self::rules();
        $changed = 0;

        PpobProduct::query()->orderBy('id')->chunkById(500, function ($products) use ($rules, &$changed) {
            foreach ($products as $product) {
                $price = self::priceFor($product, $rules);
                if ($price !== (int) $product->sell_price) {
                    $product->forceFill(['sell_price' => $price])->saveQuietly();
                    $changed++;
                }
            }
        });

        return $changed;
    }

    /** @return array{type:string, value:int}|null */
    private static function rule(mixed $rule): ?array
    {
        if (! is_array($rule) || ! in_array($rule['type'] ?? null, ['fixed', 'percent'], true)) {
            return null;
        }

        $value = max(0, (int) ($rule['value'] ?? 0));
        $value = $rule['type'] === 'percent' ? min($value, 5000) : min($value, 1000000);

        return ['type' => $rule['type'], 'value' => $value];
    }
}