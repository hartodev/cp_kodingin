<?php

namespace App\Http\Requests\Api\Content;

use Illuminate\Foundation\Http\FormRequest;

/** PUT /api/v1/courses/{course}/review  {rating, review} */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('review'))) {
            $this->merge(['review' => trim($this->input('review'))]);
        }
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Rating wajib dipilih.',
            'rating.between'  => 'Rating antara 1 sampai 5 bintang.',
            'review.required' => 'Ulasan wajib diisi.',
            'review.min'      => 'Ulasan minimal 10 karakter.',
            'review.max'      => 'Ulasan maksimal 1000 karakter.',
        ];
    }
}