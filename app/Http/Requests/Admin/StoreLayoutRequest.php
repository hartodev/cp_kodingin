<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $applicationId = $this->route('application')->id;

        return [
            'platform' => ['required', Rule::in(['mobile', 'web'])],
            'page_key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                // Unik per aplikasi dan platform (termasuk layout yang sudah dihapus).
                Rule::unique('app_layouts', 'page_key')->where(
                    fn($q) => $q->where('application_id', $applicationId)->where('platform', $this->input('platform'))
                ),
            ],
            'name'     => ['required', 'string', 'max:120'],
            'source'   => ['nullable', 'string', 'max:80', 'regex:/^\d+:[a-z0-9]+(?:[-_][a-z0-9]+)*$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'page_key.regex'  => 'Page key hanya boleh huruf kecil, angka, tanda - dan _ (contoh: beranda).',
            'page_key.unique' => 'Page key sudah dipakai pada platform ini (termasuk oleh layout yang sudah dihapus).',
            'source.regex'    => 'Sumber template tidak valid.',
        ];
    }
}
