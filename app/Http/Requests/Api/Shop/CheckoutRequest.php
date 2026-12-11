<?php

namespace App\Http\Requests\Api\Shop;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/checkout
 *   {}                     -> semua isi keranjang
 *   {"course_ids": [3, 5]} -> hanya kursus ini (boleh di luar keranjang, misal tombol "Ambil sekarang")
 */
class CheckoutRequest extends FormRequest
{
    public const MAX_ITEMS = 20;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'course_ids'   => ['nullable', 'array', 'min:1', 'max:' . self::MAX_ITEMS],
            'course_ids.*' => ['integer', 'distinct', 'exists:courses,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_ids.array'      => 'Daftar kursus tidak valid.',
            'course_ids.min'        => 'Pilih minimal satu kursus.',
            'course_ids.max'        => 'Maksimal ' . self::MAX_ITEMS . ' kursus dalam satu order.',
            'course_ids.*.integer'  => 'Kursus tidak valid.',
            'course_ids.*.distinct' => 'Ada kursus yang dipilih dua kali.',
            'course_ids.*.exists'   => 'Ada kursus yang tidak ditemukan.',
        ];
    }
}