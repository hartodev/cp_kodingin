<?php

namespace App\Http\Requests\Admin;

use App\Support\AppAssetTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'slot'       => ['required', Rule::in(array_keys(AppAssetTypes::SLOTS))],
            'platform'   => [
                Rule::requiredIf(fn() => $this->input('slot') !== 'app_icon'),
                'nullable',
                Rule::in(['mobile', 'web']),
            ],
            'asset_id'   => ['required', 'integer'],
            'sort_order' => ['nullable', 'integer', 'between:0,9'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $slotKey = $this->input('slot');
            $slot    = AppAssetTypes::SLOTS[$slotKey];

            if ($slotKey !== 'app_icon' && ! in_array($this->input('platform'), $slot['platforms'], true)) {
                $v->errors()->add('platform', 'Slot ini tidak tersedia untuk platform tersebut.');

                return;
            }

            $application = $this->route('application');
            $asset       = $application->assets()->find($this->input('asset_id'));

            if (! $asset) {
                $v->errors()->add('asset_id', 'Asset tidak ditemukan pada aplikasi ini.');
            } elseif ($asset->type !== $slot['asset_type']) {
                $v->errors()->add('asset_id', 'Jenis asset tidak cocok dengan slot yang dipilih.');
            }
        });
    }
}
