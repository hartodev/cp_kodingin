<?php

namespace App\Http\Requests\Api\Shop;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/orders/{order}/verification  (multipart/form-data)
 *   youtube_channel_name, youtube_channel_url, proof_image
 */
class SubmitVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'youtube_channel_name' => ['required', 'string', 'max:255'],
            'youtube_channel_url'  => ['required', 'url', 'max:255'],
            'proof_image'          => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    public function messages(): array
    {
        return [
            'youtube_channel_name.required' => 'Nama channel YouTube wajib diisi.',
            'youtube_channel_name.max'      => 'Nama channel maksimal 255 karakter.',
            'youtube_channel_url.required'  => 'URL channel YouTube wajib diisi.',
            'youtube_channel_url.url'       => 'URL channel YouTube tidak valid (awali dengan https://).',
            'proof_image.required'          => 'Screenshot bukti subscribe wajib diunggah.',
            'proof_image.image'             => 'File harus berupa gambar.',
            'proof_image.mimes'             => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'proof_image.max'               => 'Ukuran gambar maksimal 3 MB.',
            'proof_image.uploaded'          => 'Gambar gagal diunggah. Coba gambar yang lebih kecil.',
        ];
    }
}