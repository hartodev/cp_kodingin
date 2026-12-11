<?php

namespace App\Http\Requests\Admin;

use App\Services\TemplateContentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use JsonException;

class UpdateTemplateRequest extends FormRequest
{
    /** Diisi oleh withValidator setelah semua pemeriksaan lolos. */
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
            'layout_config'     => ['required', 'string', 'max:300000'],
            'theme_config'      => ['required', 'string', 'max:5000'],
            'navigation_config' => ['required', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $decoded = [];

            foreach (['layout_config', 'theme_config', 'navigation_config'] as $field) {
                try {
                    $decoded[$field] = json_decode((string) $this->input($field), true, 64, JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    $v->errors()->add($field, 'JSON tidak valid: ' . $e->getMessage());
                }
            }

            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $application = $this->route('application');
            $template    = $this->route('template');

            $assetId = $this->input('preview_asset_id');

            if ($assetId !== null && $assetId !== '' && ! $application->assets()->where('type', 'banner')->whereKey((int) $assetId)->exists()) {
                $v->errors()->add('preview_asset_id', 'Asset preview tidak ditemukan (harus bertipe Banner milik aplikasi ini).');
            }

            $checker = app(TemplateContentValidator::class);

            $result = $checker->validate(
                $decoded['layout_config'],
                $decoded['theme_config'],
                $decoded['navigation_config'],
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
