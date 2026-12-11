<?php

namespace App\Support;

/**
 * Validator untuk subset JSON Schema yang dipakai properties_schema.
 *
 * Tipe        : string, integer, number, boolean, array, object
 * Batasan     : minLength, maxLength, enum, minimum, maximum, minItems, maxItems
 * Format      : color, icon, page_key, url, field, data_source, asset_id
 * Tambahan    : required_if [{field, when: {prop: nilai}}]
 *
 * Properti yang tidak dikenal selalu ditolak. Nilai null dianggap "tidak diisi".
 * Semua teks menolak tanda < dan > (konten ditampilkan sebagai teks biasa di Flutter dan Web).
 */
final class PropertySchemaValidator
{
    private const KEY_REGEX   = '/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/';
    private const FIELD_REGEX = '/^[a-z][a-z0-9_]{0,39}$/';
    private const COLOR_REGEX = '/^#[0-9A-Fa-f]{6}$/';

    /**
     * @param  array<string,mixed> $schema  {properties, required, required_if}
     * @param  array<string,mixed> $props
     * @param  array<string,mixed> $context ['data_sources' => ['key' => 'GET'|'POST'], 'asset_ids' => [int]] (opsional)
     * @return array<string,string> galat per path, kosong berarti valid
     */
    public function validate(array $schema, array $props, array $context = []): array
    {
        $errors = [];

        $this->validateObject($schema, $props, '', $errors, $context);

        return $errors;
    }

    private function validateObject(array $schema, mixed $value, string $path, array &$errors, array $context): void
    {
        if (! is_array($value) || ($value !== [] && array_is_list($value))) {
            $errors[$path === '' ? '_' : $path] = 'Harus berupa objek.';

            return;
        }

        $properties = $schema['properties'] ?? [];
        $required   = $schema['required'] ?? [];

        foreach ($value as $key => $item) {
            if (! is_string($key) || ! array_key_exists($key, $properties)) {
                $errors[$this->join($path, (string) $key)] = 'Properti tidak dikenal.';
            }
        }

        // null = tidak diisi
        $value = array_filter($value, fn($item) => $item !== null);

        foreach ($required as $key) {
            if (! array_key_exists($key, $value)) {
                $errors[$this->join($path, $key)] = 'Wajib diisi.';
            }
        }

        foreach ($properties as $key => $spec) {
            if (array_key_exists($key, $value)) {
                $this->validateValue($spec, $value[$key], $this->join($path, $key), $errors, $context);
            }
        }

        foreach ($schema['required_if'] ?? [] as $rule) {
            foreach ($rule['when'] as $whenKey => $whenValue) {
                if (($value[$whenKey] ?? null) === $whenValue && ! array_key_exists($rule['field'], $value)) {
                    $errors[$this->join($path, $rule['field'])] = "Wajib diisi jika {$whenKey} = {$whenValue}.";
                }
            }
        }
    }

    private function validateValue(array $spec, mixed $value, string $path, array &$errors, array $context): void
    {
        switch ($spec['type'] ?? null) {
            case 'string':
                $this->validateString($spec, $value, $path, $errors, $context);
                break;

            case 'integer':
                if (! is_int($value)) {
                    $errors[$path] = 'Harus berupa bilangan bulat.';
                    break;
                }
                $this->validateRange($spec, $value, $path, $errors);

                if (
                    ! isset($errors[$path])
                    && ($spec['format'] ?? null) === 'asset_id'
                    && isset($context['asset_ids'])
                    && ! in_array($value, $context['asset_ids'], true)
                ) {
                    $errors[$path] = 'Asset tidak ditemukan pada aplikasi ini.';
                }
                break;

            case 'number':
                if (! is_int($value) && ! is_float($value)) {
                    $errors[$path] = 'Harus berupa angka.';
                    break;
                }
                $this->validateRange($spec, $value, $path, $errors);
                break;

            case 'boolean':
                if (! is_bool($value)) {
                    $errors[$path] = 'Harus berupa ya/tidak (true atau false).';
                }
                break;

            case 'array':
                if (! is_array($value) || ($value !== [] && ! array_is_list($value))) {
                    $errors[$path] = 'Harus berupa daftar.';
                    break;
                }
                if (isset($spec['minItems']) && count($value) < $spec['minItems']) {
                    $errors[$path] = "Minimal {$spec['minItems']} item.";
                    break;
                }
                if (isset($spec['maxItems']) && count($value) > $spec['maxItems']) {
                    $errors[$path] = "Maksimal {$spec['maxItems']} item.";
                    break;
                }
                foreach ($value as $index => $item) {
                    $this->validateValue($spec['items'] ?? [], $item, $this->join($path, (string) $index), $errors, $context);
                }
                break;

            case 'object':
                $this->validateObject($spec, $value, $path, $errors, $context);
                break;

            default:
                $errors[$path] = 'Skema komponen tidak valid (tipe tidak dikenal).';
        }
    }

