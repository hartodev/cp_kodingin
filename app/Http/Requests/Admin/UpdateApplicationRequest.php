<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:120'],
            'mobile_name' => ['nullable', 'string', 'max:120'],
            'web_name'    => ['nullable', 'string', 'max:120'],
            'short_name'  => ['nullable', 'string', 'max:40'],
            'tagline'     => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'app_version' => ['required', 'string', 'regex:/^\d+\.\d+\.\d+$/'],
            'status'      => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function messages(): array
    {
        return [
            'app_version.regex' => 'Versi harus berformat angka.angka.angka (contoh: 1.0.0).',
        ];
    }
}
