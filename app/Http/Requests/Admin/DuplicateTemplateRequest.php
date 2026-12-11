<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DuplicateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');
        $template    = $this->route('template');

        // Boleh menyalin template sistem atau template milik aplikasi ini saja.
        return $this->user()?->role === 'admin'
            && ($template->application_id === null || $template->application_id === $application->id);
    }

    public function rules(): array
    {
        $applicationId = $this->route('application')->id;
        $platform      = $this->route('template')->platform->value;

        return [
            'key'  => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                Rule::unique('app_templates', 'key')->where(
                    fn($q) => $q->where('application_id', $applicationId)->where('platform', $platform)
                ),
            ],
            'name' => ['required', 'string', 'max:120'],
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
