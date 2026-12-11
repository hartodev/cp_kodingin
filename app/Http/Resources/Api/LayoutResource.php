<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class LayoutResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'              => $this->id,
            'platform'        => $this->platform->value,
            'page_key'        => $this->page_key,
            'name'            => $this->name,
            'status'          => $this->status->value,
            'current_version' => $this->whenLoaded('currentVersion', fn() => $this->currentVersion
                ? (new VersionResource($this->currentVersion))->resolve()
                : null),
            'updated_at'      => $this->updated_at?->toIso8601String(),
        ];
    }
}
