<?php

namespace App\Services\Ppob;

use RuntimeException;

/** Galat Digiflazz / PPOB dengan pesan yang aman ditampilkan (tanpa kunci). */
final class PpobException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $rc = null)
    {
        parent::__construct($message);
    }
}