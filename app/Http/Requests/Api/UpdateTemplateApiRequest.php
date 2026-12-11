<?php

namespace App\Http\Requests\Api;

use App\Services\TemplateContentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Versi API dari UpdateTemplateRequest: layout_config, theme_config, dan navigation_config
 * dikirim sebagai objek JSON (bukan teks JSON seperti pada formulir web).
 */
class UpdateTemplateApiRequest extends FormRequest
{
    private ?array $templateContent = null;

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:120'],
            'description'       => ['nullable', 'string', 'max:500'],
            'preview_asset_id'  => ['nullable', 'integer'],
            'lock'              => ['required', 'string'],
            'change_note'       => ['nullable', 'string', 'max:255'],
            'layout_config'     => ['required', 'array'],
            'theme_config'      => ['required', 'array'],
            'navigation_config' => ['required', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $application = $this->route('application');
            $template    = $this->route('template');

            if (strlen((string) json_encode($this->input('layout_config'))) > 300000) {
                $v->errors()->add('layout_config', 'Ukuran layout_config terlalu besar (maksimal sekitar 300 KB).');

                return;
            }

            $assetId = $this->input('preview_asset_id');

            if ($assetId !== null && ! $application->assets()->where('type', 'banner')->whereKey((int) $assetId)->exists()) {
                $v->errors()->add('preview_asset_id', 'Asset preview tidak ditemukan (harus bertipe Banner milik aplikasi ini).');
            }

            $checker = app(TemplateContentValidator::class);

            $result = $checker->validate(
                $this->input('layout_config'),
                $this->input('theme_config'),
                $this->input('navigation_config'),
                $template->platform->value,
                $checker->contextFor($application)
            );

            foreach ($result['errors'] as $field => $messages) {
                foreach ($messages as $message) {
                    $v->errors()->add($field, $message);
                }
            }

            if ($result['valid']) {
                $this->templateContent = $result['content'] + ['supported_components' => $result['supported_components']];
            }
        });
    }

    /** @return array{layout_config:array, theme_config:array, navigation_config:array, supported_components:array}|null */
    public function templateContent(): ?array
    {
        return $this->templateContent;
    }
}
