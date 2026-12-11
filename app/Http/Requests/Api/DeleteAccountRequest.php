<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** DELETE /api/v1/me  - hapus akun (syarat Google Play untuk aplikasi yang punya pendaftaran akun). */
class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Masukkan password untuk menghapus akun.',
        ];
    }
}