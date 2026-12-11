<?php

namespace App\Http\Requests\Admin;

use App\Services\LayoutValidator;
use App\Services\TemplateContentValidator;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

/**
 * Dipanggil lewat AJAX oleh Builder. Hanya "amplop" dokumen yang bersifat wajib;
 * isi yang belum valid dikembalikan sebagai daftar masalah (draft tetap tersimpan).
 */
class SaveLayoutRequest extends FormRequest
{
    private array $issues = [];

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'structure'   => ['required', 'array'],
            'lock'        => ['required', 'string'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $structure = $this->input('structure');

            if (strlen((string) json_encode($structure)) > 400000) {
                $v->errors()->add('structure', 'Ukuran layout terlalu besar (maksimal sekitar 400 KB).');

                return;
            }

            if (! isset($structure['root']) || ! is_array($structure['root'])) {
                $v->errors()->add('structure', 'Dokumen layout harus memuat node root.');

                return;
            }

            $application = $this->route('application');
            $layout      = $this->route('layout');

            $result = app(LayoutValidator::class)->validate(
                $structure,
                $layout->platform->value,
                app(TemplateContentValidator::class)->contextFor($application)
            );

            foreach ($result['errors'] as $path => $message) {
                $this->issues[] = ['path' => (string) $path, 'message' => $message];
            }
        });
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json([
            'ok'      => false,
            'message' => $validator->errors()->first() ?: 'Permintaan tidak valid.',
            'issues'  => [],
        ], 422));
    }

    public function structure(): array
    {
        return (array) $this->input('structure');
    }

    /** @return array<int, array{path:string, message:string}> */
    public function issues(): array
    {
        return $this->issues;
    }
}
