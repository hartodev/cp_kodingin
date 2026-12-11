<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** POST /api/v1/me/avatar  (multipart/form-data, field "image") */
class UploadAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required'   => 'Pilih foto terlebih dahulu.',
            'image.image'      => 'File harus berupa gambar.',
            'image.mimes'      => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'image.max'        => 'Ukuran foto maksimal 2 MB.',
            'image.dimensions' => 'Ukuran foto minimal 64x64 dan maksimal 4000x4000 piksel.',
            'image.uploaded'   => 'Foto gagal diunggah. Coba foto yang lebih kecil.',
        ];
    }
}