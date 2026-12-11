<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class DataSourceResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'key'           => $this->key,
            'name'          => $this->name,
            'kind'          => $this->kind,
            'endpoint'      => $this->endpoint,
            'method'        => $this->method,
            'params_schema' => $this->params_schema,
            'requires_auth' => (bool) $this->requires_auth,
            'cache_ttl'     => $this->cache_ttl,
            'status'        => $this->status->value,
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
