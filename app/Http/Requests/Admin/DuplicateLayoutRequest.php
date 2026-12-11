<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DuplicateLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $applicationId = $this->route('application')->id;
        $platform      = $this->route('layout')->platform->value;

        return [
            'page_key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                Rule::unique('app_layouts', 'page_key')->where(
                    fn($q) => $q->where('application_id', $applicationId)->where('platform', $platform)
                ),
            ],
            'name'     => ['required', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'page_key.regex'  => 'Page key hanya boleh huruf kecil, angka, tanda - dan _ (contoh: beranda).',
            'page_key.unique' => 'Page key sudah dipakai pada platform ini (termasuk oleh layout yang sudah dihapus).',
        ];
    }
}
