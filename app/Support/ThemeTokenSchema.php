<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Satu-satunya sumber kebenaran struktur token tema:
 * nilai default, aturan validasi, dan normalisasi tipe data.
 */
final class ThemeTokenSchema
{
    public const SCHEMA_VERSION = 1;

    public const COLORS = [
        'primary'        => 'Primary',
        'secondary'      => 'Secondary',
        'background'     => 'Background',
        'surface'        => 'Surface',
        'text_primary'   => 'Text Primary',
        'text_secondary' => 'Text Secondary',
        'button'         => 'Button',
        'border'         => 'Border',
        'app_bar'        => 'AppBar',
        'navigation'     => 'Navigation',
        'success'        => 'Success',
        'warning'        => 'Warning',
        'error'          => 'Error',
    ];

    public const LIGHT_COLORS = [
        'primary' => '#1F3864',
        'secondary' => '#2E75B6',
        'background' => '#F8F9FA',
        'surface' => '#FFFFFF',
        'text_primary' => '#212529',
        'text_secondary' => '#6C757D',
        'button' => '#1F3864',
        'border' => '#DEE2E6',
        'app_bar' => '#1F3864',
        'navigation' => '#FFFFFF',
        'success' => '#2B8A3E',
        'warning' => '#F59F00',
        'error' => '#C92A2A',
    ];

    public const DARK_COLORS = [
        'primary' => '#7FA1E8',
        'secondary' => '#74C0FC',
        'background' => '#121212',
        'surface' => '#1E1E1E',
        'text_primary' => '#F1F3F5',
        'text_secondary' => '#ADB5BD',
        'button' => '#7FA1E8',
        'border' => '#373A40',
        'app_bar' => '#1E1E1E',
        'navigation' => '#1E1E1E',
        'success' => '#51CF66',
        'warning' => '#FFD43B',
        'error' => '#FF6B6B',
    ];

    public const GROUPS = [
        'typography' => ['label' => 'Tipografi', 'fields' => [
            'font_family'    => ['label' => 'Font Family',           'type' => 'text',   'default' => 'Roboto'],
            'heading_size'   => ['label' => 'Ukuran Heading (px)',   'type' => 'int',    'min' => 16, 'max' => 64, 'default' => 24],
            'body_size'      => ['label' => 'Ukuran Body (px)',      'type' => 'int',    'min' => 10, 'max' => 28, 'default' => 14],
            'font_weight'    => ['label' => 'Font Weight',           'type' => 'select', 'options' => [300, 400, 500, 600, 700], 'default' => 400],
            'line_height'    => ['label' => 'Line Height',           'type' => 'float',  'min' => 1,  'max' => 3,  'default' => 1.5],
            'letter_spacing' => ['label' => 'Letter Spacing (px)',   'type' => 'float',  'min' => -2, 'max' => 5,  'default' => 0],
        ]],
        'spacing' => ['label' => 'Spacing (px)', 'fields' => [
            'xs' => ['label' => 'XS', 'type' => 'int', 'min' => 2,  'max' => 8,  'default' => 4],
            'sm' => ['label' => 'SM', 'type' => 'int', 'min' => 4,  'max' => 16, 'default' => 8],
            'md' => ['label' => 'MD', 'type' => 'int', 'min' => 8,  'max' => 24, 'default' => 16],
            'lg' => ['label' => 'LG', 'type' => 'int', 'min' => 16, 'max' => 40, 'default' => 24],
            'xl' => ['label' => 'XL', 'type' => 'int', 'min' => 24, 'max' => 64, 'default' => 32],
        ]],
        'radius' => ['label' => 'Radius (px)', 'fields' => [
            'sm' => ['label' => 'SM', 'type' => 'int', 'min' => 0, 'max' => 16, 'default' => 4],
            'md' => ['label' => 'MD', 'type' => 'int', 'min' => 0, 'max' => 32, 'default' => 8],
            'lg' => ['label' => 'LG', 'type' => 'int', 'min' => 0, 'max' => 48, 'default' => 16],
        ]],
        'shadows' => ['label' => 'Shadow (blur px)', 'fields' => [
            'sm' => ['label' => 'SM', 'type' => 'int', 'min' => 0, 'max' => 48, 'default' => 2],
            'md' => ['label' => 'MD', 'type' => 'int', 'min' => 0, 'max' => 48, 'default' => 6],
            'lg' => ['label' => 'LG', 'type' => 'int', 'min' => 0, 'max' => 48, 'default' => 12],
        ]],
        'elevation' => ['label' => 'Elevation', 'fields' => [
            'card'    => ['label' => 'Card',    'type' => 'int', 'min' => 0, 'max' => 24, 'default' => 1],
            'app_bar' => ['label' => 'AppBar',  'type' => 'int', 'min' => 0, 'max' => 24, 'default' => 2],
            'dialog'  => ['label' => 'Dialog',  'type' => 'int', 'min' => 0, 'max' => 24, 'default' => 8],
        ]],
        'component_sizes' => ['label' => 'Ukuran Komponen (px)', 'fields' => [
            'button_height'  => ['label' => 'Tinggi Button',  'type' => 'int', 'min' => 32, 'max' => 72, 'default' => 48],
            'input_height'   => ['label' => 'Tinggi Input',   'type' => 'int', 'min' => 32, 'max' => 72, 'default' => 48],
            'app_bar_height' => ['label' => 'Tinggi AppBar',  'type' => 'int', 'min' => 40, 'max' => 96, 'default' => 56],
            'icon_size'      => ['label' => 'Ukuran Ikon',    'type' => 'int', 'min' => 12, 'max' => 48, 'default' => 24],
            'avatar_size'    => ['label' => 'Ukuran Avatar',  'type' => 'int', 'min' => 24, 'max' => 96, 'default' => 40],
        ]],
    ];

