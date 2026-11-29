<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            // Tanpa withoutTrashed: key milik aplikasi yang sudah dihapus tetap dianggap terpakai,
            // karena unique index di database juga mencakup baris soft delete.
            'key'         => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', Rule::unique('applications', 'key')],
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
            'key.regex'         => 'Key hanya boleh huruf kecil, angka, tanda - dan _ (contoh: lms-app).',
            'key.unique'        => 'Key sudah dipakai (termasuk oleh aplikasi yang sudah dihapus).',
            'app_version.regex' => 'Versi harus berformat angka.angka.angka (contoh: 1.0.0).',
        ];
    }
}
