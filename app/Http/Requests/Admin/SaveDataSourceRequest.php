<?php

namespace App\Http\Requests\Admin;

use App\Support\DataEndpointRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveDataSourceRequest extends FormRequest
{
    /** Endpoint hanya boleh di bawah /api/v1/data/, huruf kecil, tanpa query, tanpa "..". */
    public const ENDPOINT_REGEX = '/^\/api\/v1\/data\/[a-z0-9]+(?:[-_\/][a-z0-9]+)*$/';

    private const PARAM_LINE = '/^[a-z][a-z0-9_]{0,31}:(integer|string|boolean)$/';

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    private function isUpdate(): bool
    {
        return $this->route('dataSource') !== null;
    }

    public function rules(): array
    {
        $rules = [
            'name'          => ['required', 'string', 'max:120'],
            'endpoint'      => ['required', 'string', 'max:255', 'regex:' . self::ENDPOINT_REGEX],
            'method'        => ['required', Rule::in(['GET', 'POST'])],
            'params'        => ['nullable', 'string', 'max:600'],
            // Diabaikan: status login ditentukan otomatis oleh endpoint (DataEndpointRegistry).
            'requires_auth' => ['nullable', 'boolean'],
            'cache_ttl'     => ['nullable', 'integer', 'between:0,86400'],
            'status'        => ['required', Rule::in(['active', 'inactive'])],
        ];

        // Key tidak bisa diubah setelah dibuat, karena layout akan merujuk key ini.
        if (! $this->isUpdate()) {
            $rules['key'] = [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                Rule::unique('app_data_sources', 'key')->where('application_id', $this->route('application')->id),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'key.regex'      => 'Key hanya boleh huruf kecil, angka, tanda - dan _ (contoh: daftar-kursus).',
            'key.unique'     => 'Key sudah dipakai pada aplikasi ini.',
            'endpoint.regex' => 'Endpoint harus berawalan /api/v1/data/ dan hanya berisi huruf kecil, angka, -, _ dan / (contoh: /api/v1/data/courses).',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            [, $error] = $this->parseParams((string) $this->input('params', ''));

            if ($error !== null) {
                $v->errors()->add('params', $error);
            }

            $method = (string) $this->input('method');

            if ($method === 'POST' && (int) $this->input('cache_ttl', 0) > 0) {
                $v->errors()->add('cache_ttl', 'Data source bermetode POST tidak boleh di-cache.');
            }

            // Endpoint harus benar-benar ada di server, bukan sekadar berpola benar.
            if (DataEndpointRegistry::find((string) $this->input('endpoint'), $method) === null) {
                $v->errors()->add(
                    'endpoint',
                    "Endpoint belum tersedia untuk metode {$method}. Pilihan: " . implode(', ', DataEndpointRegistry::paths($method)) . '.'
                );
            }
        });
    }

    /** Atribut siap simpan (dipanggil controller setelah validasi lolos). */
    public function dataSourceAttributes(): array
    {
        $data = $this->validated();

        [$params] = $this->parseParams((string) ($data['params'] ?? ''));

        $definition = DataEndpointRegistry::find($data['endpoint'], $data['method']);

        $attributes = [
            'name'          => $data['name'],
            'kind'          => 'internal_api',
            'endpoint'      => $data['endpoint'],
            'method'        => $data['method'],
            'params_schema' => $params,
            'requires_auth' => $definition !== null ? (bool) $definition['auth'] : (bool) ($data['requires_auth'] ?? true),
            'cache_ttl'     => ($data['method'] === 'POST' || empty($data['cache_ttl'])) ? null : (int) $data['cache_ttl'],
            'status'        => $data['status'],
        ];

        if (isset($data['key'])) {
            $attributes['key'] = $data['key'];
        }

        return $attributes;
    }

    /**
     * Baris "nama:tipe" menjadi skema parameter (format yang sama dengan properties_schema).
     *
     * @return array{0: array|null, 1: string|null} [skema, pesanGalat]
     */
    private function parseParams(string $text): array
    {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $text)),
            fn($line) => $line !== ''
        ));

        if ($lines === []) {
            return [null, null];
        }

        if (count($lines) > 10) {
            return [null, 'Maksimal 10 parameter.'];
        }

        $properties = [];

        foreach ($lines as $line) {
            if (! preg_match(self::PARAM_LINE, $line)) {
                return [null, "Baris \"{$line}\" tidak valid. Format: nama:tipe (tipe: integer, string, atau boolean)."];
            }

            [$name, $type] = explode(':', $line);

            if (isset($properties[$name])) {
                return [null, "Parameter \"{$name}\" duplikat."];
            }

            $properties[$name] = $type === 'string'
                ? ['type' => 'string', 'maxLength' => 100]
                : ['type' => $type];
        }

        return [['properties' => $properties], null];
    }
}
