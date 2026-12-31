<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminDashboard;
use App\Support\EcosystemStats;
use App\Support\HealthCheck;
use App\Support\Rinova;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('refresh')) {
            AdminDashboard::flush();
            EcosystemStats::flush();
            rescue(fn () => \Illuminate\Support\Facades\Cache::forget('rinova.health'), null, false);
        }

        $data = AdminDashboard::data();

        return view('admin.dashboard', array_merge(
            AdminDashboard::lists($user),
            [
                'stats' => $data['stats'],
                'chart' => $data['chart'],
                'monthLabel' => $data['month_label'],
                'generatedAt' => $data['generated_at'],
                'lines' => Rinova::lines(),
                'me' => $user,
                'eco' => $user->can('keuangan.lihat') || $user->can('dashboard.lihat') ? EcosystemStats::data() : [],
                'health' => $user->can('pengaturan.kelola') ? HealthCheck::summary() : null,
            ]
        ));
    }
}