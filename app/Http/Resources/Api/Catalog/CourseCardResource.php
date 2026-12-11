<?php

namespace App\Http\Resources\Api\Catalog;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kursus dalam bentuk kartu (daftar katalog, kursus terkait).
 * Model harus dimuat lewat App\Support\CatalogQuery::courses() agar hitungan tersedia.
 *
 * @mixin \App\Models\Course
 */
class CourseCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => (int) $this->id,
            'title'             => $this->title,
            'slug'              => $this->slug,
            'short_description' => $this->seo_description,
            'thumbnail_url'     => MediaUrl::make($this->thumbnail),
            'duration'          => $this->duration,
            'certificate'       => (bool) $this->certificate,
            'category'          => $this->category ? [
                'id'   => (int) $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null,
            'level'             => $this->level ? [
                'id'   => (int) $this->level->id,
                'name' => $this->level->name,
                'slug' => $this->level->slug,
            ] : null,
            'students_count'    => (int) ($this->students_count ?? 0),
            'lessons_count'     => (int) ($this->lessons_count ?? 0),
            'reviews_count'     => (int) ($this->reviews_count ?? 0),
            'rating_avg'        => round((float) ($this->rating_avg ?? 0), 1),
            'created_at'        => $this->created_at?->toIso8601String(),
        ];
    }
}