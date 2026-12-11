<?php

namespace App\Support;

/**
 * Definisi baku dokumen layout: batas ukuran, breakpoint, dan skema gaya node.
 * Dipakai oleh LayoutValidator (validasi) dan LayoutPreview (pratinjau).
 */
final class LayoutSchema
{
    public const SCHEMA_VERSION = 1;

    public const MAX_DEPTH    = 8;    // root = tingkat 1
    public const MAX_NODES    = 150;  // per halaman
    public const MAX_CHILDREN = 50;   // per node
    public const MAX_PAGES    = 20;

    public const ID_REGEX = '/^[a-z0-9_]{3,40}$/';

    public const NODE_KEYS = ['id', 'type', 'props', 'style', 'responsive', 'visible', 'children'];

    /** Mobile-first: tablet menimpa mobile, desktop menimpa tablet. */
    public const BREAKPOINTS = [
        'mobile'  => ['label' => 'Mobile (<600px)',        'width' => 390],
        'tablet'  => ['label' => 'Tablet (600-1023px)',    'width' => 768],
        'desktop' => ['label' => 'Desktop (>=1024px)',     'width' => 1100],
    ];

    public static function styleSchema(): array
    {
        $int = fn(int $min, int $max) => ['type' => 'integer', 'minimum' => $min, 'maximum' => $max];

        $sides = [
            'type'       => 'object',
            'properties' => ['top' => $int(0, 200), 'right' => $int(0, 200), 'bottom' => $int(0, 200), 'left' => $int(0, 200)],
            'required'   => [],
        ];

        $color = ['type' => 'string', 'format' => 'color', 'maxLength' => 7];
        $token = ['type' => 'string', 'enum' => array_keys(ThemeTokenSchema::COLORS)];

        return [
            'type'       => 'object',
            'properties' => [
                'width' => [
                    'type'       => 'object',
                    'properties' => [
                        'mode'  => ['type' => 'string', 'enum' => ['auto', 'fill', 'fixed', 'percent']],
                        'value' => $int(1, 2000),
                    ],
                    'required'    => ['mode'],
                    'required_if' => [
                        ['field' => 'value', 'when' => ['mode' => 'fixed']],
                        ['field' => 'value', 'when' => ['mode' => 'percent']],
                    ],
                ],
                'height' => [
                    'type'       => 'object',
                    'properties' => [
                        'mode'  => ['type' => 'string', 'enum' => ['auto', 'fixed']],
                        'value' => $int(1, 2000),
                    ],
                    'required'    => ['mode'],
                    'required_if' => [
                        ['field' => 'value', 'when' => ['mode' => 'fixed']],
                    ],
                ],
                'padding'    => $sides,
                'margin'     => $sides,
                'align'      => ['type' => 'string', 'enum' => ['start', 'center', 'end', 'stretch']],
                'background' => [
                    'type'       => 'object',
                    'properties' => ['color' => $color, 'token' => $token],
                    'required'   => [],
                ],
                'border' => [
                    'type'       => 'object',
                    'properties' => ['width' => $int(0, 8), 'color' => $color, 'token' => $token],
                    'required'   => ['width'],
                ],
                'radius' => $int(0, 64),
                'shadow' => ['type' => 'string', 'enum' => ['none', 'sm', 'md', 'lg']],
            ],
            'required' => [],
        ];
    }

    /** Hanya tablet dan desktop. Mobile adalah nilai dasar node. */
    public static function responsiveSchema(): array
    {
        $step = [
            'type'       => 'object',
            'properties' => [
                'style'   => self::styleSchema(),
                'visible' => ['type' => 'boolean'],
            ],
            'required' => [],
        ];

        return [
            'type'       => 'object',
            'properties' => ['tablet' => $step, 'desktop' => $step],
            'required'   => [],
        ];
    }
}
