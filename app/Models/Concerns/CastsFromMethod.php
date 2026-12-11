<?php

namespace App\Models\Concerns;

/**
 * Laravel 10 hanya membaca properti $casts. Method casts() (gaya Laravel 11) diabaikan,
 * sehingga boolean/datetime pada model lama tidak pernah di-cast.
 * Trait ini menggabungkan hasil casts() ke $casts saat model dibuat.
 * Aman juga bila nanti proyek naik ke Laravel 11.
 */
trait CastsFromMethod
{
    public function initializeCastsFromMethod(): void
    {
        if (method_exists($this, 'casts')) {
            $this->mergeCasts($this->casts());
        }
    }
}