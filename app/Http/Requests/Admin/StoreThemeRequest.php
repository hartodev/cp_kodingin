<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $applicationId = $this->route('application')->id;

        return [
            'name'     => ['required', 'string', 'max:120'],
            'platform' => ['required', Rule::in(['mobile', 'web'])],
            'key'      => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                // Key unik per aplikasi dan platform (termasuk tema yang sudah dihapus).
                Rule::unique('app_themes', 'key')->where(
                    fn($q) => $q->where('application_id', $applicationId)
                        ->where('platform', $this->input('platform'))
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'key.regex'  => 'Key hanya boleh huruf kecil, angka, tanda - dan _ (contoh: tema-utama).',
            'key.unique' => 'Key sudah dipakai pada platform ini (termasuk oleh tema yang sudah dihapus).',
        ];
    }
}