    /** Token default untuk tema baru. */
    public static function defaults(): array
    {
        $tokens = [
            'light' => ['colors' => self::LIGHT_COLORS],
            'dark'  => ['colors' => self::DARK_COLORS],
        ];

        foreach (self::GROUPS as $group => $def) {
            foreach ($def['fields'] as $field => $spec) {
                $tokens[$group][$field] = $spec['default'];
            }
        }

        return $tokens;
    }

    /** Lengkapi token lama dengan default (jika skema bertambah di masa depan). */
    public static function withDefaults(array $tokens): array
    {
        return array_replace_recursive(self::defaults(), $tokens);
    }

    /** Aturan validasi untuk seluruh token (kunci berformat "tokens.xxx"). */
    public static function rules(): array
    {
        $rules = ['tokens' => ['required', 'array']];

        foreach (['light', 'dark'] as $mode) {
            foreach (array_keys(self::COLORS) as $key) {
                $rules["tokens.{$mode}.colors.{$key}"] = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            }
        }

        foreach (self::GROUPS as $group => $def) {
            foreach ($def['fields'] as $field => $spec) {
                $rules["tokens.{$group}.{$field}"] = self::fieldRules($spec);
            }
        }

        return $rules;
    }

    /** Ubah input form (semua string) menjadi tipe data yang benar, hanya kunci yang dikenal. */
    public static function normalize(array $input): array
    {
        $out = [];

        foreach (['light', 'dark'] as $mode) {
            foreach (array_keys(self::COLORS) as $key) {
                $out[$mode]['colors'][$key] = strtoupper((string) $input[$mode]['colors'][$key]);
            }
        }

        foreach (self::GROUPS as $group => $def) {
            foreach ($def['fields'] as $field => $spec) {
                $value = $input[$group][$field];

                $out[$group][$field] = match ($spec['type']) {
                    'int', 'select' => (int) $value,
                    'float'         => (float) $value,
                    default         => trim((string) $value),
                };
            }
        }

        return $out;
    }

    private static function fieldRules(array $spec): array
    {
        return match ($spec['type']) {
            'int'    => ['required', 'integer', "between:{$spec['min']},{$spec['max']}"],
            'float'  => ['required', 'numeric', "between:{$spec['min']},{$spec['max']}"],
            'select' => ['required', Rule::in($spec['options'])],
            // Hanya huruf, angka, spasi, dan tanda hubung: aman dipakai di CSS maupun Flutter.
            default  => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9 \-]+$/'],
        };
    }
}
