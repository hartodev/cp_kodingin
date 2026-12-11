<?php

namespace App\Support;

/**
 * Mengumpulkan nilai bertanda `format` tertentu dari nilai yang mengikuti subset JSON Schema
 * (format yang sama dengan properties_schema). Dipakai Publikasi untuk menemukan rujukan
 * halaman (page_key), asset (asset_id), dan data source (data_source) di properti komponen.
 */
final class SchemaValueCollector
{
    /** @return array<int, string|int> */
    public static function collect(array $schema, mixed $value, string $format): array
    {
        $found = [];

        if (! isset($schema['type']) && isset($schema['properties'])) {
            $schema['type'] = 'object';
        }

        self::walk($schema, $value, $format, $found);

        return $found;
    }

    private static function walk(array $spec, mixed $value, string $format, array &$found): void
    {
        if ($value === null) {
            return;
        }

        $type = $spec['type'] ?? null;

        if ($type === 'object') {
            if (! is_array($value)) {
                return;
            }

            foreach ($spec['properties'] ?? [] as $name => $sub) {
                if (is_array($sub) && array_key_exists($name, $value)) {
                    self::walk($sub, $value[$name], $format, $found);
                }
            }

            return;
        }

        if ($type === 'array') {
            if (! is_array($value)) {
                return;
            }

            $items = is_array($spec['items'] ?? null) ? $spec['items'] : [];

            foreach ($value as $item) {
                self::walk($items, $item, $format, $found);
            }

            return;
        }

        if (($spec['format'] ?? null) === $format && (is_string($value) || is_int($value))) {
            $found[] = $value;
        }
    }
}
