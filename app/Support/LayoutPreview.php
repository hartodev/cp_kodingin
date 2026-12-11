<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Pembantu pratinjau kerangka (wireframe) di halaman admin.
 * Semua nilai dipaksa ke angka atau daftar putih sebelum dijadikan CSS.
 */
final class LayoutPreview
{
    private const SHADOWS = [
        'none' => 'none',
        'sm'   => '0 1px 2px rgba(0,0,0,.2)',
        'md'   => '0 2px 6px rgba(0,0,0,.2)',
        'lg'   => '0 4px 12px rgba(0,0,0,.25)',
    ];

    /** Gaya dan visibilitas efektif sebuah node pada breakpoint tertentu (mobile-first). */
    public static function effective(array $node, string $bp): array
    {
        $style   = is_array($node['style'] ?? null) ? $node['style'] : [];
        $visible = ($node['visible'] ?? true) !== false;

        foreach (['tablet', 'desktop'] as $step) {
            if (! self::applies($step, $bp)) {
                continue;
            }

            $override = $node['responsive'][$step] ?? null;

            if (! is_array($override)) {
                continue;
            }

            if (is_array($override['style'] ?? null)) {
                $style = array_replace($style, $override['style']);
            }

            if (array_key_exists('visible', $override)) {
                $visible = $override['visible'] !== false;
            }
        }

        return ['style' => $style, 'visible' => $visible];
    }

    public static function css(array $style): string
    {
        $css = [];

        $width = $style['width'] ?? null;
        if (is_array($width)) {
            $value = (int) ($width['value'] ?? 0);
            $mode  = $width['mode'] ?? 'auto';

            if ($mode === 'fill') {
                $css[] = 'width:100%';
            } elseif ($mode === 'fixed') {
                $css[] = "width:{$value}px;max-width:100%";
            } elseif ($mode === 'percent') {
                $css[] = 'width:' . min(100, $value) . '%';
            }
        }

        $height = $style['height'] ?? null;
        if (is_array($height) && ($height['mode'] ?? '') === 'fixed') {
            $css[] = 'height:' . (int) ($height['value'] ?? 0) . 'px';
        }

        foreach (['padding', 'margin'] as $group) {
            if (is_array($style[$group] ?? null)) {
                $s     = $style[$group];
                $css[] = sprintf('%s:%dpx %dpx %dpx %dpx', $group, (int) ($s['top'] ?? 0), (int) ($s['right'] ?? 0), (int) ($s['bottom'] ?? 0), (int) ($s['left'] ?? 0));
            }
        }

        $align = $style['align'] ?? null;
        if (in_array($align, ['start', 'center', 'end', 'stretch'], true)) {
            $css[] = 'align-self:' . match ($align) {
                'start' => 'flex-start',
                'end'   => 'flex-end',
                default => $align,
            };
        }

        $background = self::color($style['background'] ?? null);
        if ($background !== null) {
            $css[] = "background:{$background}";
        }

        if (is_array($style['border'] ?? null)) {
            $border = $style['border'];
            $color  = self::color($border) ?? ThemeTokenSchema::LIGHT_COLORS['border'];
            $css[]  = 'border:' . (int) ($border['width'] ?? 0) . "px solid {$color}";
        }

        if (isset($style['radius'])) {
            $css[] = 'border-radius:' . (int) $style['radius'] . 'px';
        }

        $shadow = $style['shadow'] ?? null;
        if (is_string($shadow) && isset(self::SHADOWS[$shadow])) {
            $css[] = 'box-shadow:' . self::SHADOWS[$shadow];
        }

        return implode(';', $css);
    }

    /** CSS susunan anak: row, column, grid, atau container. */
    public static function childrenCss(array $node, string $bp): string
    {
        $type  = $node['type'] ?? '';
        $props = is_array($node['props'] ?? null) ? $node['props'] : [];
        $gap   = max(0, min(48, (int) ($props['gap'] ?? 8)));

        if ($type === 'grid') {
            return 'display:grid;grid-template-columns:repeat(' . self::gridColumns($node, $bp) . ",minmax(0,1fr));gap:{$gap}px";
        }

        $direction = $type === 'row' ? 'row' : 'column';
        $wrap      = ($type === 'row' && ($props['wrap'] ?? false) === true) ? 'wrap' : 'nowrap';

        return "display:flex;flex-direction:{$direction};flex-wrap:{$wrap};gap:{$gap}px";
    }

    public static function gridColumns(array $node, string $bp): int
    {
        $props   = is_array($node['props'] ?? null) ? $node['props'] : [];
        $mobile  = (int) ($props['columns'] ?? 2);
        $tablet  = (int) ($props['tablet_columns'] ?? $mobile);
        $desktop = (int) ($props['desktop_columns'] ?? $tablet);

        return max(1, match ($bp) {
            'desktop' => $desktop,
            'tablet'  => $tablet,
            default   => $mobile,
        });
    }

    /** Ringkasan teks pendek dari properti node (untuk label kerangka). */
    public static function summary(array $node): string
    {
        foreach (['title', 'content', 'label', 'text', 'placeholder'] as $key) {
            $value = $node['props'][$key] ?? null;

            if (is_string($value) && $value !== '') {
                return Str::limit($value, 40);
            }
        }

        return '';
    }

    private static function applies(string $step, string $bp): bool
    {
        return $step === 'tablet' ? in_array($bp, ['tablet', 'desktop'], true) : $bp === 'desktop';
    }

    private static function color(mixed $spec): ?string
    {
        if (! is_array($spec)) {
            return null;
        }

        if (isset($spec['color']) && is_string($spec['color']) && preg_match('/^#[0-9A-Fa-f]{6}$/', $spec['color'])) {
            return $spec['color'];
        }

        if (isset($spec['token']) && is_string($spec['token']) && isset(ThemeTokenSchema::LIGHT_COLORS[$spec['token']])) {
            return ThemeTokenSchema::LIGHT_COLORS[$spec['token']];
        }

        return null;
    }
}
