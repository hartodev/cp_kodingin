<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class ThemeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'              => $this->id,
            'platform'        => $this->platform->value,
            'key'             => $this->key,
            'name'            => $this->name,
            'is_default'      => (bool) $this->is_default,
            'status'          => $this->status->value,
            'current_version' => $this->whenLoaded('currentVersion', fn() => $this->currentVersion
                ? (new VersionResource($this->currentVersion))->resolve()
                : null),
            'updated_at'      => $this->updated_at?->toIso8601String(),
        ];
    }
}
