<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\HealthCheck;
use Illuminate\Support\Facades\Cache;

/** Admin: kesehatan sistem (W9.1). Izin pengaturan.kelola. */
class SystemHealthController extends Controller
{
    public function index()
    {
        Cache::forget('rinova.health');
        $rows = HealthCheck::cached();

        return view('admin.system.health', ['rows' => $rows, 'summary' => HealthCheck::summary($rows)]);
    }
}