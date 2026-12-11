<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'key'           => $this->key,
            'name'          => $this->name,
            'mobile_name'   => $this->mobile_name,
            'web_name'      => $this->web_name,
            'short_name'    => $this->short_name,
            'tagline'       => $this->tagline,
            'description'   => $this->description,
            'app_version'   => $this->app_version,
            'icon_asset_id' => $this->icon_asset_id,
            'status'        => $this->status->value,
            'platforms'     => $this->whenLoaded('platformConfigs', fn() => $this->platformConfigs->map(fn($config) => [
                'platform'                => $config->platform->value,
                'template_id'             => $config->template_id,
                'theme_id'                => $config->theme_id,
                'active_publication_id'   => $config->active_publication_id,
                'has_unpublished_changes' => (bool) $config->has_unpublished_changes,
            ])->values()->all()),
            'created_at'    => $this->created_at?->toIso8601String(),
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
