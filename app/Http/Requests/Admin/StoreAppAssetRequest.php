<?php

namespace App\Http\Requests\Admin;

use App\Support\AppAssetTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $type = $this->input('type');
        $def  = is_string($type) ? (AppAssetTypes::TYPES[$type] ?? null) : null;

        return [
            'type' => ['required', Rule::in(array_keys(AppAssetTypes::TYPES))],
            // 'mimes' memeriksa isi file (bukan sekadar ekstensi), jadi file .php yang
            // diganti namanya menjadi .png tetap ditolak.
            'file' => array_values(array_filter([
                'required',
                'file',
                $def ? 'mimes:' . implode(',', $def['mimes']) : null,
                $def ? 'max:' . $def['max_kb'] : null,
            ])),
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes'    => 'Format file tidak diizinkan untuk jenis asset ini.',
            'file.max'      => 'Ukuran file melebihi batas untuk jenis asset ini.',
            'file.uploaded' => 'Upload gagal. Periksa upload_max_filesize dan post_max_size di php.ini.',
        ];
    }
}