    private function validateRange(array $spec, int|float $value, string $path, array &$errors): void
    {
        if (isset($spec['minimum']) && $value < $spec['minimum']) {
            $errors[$path] = "Minimal {$spec['minimum']}.";

            return;
        }

        if (isset($spec['maximum']) && $value > $spec['maximum']) {
            $errors[$path] = "Maksimal {$spec['maximum']}.";
        }
    }

    private function validateString(array $spec, mixed $value, string $path, array &$errors, array $context): void
    {
        if (! is_string($value)) {
            $errors[$path] = 'Harus berupa teks.';

            return;
        }

        $length = mb_strlen($value);

        if (isset($spec['minLength']) && $length < $spec['minLength']) {
            $errors[$path] = $spec['minLength'] === 1 ? 'Tidak boleh kosong.' : "Minimal {$spec['minLength']} karakter.";

            return;
        }

        if (isset($spec['maxLength']) && $length > $spec['maxLength']) {
            $errors[$path] = "Maksimal {$spec['maxLength']} karakter.";

            return;
        }

        if (preg_match('/[<>]/', $value)) {
            $errors[$path] = 'Tidak boleh mengandung tanda < atau >.';

            return;
        }

        if (isset($spec['enum']) && ! in_array($value, $spec['enum'], true)) {
            $errors[$path] = 'Pilihan tidak valid.';

            return;
        }

        $error = match ($spec['format'] ?? null) {
            null          => null,
            'color'       => preg_match(self::COLOR_REGEX, $value) ? null : 'Warna harus berformat #RRGGBB.',
            'icon'        => isset(NavigationSchema::ICONS[$value]) ? null : 'Ikon tidak dikenal.',
            'page_key'    => (preg_match(NavigationSchema::PAGE_KEY_REGEX, $value) && strlen($value) <= 64) ? null : 'Page key tidak valid.',
            'url'         => (str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL)) ? null : 'Harus berupa URL yang diawali https://',
            'field'       => preg_match(self::FIELD_REGEX, $value) ? null : 'Nama field tidak valid (huruf kecil, angka, dan _).',
            'data_source' => $this->dataSourceError($spec, $value, $context),
            default       => 'Format skema tidak dikenal.',
        };

        if ($error !== null) {
            $errors[$path] = $error;
        }
    }

    private function dataSourceError(array $spec, string $value, array $context): ?string
    {
        if (! preg_match(self::KEY_REGEX, $value) || strlen($value) > 64) {
            return 'Key data source tidak valid.';
        }

        if (! isset($context['data_sources'])) {
            return null; // tanpa konteks, hanya cek bentuk
        }

        $method = $spec['method'] ?? 'GET';

        if (($context['data_sources'][$value] ?? null) !== $method) {
            return "Data source tidak ditemukan, tidak aktif, atau bukan metode {$method}.";
        }

        return null;
    }

    private function join(string $path, string $key): string
    {
        return $path === '' ? $key : "{$path}.{$key}";
    }
}
