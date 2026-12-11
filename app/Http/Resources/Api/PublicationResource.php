<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

/** Snapshot tidak ikut di sini (besar). Ditambahkan oleh controller hanya pada endpoint detail. */
class PublicationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'platform'       => $this->platform->value,
            'version_number' => $this->version_number,
            'action'         => $this->action->value,
            'source_version' => $this->whenLoaded('sourcePublication', fn() => $this->sourcePublication?->version_number),
            'change_note'    => $this->change_note,
            'published_at'   => $this->published_at?->toIso8601String(),
            'published_by'   => $this->whenLoaded('publisher', fn() => $this->publisher?->name),
            'snapshot_hash'  => $this->snapshot_hash,
            'schema_version' => $this->schema_version,
        ];
    }
}
