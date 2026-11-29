<?php

namespace App\Http\Requests\Admin;

use App\Support\NavigationSchema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNavigationMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $applicationId = $this->route('application')->id;

        return [
            'key'    => [
                'required',
                Rule::in(array_keys(NavigationSchema::MENUS)),
                // Satu jenis menu hanya boleh ada sekali per aplikasi.
                Rule::unique('app_navigation_menus', 'key')->where('application_id', $applicationId),
            ],
            'name'   => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function messages(): array
    {
        return [
            'key.unique' => 'Jenis menu ini sudah dibuat untuk aplikasi tersebut.',
        ];
    }
}
