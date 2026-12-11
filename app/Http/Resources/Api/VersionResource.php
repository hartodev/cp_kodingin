<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class VersionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'version_number' => $this->version_number,
            'schema_version' => $this->schema_version,
            'status'         => $this->status->value,
            'is_draft'       => $this->status->value === 'draft',
            'change_note'    => $this->change_note,
            'created_by'     => $this->whenLoaded('creator', fn() => $this->creator?->name),
            'published_at'   => $this->published_at?->toIso8601String(),
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
