<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class TemplateResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'               => $this->id,
            'application_id'   => $this->application_id,
            'platform'         => $this->platform->value,
            'key'              => $this->key,
            'name'             => $this->name,
            'description'      => $this->description,
            'preview_asset_id' => $this->preview_asset_id,
            'is_system'        => (bool) $this->is_system,
            'status'           => $this->status->value,
            'current_version'  => $this->whenLoaded('currentVersion', fn() => $this->currentVersion
                ? (new VersionResource($this->currentVersion))->resolve()
                : null),
            'updated_at'       => $this->updated_at?->toIso8601String(),
        ];
    }
}
