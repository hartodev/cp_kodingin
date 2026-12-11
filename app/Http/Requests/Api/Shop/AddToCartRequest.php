<?php

namespace App\Http\Requests\Api\Shop;

use Illuminate\Foundation\Http\FormRequest;

/** POST /api/v1/cart  {course_id} */
class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Kursus wajib dipilih.',
            'course_id.integer'  => 'Kursus tidak valid.',
            'course_id.exists'   => 'Kursus tidak ditemukan.',
        ];
    }
}