<?php

namespace App\Http\Resources\Api\Catalog;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Review */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => (int) $this->id,
            'rating'     => (int) $this->rating,
            'review'     => $this->review,
            'user'       => [
                'name'      => $this->user?->name ?? 'Pengguna',
                'headline'  => $this->user?->headline,
                'image_url' => MediaUrl::make($this->user?->image),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}