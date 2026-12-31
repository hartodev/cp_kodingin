<?php

namespace App\Services\Payment;

use RuntimeException;

/** Galat pembayaran dengan pesan yang aman ditampilkan ke pengguna (tanpa kunci / data rahasia). */
final class PaymentException extends RuntimeException
{
}