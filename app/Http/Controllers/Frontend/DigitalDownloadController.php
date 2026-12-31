<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DigitalOrder;
use App\Services\Digital\DigitalService;

/** GET /digital/download/{order}?signature=...  link sementara dari API (middleware signed). */
class DigitalDownloadController extends Controller
{
    public function __invoke(DigitalOrder $order, DigitalService $digital)
    {
        return $digital->download($order);
    }
}