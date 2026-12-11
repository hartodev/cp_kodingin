<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $applicationId = $this->route('application')->id;

        return [
            'platform'    => ['required', Rule::in(['mobile', 'web'])],
            'key'         => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                Rule::unique('app_templates', 'key')->where(
                    fn($q) => $q->where('application_id', $applicationId)->where('platform', $this->input('platform'))
                ),
            ],
            'name'        => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.regex'  => 'Key hanya boleh huruf kecil, angka, tanda - dan _ (contoh: dashboard-biru).',
            'key.unique' => 'Key sudah dipakai pada platform ini (termasuk oleh template yang sudah dihapus).',
        ];
    }
}
