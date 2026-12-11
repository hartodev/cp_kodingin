<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class NavigationMenuResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'platform'   => $this->platform->value,
            'key'        => $this->key,
            'name'       => $this->name,
            'status'     => $this->status->value,
            'items'      => $this->items ?? [],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
