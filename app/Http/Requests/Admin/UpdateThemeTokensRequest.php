<?php

namespace App\Http\Requests\Admin;

use App\Support\ThemeTokenSchema;
use Illuminate\Foundation\Http\FormRequest;

class UpdateThemeTokensRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return array_merge([
            'name'        => ['required', 'string', 'max:120'],
            'lock'        => ['required', 'string'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ], ThemeTokenSchema::rules());
    }

    public function messages(): array
    {
        return [
            'tokens.*.colors.*.regex'          => 'Warna harus berformat hex #RRGGBB.',
            'tokens.typography.font_family.regex' => 'Font hanya boleh huruf, angka, spasi, dan tanda hubung.',
            'tokens.*.*.between'               => 'Nilai di luar batas yang diizinkan.',
        ];
    }
}
