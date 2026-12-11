<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /api/v1/me  - hanya field yang dikirim yang diubah.
 * Mengganti email wajib menyertakan current_password.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['name', 'headline', 'bio', 'github', 'linkedin', 'instagram', 'facebook', 'x', 'website'] as $key) {
            if ($this->has($key)) {
                $value = $this->input($key);
                $value = is_string($value) ? trim($value) : $value;
                $clean[$key] = $value === '' ? null : $value;
            }
        }

        if ($this->has('email')) {
            $clean['email'] = strtolower(trim((string) $this->input('email')));
        }

        if ($this->has('gender') && $this->input('gender') === '') {
            $clean['gender'] = null;
        }

        $this->merge($clean);
    }

    public function rules(): array
    {
        $userId       = $this->user()->id;
        $emailChanged = $this->has('email') && $this->input('email') !== strtolower((string) $this->user()->email);

        return [
            'name'             => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'email'            => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'current_password' => [$emailChanged ? 'required' : 'nullable', 'string', 'max:255'],
            'headline'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'bio'              => ['sometimes', 'nullable', 'string', 'max:1000'],
            'gender'           => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
            'github'           => ['sometimes', 'nullable', 'url', 'max:255'],
            'linkedin'         => ['sometimes', 'nullable', 'url', 'max:255'],
            'instagram'        => ['sometimes', 'nullable', 'url', 'max:255'],
            'facebook'         => ['sometimes', 'nullable', 'url', 'max:255'],
            'x'                => ['sometimes', 'nullable', 'url', 'max:255'],
            'website'          => ['sometimes', 'nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'             => 'Nama wajib diisi.',
            'name.min'                  => 'Nama minimal 2 karakter.',
            'email.required'            => 'Email wajib diisi.',
            'email.email'               => 'Format email tidak valid.',
            'email.unique'              => 'Email sudah digunakan akun lain.',
            'current_password.required' => 'Masukkan password saat ini untuk mengganti email.',
            'bio.max'                   => 'Bio maksimal 1000 karakter.',
            'gender.in'                 => 'Jenis kelamin tidak valid.',
            'url'                       => 'Link :attribute harus diawali http:// atau https://.',
        ];
    }

    public function attributes(): array
    {
        return [
            'github'    => 'GitHub',
            'linkedin'  => 'LinkedIn',
            'instagram' => 'Instagram',
            'facebook'  => 'Facebook',
            'x'         => 'X',
            'website'   => 'website',
        ];
    }
}