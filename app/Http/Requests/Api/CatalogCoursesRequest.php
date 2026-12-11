<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /api/v1/catalog/courses */
class CatalogCoursesRequest extends FormRequest
{
    public const SORTS = ['latest', 'popular', 'rating', 'title'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $slug = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

        return [
            'q'        => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120', $slug],
            'level'    => ['nullable', 'string', 'max:120', $slug],
            'tag'      => ['nullable', 'string', 'max:120', $slug],
            'sort'     => ['nullable', Rule::in(self::SORTS)],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max'            => 'Kata kunci maksimal 100 karakter.',
            'sort.in'          => 'Urutan tidak dikenal. Pilihan: ' . implode(', ', self::SORTS) . '.',
            'per_page.between' => 'Jumlah per halaman harus 1 sampai 50.',
            'regex'            => 'Filter :attribute tidak valid.',
        ];
    }
}